<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Contabilizacion;

use App\Http\AmsRequest;
use App\Money\Cents;
use Modules\Contabilidad\Comprobante\MissingAccounts;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\PuenteAms\CubarralChart;

/**
 * Concept rules of a property tax cash receipt (comprobante type 5), checked
 * against AMS v0.1's PredialTransactionContabilidad and the cash desk.
 *
 * The chart is Cubarral's, and the main scenario is fiscal year 2018 of a real
 * cash-desk receipt there (receipt 48259, a rural property paying prior
 * years), so the expected lines are the ones production booked.
 */
final class ContabilizacionReciboCajaTest extends TestCase
{
    private const BANK = '111006097';

    /**
     * @return array<string, array{string, int, string}>
     */
    public static function incomeCodes(): array
    {
        return [
            'urban, current year' => [CubarralChart::URBAN, 2026, '01'],
            'urban, prior year' => [CubarralChart::URBAN, 2018, '02'],
            'rural, current year' => [CubarralChart::RURAL, 2026, '03'],
            'rural, prior year' => [CubarralChart::RURAL, 2018, '04'],
        ];
    }

    #[DataProvider('incomeCodes')]
    public function test_the_income_code_follows_the_property_zone_and_the_fiscal_year(string $cadastralCode, int $fiscalYear, string $incomeCode): void
    {
        $this->assertSame($incomeCode, ContabilizacionReciboCaja::incomeCode($cadastralCode, $fiscalYear === 2026));
        $this->assertSame(
            [['income_code' => $incomeCode, 'amount' => 4670]],
            $this->build($cadastralCode, [$this->year2018(['fiscal_year' => $fiscalYear])])['receipt_details']
        );
    }

    public function test_a_prior_year_of_a_rural_property_books_the_lines_the_cash_desk_books(): void
    {
        $entries = $this->build(CubarralChart::RURAL, [$this->year2018()]);

        $this->assertEqualsCanonicalizing([
            // Property tax, prior years (23): receivable against the bank.
            ['130507004', 0, 1188], [self::BANK, 1188, 0],
            // Environmental surcharge (25): the liability account against the bank.
            ['240719003', 0, 179], [self::BANK, 179, 0],
            // Fire department surcharge (27): recognition, then the receivable against the bank.
            ['410562002', 0, 36], ['130562002', 36, 0], ['130562002', 0, 36], [self::BANK, 36, 0],
            // Property tax interest (28).
            ['410507002', 0, 2768], ['130507001', 2768, 0], ['130507001', 0, 2768], [self::BANK, 2768, 0],
            // Environmental surcharge interest (29).
            ['240719002', 0, 416], [self::BANK, 416, 0],
            // Fire department surcharge interest (30).
            ['411003002', 0, 83], ['138435002', 83, 0], ['138435002', 0, 83], [self::BANK, 83, 0],
        ], $this->movements($entries['lines']));

        ContabilizacionReciboCaja::assertBalanced($entries['lines']);
    }

    #[DataProvider('incomeCodes')]
    public function test_the_bank_is_debited_exactly_what_was_collected(string $cadastralCode, int $fiscalYear, string $incomeCode): void
    {
        $year = $this->year2018([
            'fiscal_year' => $fiscalYear,
            'property_incentive_discount' => 100,
            'street_lighting' => 250,
            'administrative_charge' => 2619,
        ]);

        $entries = $this->build($cadastralCode, [$year]);

        $this->assertSame($year['total'], $this->debitedOn(self::BANK, $entries['lines']));
    }

    public function test_fire_department_and_interest_leave_no_balance_on_their_receivable(): void
    {
        $entries = $this->build(CubarralChart::RURAL, [$this->year2018()]);

        foreach (['130562002', '130507001', '138435002'] as $receivable) {
            $this->assertSame(0, $this->balanceOf($receivable, $entries['lines']), "Receivable {$receivable} should net to zero.");
        }
    }

    public function test_street_lighting_is_recognized_and_collected_on_the_bank(): void
    {
        $streetLightingOnly = array_values(array_filter(
            $this->build(CubarralChart::RURAL, [$this->year2018(['street_lighting' => 250])])['lines'],
            fn (array $line): bool => strpos($line['description'], 'Alumbrado') !== false
        ));

        $this->assertEqualsCanonicalizing([
            ['410545001', 0, 250], ['130545001', 250, 0], ['130545001', 0, 250], [self::BANK, 250, 0],
        ], $this->movements($streetLightingOnly));
    }

    public function test_the_incentive_discount_is_credited_with_the_property_tax_and_debited_on_its_own_account(): void
    {
        $year = ['property' => 900, 'property_incentive_discount' => 100, 'total' => 900]
            + ContabilizacionReciboCaja::emptyYear(2026);

        $entries = $this->build(CubarralChart::URBAN, [$year]);

        $this->assertEqualsCanonicalizing([
            ['130507001', 0, 1000], [self::BANK, 900, 0], ['419510001', 100, 0],
        ], $this->movements($entries['lines']));
        $this->assertSame([['1.1.01.01.200.01', 900, '01']], $this->budget($entries));
    }

    public function test_budget_lines_carry_each_concepts_amount_under_its_income_code(): void
    {
        $entries = $this->build(CubarralChart::RURAL, [$this->year2018(['street_lighting' => 250])]);

        $this->assertEqualsCanonicalizing([
            ['1.1.01.01.200.02', 1009, '04'],   // property tax 1188 less environmental 179
            ['1.1.01.01.014.02', 179, '04'],
            ['1.1.01.02.212', 36, '04'],
            ['1.1.02.03.002', 2768, '04'],
            ['1.1.02.03.002', 416, '04'],
            ['1.1.02.03.002', 83, '04'],
            ['1.1.01.02.211', 250, '04'],
        ], $this->budget($entries));
    }

    public function test_the_property_tax_budget_keeps_the_environmental_surcharge_in_years_ams_did_not_charge_it(): void
    {
        $year = ['property' => 1188, 'total' => 1188] + ContabilizacionReciboCaja::emptyYear(2018);

        $this->assertSame([['1.1.01.01.200.02', 1188, '04']], $this->budget($this->build(CubarralChart::RURAL, [$year])));
    }

    public function test_the_administrative_charge_is_booked_on_concept_35_like_the_cash_desk(): void
    {
        $entries = $this->build(CubarralChart::RURAL, [$this->year2018(['fiscal_year' => 2026, 'administrative_charge' => 2619])]);

        $chargeOnly = array_values(array_filter(
            $entries['lines'],
            fn (array $line): bool => strpos($line['description'], 'impresion') !== false
        ));

        $this->assertEqualsCanonicalizing([
            ['411090001', 0, 2619], ['131190001', 2619, 0], ['131190001', 0, 2619], [self::BANK, 2619, 0],
        ], $this->movements($chargeOnly));
        $this->assertContains(['1.1.02.02.015', 2619, '03'], $this->budget($entries));
    }

    /**
     * @return array<string, array{list<string>, array<string, int>, string}>
     */
    public static function missingConcepts(): array
    {
        return [
            'property tax' => [['23'], [], 'predial del código de ingreso predial 04'],
            'environmental surcharge' => [['25'], [], 'sobretasa ambiental del código de ingreso predial 04'],
            'fire department surcharge' => [['27'], [], 'sobretasa bomberil del código de ingreso predial 04'],
            'property tax interest' => [['28'], [], 'concepto 28 del código de ingreso predial 04'],
            'environmental surcharge interest' => [['29'], [], 'concepto 29 del código de ingreso predial 04'],
            'fire department surcharge interest' => [['30'], [], 'concepto 30 del código de ingreso predial 04'],
            'prompt payment discount' => [['31'], ['property_incentive_discount' => 100], 'concepto 31 del código de ingreso predial 04'],
            'street lighting' => [['34'], ['street_lighting' => 250], 'concepto 34 del código de ingreso predial 04'],
            'receipt fee' => [['35'], ['administrative_charge' => 2619], 'concepto 35 del código de ingreso predial 04'],
        ];
    }

    /**
     * @param list<string> $concepts
     * @param array<string, int> $changes
     */
    #[DataProvider('missingConcepts')]
    public function test_an_amount_without_a_configured_concept_is_refused(array $concepts, array $changes, string $missing): void
    {
        try {
            $this->build(CubarralChart::RURAL, [$this->year2018($changes)], array_diff_key(CubarralChart::ACCOUNTS, array_flip($concepts)));
            $this->fail('Money was left out of the entries.');
        } catch (MissingAccounts $e) {
            $this->assertSame([$missing], $e->missing);
        }
    }

    public function test_a_concept_that_is_not_charged_need_not_be_configured(): void
    {
        $accounts = array_diff_key(CubarralChart::ACCOUNTS, array_flip(['31', '34', '35']));

        $this->assertSame(
            $this->build(CubarralChart::RURAL, [$this->year2018()]),
            $this->build(CubarralChart::RURAL, [$this->year2018()], $accounts)
        );
    }

    public function test_a_concept_without_its_income_account_leaves_the_entries_unbalanced(): void
    {
        $accounts = CubarralChart::ACCOUNTS;
        $accounts['28'] = [['130507001', true, false]];

        // The bank is debited what was paid, and nothing says why the receivable was.
        $this->expectException(MissingAccounts::class);
        $this->expectExceptionMessage('El asiento no cuadra: débitos 75.57 y créditos 47.89');

        $this->build(CubarralChart::RURAL, [$this->year2018()], $accounts);
    }

    public function test_a_concept_with_two_receivable_accounts_would_collect_the_money_twice(): void
    {
        $accounts = CubarralChart::ACCOUNTS;
        $accounts['23'][] = ['130507099', true, false];

        // The entries balance, and the bank would be debited 1188 more than was paid.
        $this->expectException(MissingAccounts::class);
        $this->expectExceptionMessage('llevan a la cuenta 111006097 58.58 y el recibo es de 46.70');

        $this->build(CubarralChart::RURAL, [$this->year2018()], $accounts);
    }

    public function test_the_administrative_charge_rides_on_the_latest_fiscal_year(): void
    {
        $years = ContabilizacionReciboCaja::assignAdministrativeCharge([
            ['fiscal_year' => 2026, 'total' => 100, 'administrative_charge' => 0],
            ['fiscal_year' => 2018, 'total' => 50, 'administrative_charge' => 0],
        ], 2619);

        $this->assertSame([2719, 50], array_column($years, 'total'));
        $this->assertSame([2619, 0], array_column($years, 'administrative_charge'));
    }

    public function test_assessment_details_collapse_into_year_amounts(): void
    {
        $detail = fn (string $type, array $values = []): array => $values + [
            'type' => $type,
            'net_value' => '0',
            'incentive_discount' => '0',
            'interest' => '0',
            'interest_discount' => '0',
            'total' => '0',
        ];

        [$withEnvironmental, $withoutEnvironmental] = ContabilizacionReciboCaja::summarizeAssessments(new AmsRequest([], contract: 1), [
            ['fiscal_year' => 2018, 'details' => [
                $detail('property', ['net_value' => '900', 'incentive_discount' => '100', 'interest' => '50', 'interest_discount' => '20', 'total' => '930']),
                $detail('environmental', ['net_value' => '179', 'interest' => '416', 'total' => '595']),
                $detail('fire_department', ['net_value' => '36', 'total' => '36']),
                $detail('street_lighting', ['net_value' => '250', 'total' => '250']),
            ]],
            ['fiscal_year' => 2019, 'details' => [$detail('property', ['net_value' => '1224', 'total' => '1224'])]],
        ]);

        $this->assertSame([
            'fiscal_year' => 2018,
            'property' => 90000,
            'property_incentive_discount' => 10000,
            'property_interest' => 3000,
            'environmental' => 17900,
            'environmental_interest' => 41600,
            'environmental_charged' => true,
            'fire_department' => 3600,
            'fire_department_interest' => 0,
            'street_lighting' => 25000,
            'administrative_charge' => 0,
            'total' => 181100,
        ], $withEnvironmental);
        $this->assertFalse($withoutEnvironmental['environmental_charged']);
    }

    /**
     * @return array<string, array{array<string, mixed>, class-string, string}>
     */
    public static function wrongDetails(): array
    {
        return [
            'the parts are a peso under the total' => [['net_value' => '899'], AmountMismatch::class, 'Vigencia 2018, predial: el valor (899) más el interés (50) menos su descuento (20) no dan el total (930).'],
            'the parts are a peso over the total' => [['total' => '929'], AmountMismatch::class, 'no dan el total (929).'],
            'more discount than interest' => [['interest' => '10', 'total' => '890'], AmountMismatch::class, 'el descuento del interés (20) es mayor que el interés (10).'],
            'a negative amount' => [['net_value' => '-900', 'total' => '-870'], InvalidPayloadException::class, 'Vigencia 2018, predial: net_value debe ser un valor en pesos enteros'],
            'cents' => [['net_value' => '900.00'], InvalidPayloadException::class, 'net_value debe ser un valor en pesos enteros'],
            'a number instead of text' => [['net_value' => 900], InvalidPayloadException::class, 'net_value debe ser un valor en pesos enteros'],
            'a missing amount' => [['incentive_discount' => null], InvalidPayloadException::class, 'incentive_discount debe ser'],
            'an unknown type' => [['type' => 'stamp'], InvalidPayloadException::class, 'Tipo de detalle desconocido: stamp.'],
            'street lighting with interest' => [['type' => 'street_lighting'], InvalidPayloadException::class, 'El interés del alumbrado público no tiene concepto contable.'],
        ];
    }

    /**
     * @param array<string, mixed> $changes
     * @param class-string $refusal
     */
    #[DataProvider('wrongDetails')]
    public function test_a_detail_that_does_not_add_up_or_is_not_whole_pesos_is_refused(array $changes, string $refusal, string $message): void
    {
        $detail = $changes + ['type' => 'property', 'net_value' => '900', 'incentive_discount' => '100', 'interest' => '50', 'interest_discount' => '20', 'total' => '930'];

        try {
            ContabilizacionReciboCaja::summarizeAssessments(new AmsRequest([], contract: 1), [['fiscal_year' => 2018, 'details' => [$detail]]]);
            $this->fail('It was taken.');
        } catch (InvalidPayloadException $e) {
            $this->assertSame($refusal, $e::class);
            $this->assertStringContainsString($message, $e->getMessage());
        }
    }

    public function test_an_ams_older_than_the_contract_may_send_numbers_with_cents(): void
    {
        $detail = ['type' => 'property', 'net_value' => 900.1, 'incentive_discount' => 0, 'interest' => '50.20', 'interest_discount' => 0.1, 'total' => 950.2];

        [$year] = ContabilizacionReciboCaja::summarizeAssessments(new AmsRequest([]), [['fiscal_year' => 2018, 'details' => [$detail]]]);

        $this->assertSame(['900.10', '50.10', '950.20'], array_map(Cents::toString(...), [$year['property'], $year['property_interest'], $year['total']]));
    }

    /**
     * Fiscal year 2018 of receipt 48259.
     *
     * @param array<string, int|bool> $changes
     *
     * @return array<string, int|bool>
     */
    private function year2018(array $changes = []): array
    {
        $year = $changes + [
            'fiscal_year' => 2018,
            'property' => 1188,
            'property_interest' => 2768,
            'environmental' => 179,
            'environmental_interest' => 416,
            'environmental_charged' => true,
            'fire_department' => 36,
            'fire_department_interest' => 83,
        ] + ContabilizacionReciboCaja::emptyYear(2018);
        $year['total'] = array_sum(array_intersect_key($year, array_flip([
            'property', 'property_interest', 'environmental', 'environmental_interest', 'fire_department', 'fire_department_interest', 'street_lighting', 'administrative_charge',
        ])));

        return $year;
    }

    /**
     * Builds the entries over the Cubarral chart.
     *
     * @param array<int, array<string, int|bool>> $years
     * @param array<array-key, list<array{string, bool, bool}>> $accounts
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function build(string $cadastralCode, array $years, array $accounts = CubarralChart::ACCOUNTS): array
    {
        return ContabilizacionReciboCaja::buildEntriesWith(
            CubarralChart::incomeConcepts(...),
            fn (string $concept): array => CubarralChart::conceptAccounts($concept, $accounts),
            $cadastralCode,
            $years,
            self::BANK,
            2026
        );
    }

    /**
     * @param array<int, array<string, mixed>> $lines
     *
     * @return array<int, array{string, int, int}>
     */
    private function movements(array $lines): array
    {
        return array_map(fn (array $line): array => [$line['account'], $line['debit'], $line['credit']], $lines);
    }

    /**
     * @param array{budget: array<int, array<string, mixed>>} $entries
     *
     * @return array<int, array{string, int, string}>
     */
    private function budget(array $entries): array
    {
        return array_map(fn (array $line): array => [$line['account'], $line['amount'], $line['income_code']], $entries['budget']);
    }

    /**
     * @param array<int, array<string, mixed>> $lines
     */
    private function debitedOn(string $account, array $lines): int
    {
        return array_sum(array_map(fn (array $line): int => $line['account'] === $account ? $line['debit'] : 0, $lines));
    }

    /**
     * @param array<int, array<string, mixed>> $lines
     */
    private function balanceOf(string $account, array $lines): int
    {
        return array_sum(array_map(
            fn (array $line): int => $line['account'] === $account ? $line['debit'] - $line['credit'] : 0,
            $lines
        ));
    }
}
