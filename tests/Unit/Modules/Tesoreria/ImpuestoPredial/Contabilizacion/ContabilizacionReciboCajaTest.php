<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Contabilizacion;

use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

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

    /** Rows of `conceptoscontables_det` (modulo 4, tipo PR): concept => [[account, is_debit, is_credit], ...]. */
    private const ACCOUNTS = [
        '20' => [['130507001', true, false], ['410507001', false, true]],
        '21' => [['130507002', true, false], ['410507002', false, true]],
        '22' => [['130507003', true, false], ['410507003', false, true]],
        '23' => [['130507004', true, false], ['410507004', false, true]],
        '24' => [['240719001', false, true], ['240719001', true, false]],
        '25' => [['240719003', true, false], ['240719003', false, true]],
        '26' => [['130562001', true, false], ['410562001', false, true]],
        '27' => [['410562002', false, true], ['130562002', true, false]],
        '28' => [['130507001', true, false], ['410507002', false, true]],
        '29' => [['240719002', false, true], ['240719002', true, false]],
        '30' => [['138435002', true, false], ['411003002', false, true]],
        '31' => [['419510001', false, true]],
        '34' => [['130545001', true, false], ['410545001', false, true]],
        '35' => [['131190001', true, false], ['411090001', false, true]],
    ];

    /** Budget account and source of each concept in `tesoingresos_predial_det`. */
    private const BUDGET = [
        '20' => ['1.1.01.01.200.01', '1.2.1.0.00'],
        '22' => ['1.1.01.01.200.01', '1.2.1.0.00'],
        '21' => ['1.1.01.01.200.02', '1.2.1.0.00'],
        '23' => ['1.1.01.01.200.02', '1.2.1.0.00'],
        '24' => ['1.1.01.01.014.01', '1.2.3.1.01'],
        '25' => ['1.1.01.01.014.02', '1.2.3.1.01'],
        '26' => ['1.1.01.02.212', '1.2.3.1.14'],
        '27' => ['1.1.01.02.212', '1.2.3.1.14'],
        '28' => ['1.1.02.03.002', '1.2.1.0.00'],
        '29' => ['1.1.02.03.002', '1.2.1.0.00'],
        '30' => ['1.1.02.03.002', '1.2.1.0.00'],
        '31' => ['', ''],
        '32' => ['', ''],
        '33' => ['', ''],
        '34' => ['1.1.01.02.211', '1.2.3.1.05'],
        '35' => ['1.1.02.02.015', '1.2.1.0.00'],
    ];

    /** Concepts of each income code: property tax, environmental and fire department vary, the rest are shared. */
    private const CONCEPTS_BY_INCOME_CODE = [
        '01' => ['20', '24', '26'],
        '02' => ['22', '24', '26'],
        '03' => ['21', '25', '27'],
        '04' => ['23', '25', '27'],
    ];

    private const URBAN = '010001000009001';

    private const RURAL = '000100010001000';

    /**
     * @return array<string, array{string, int, string}>
     */
    public static function incomeCodes(): array
    {
        return [
            'urban, current year' => [self::URBAN, 2026, '01'],
            'urban, prior year' => [self::URBAN, 2018, '02'],
            'rural, current year' => [self::RURAL, 2026, '03'],
            'rural, prior year' => [self::RURAL, 2018, '04'],
        ];
    }

    #[DataProvider('incomeCodes')]
    public function test_the_income_code_follows_the_property_zone_and_the_fiscal_year(string $cadastralCode, int $fiscalYear, string $incomeCode): void
    {
        $this->assertSame($incomeCode, ContabilizacionReciboCaja::incomeCode($cadastralCode, $fiscalYear === 2026));
        $this->assertSame(
            [['income_code' => $incomeCode, 'amount' => 4670.0]],
            $this->build($cadastralCode, [$this->year2018(['fiscal_year' => $fiscalYear])])['receipt_details']
        );
    }

    public function test_a_prior_year_of_a_rural_property_books_the_lines_the_cash_desk_books(): void
    {
        $entries = $this->build(self::RURAL, [$this->year2018()]);

        $this->assertEqualsCanonicalizing([
            // Property tax, prior years (23): receivable against the bank.
            ['130507004', 0.0, 1188.0], [self::BANK, 1188.0, 0.0],
            // Environmental surcharge (25): the liability account against the bank.
            ['240719003', 0.0, 179.0], [self::BANK, 179.0, 0.0],
            // Fire department surcharge (27): recognition, then the receivable against the bank.
            ['410562002', 0.0, 36.0], ['130562002', 36.0, 0.0], ['130562002', 0.0, 36.0], [self::BANK, 36.0, 0.0],
            // Property tax interest (28).
            ['410507002', 0.0, 2768.0], ['130507001', 2768.0, 0.0], ['130507001', 0.0, 2768.0], [self::BANK, 2768.0, 0.0],
            // Environmental surcharge interest (29).
            ['240719002', 0.0, 416.0], [self::BANK, 416.0, 0.0],
            // Fire department surcharge interest (30).
            ['411003002', 0.0, 83.0], ['138435002', 83.0, 0.0], ['138435002', 0.0, 83.0], [self::BANK, 83.0, 0.0],
        ], $this->movements($entries['lines']));

        ContabilizacionReciboCaja::assertBalanced($entries['lines']);
    }

    #[DataProvider('incomeCodes')]
    public function test_the_bank_is_debited_exactly_what_was_collected(string $cadastralCode, int $fiscalYear, string $incomeCode): void
    {
        $year = $this->year2018([
            'fiscal_year' => $fiscalYear,
            'property_incentive_discount' => 100.0,
            'street_lighting' => 250.0,
            'administrative_charge' => 2619.0,
        ]);
        $year['total'] += 250.0 + 2619.0;

        $entries = $this->build($cadastralCode, [$year]);

        ContabilizacionReciboCaja::assertBalanced($entries['lines']);
        $this->assertSame($year['total'], $this->debitedOn(self::BANK, $entries['lines']));
    }

    public function test_fire_department_and_interest_leave_no_balance_on_their_receivable(): void
    {
        $entries = $this->build(self::RURAL, [$this->year2018()]);

        foreach (['130562002', '130507001', '138435002'] as $receivable) {
            $this->assertSame(0.0, $this->balanceOf($receivable, $entries['lines']), "Receivable {$receivable} should net to zero.");
        }
    }

    public function test_street_lighting_is_recognized_and_collected_on_the_bank(): void
    {
        $streetLightingOnly = array_values(array_filter(
            $this->build(self::RURAL, [$this->year2018(['street_lighting' => 250.0])])['lines'],
            fn (array $line): bool => strpos($line['description'], 'Alumbrado') !== false
        ));

        $this->assertEqualsCanonicalizing([
            ['410545001', 0.0, 250.0], ['130545001', 250.0, 0.0], ['130545001', 0.0, 250.0], [self::BANK, 250.0, 0.0],
        ], $this->movements($streetLightingOnly));
    }

    public function test_the_incentive_discount_is_credited_with_the_property_tax_and_debited_on_its_own_account(): void
    {
        $year = ['property' => 900.0, 'property_incentive_discount' => 100.0, 'total' => 900.0]
            + ContabilizacionReciboCaja::emptyYear(2026);

        $entries = $this->build(self::URBAN, [$year]);

        $this->assertEqualsCanonicalizing([
            ['130507001', 0.0, 1000.0], [self::BANK, 900.0, 0.0], ['419510001', 100.0, 0.0],
        ], $this->movements($entries['lines']));
        $this->assertSame([['1.1.01.01.200.01', 900.0, '01']], $this->budget($entries));
    }

    public function test_budget_lines_carry_each_concepts_amount_under_its_income_code(): void
    {
        $entries = $this->build(self::RURAL, [$this->year2018(['street_lighting' => 250.0])]);

        $this->assertEqualsCanonicalizing([
            ['1.1.01.01.200.02', 1009.0, '04'],   // property tax 1188 less environmental 179
            ['1.1.01.01.014.02', 179.0, '04'],
            ['1.1.01.02.212', 36.0, '04'],
            ['1.1.02.03.002', 2768.0, '04'],
            ['1.1.02.03.002', 416.0, '04'],
            ['1.1.02.03.002', 83.0, '04'],
            ['1.1.01.02.211', 250.0, '04'],
        ], $this->budget($entries));
    }

    public function test_the_property_tax_budget_keeps_the_environmental_surcharge_in_years_ams_did_not_charge_it(): void
    {
        $year = ['property' => 1188.0, 'total' => 1188.0] + ContabilizacionReciboCaja::emptyYear(2018);

        $this->assertSame([['1.1.01.01.200.02', 1188.0, '04']], $this->budget($this->build(self::RURAL, [$year])));
    }

    public function test_the_administrative_charge_is_booked_on_concept_35_like_the_cash_desk(): void
    {
        $entries = $this->build(self::RURAL, [$this->year2018(['fiscal_year' => 2026, 'administrative_charge' => 2619.0])]);

        $chargeOnly = array_values(array_filter(
            $entries['lines'],
            fn (array $line): bool => strpos($line['description'], 'impresion') !== false
        ));

        $this->assertEqualsCanonicalizing([
            ['411090001', 0.0, 2619.0], ['131190001', 2619.0, 0.0], ['131190001', 0.0, 2619.0], [self::BANK, 2619.0, 0.0],
        ], $this->movements($chargeOnly));
        $this->assertContains(['1.1.02.02.015', 2619.0, '03'], $this->budget($entries));
    }

    public function test_a_tenant_without_concept_35_leaves_the_administrative_charge_unbooked(): void
    {
        $accounts = self::ACCOUNTS;
        unset($accounts['35']);

        $withCharge = $this->build(self::RURAL, [$this->year2018(['fiscal_year' => 2026, 'administrative_charge' => 2619.0])], $accounts);
        $withoutCharge = $this->build(self::RURAL, [$this->year2018(['fiscal_year' => 2026])]);

        $this->assertSame($withoutCharge['lines'], $withCharge['lines']);
        $this->assertSame($withoutCharge['budget'], $withCharge['budget']);
    }

    public function test_an_amount_without_a_configured_concept_is_refused(): void
    {
        $accounts = self::ACCOUNTS;
        unset($accounts['27']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('sobretasa bomberil');

        $this->build(self::RURAL, [$this->year2018()], $accounts);
    }

    public function test_the_administrative_charge_rides_on_the_latest_fiscal_year(): void
    {
        $years = ContabilizacionReciboCaja::assignAdministrativeCharge([
            ['fiscal_year' => 2026, 'total' => 100.0, 'administrative_charge' => 0.0],
            ['fiscal_year' => 2018, 'total' => 50.0, 'administrative_charge' => 0.0],
        ], 2619.0);

        $this->assertSame([2719.0, 50.0], array_column($years, 'total'));
        $this->assertSame([2619.0, 0.0], array_column($years, 'administrative_charge'));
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

        [$withEnvironmental, $withoutEnvironmental] = ContabilizacionReciboCaja::summarizeAssessments([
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
            'property' => 900.0,
            'property_incentive_discount' => 100.0,
            'property_interest' => 30.0,
            'environmental' => 179.0,
            'environmental_interest' => 416.0,
            'environmental_charged' => true,
            'fire_department' => 36.0,
            'fire_department_interest' => 0.0,
            'street_lighting' => 250.0,
            'administrative_charge' => 0.0,
            'total' => 1811.0,
        ], $withEnvironmental);
        $this->assertFalse($withoutEnvironmental['environmental_charged']);
    }

    /**
     * Fiscal year 2018 of receipt 48259.
     *
     * @param array<string, int|float|bool> $changes
     *
     * @return array<string, int|float|bool>
     */
    private function year2018(array $changes = []): array
    {
        return $changes + [
            'fiscal_year' => 2018,
            'property' => 1188.0,
            'property_interest' => 2768.0,
            'environmental' => 179.0,
            'environmental_interest' => 416.0,
            'environmental_charged' => true,
            'fire_department' => 36.0,
            'fire_department_interest' => 83.0,
            'total' => 4670.0,
        ] + ContabilizacionReciboCaja::emptyYear(2018);
    }

    /**
     * Builds the entries over the Cubarral chart.
     *
     * @param array<int, array<string, int|float|bool>> $years
     * @param array<string, array<int, array{string, bool, bool}>>|null $accounts
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function build(string $cadastralCode, array $years, ?array $accounts = null): array
    {
        $accounts = $accounts ?? self::ACCOUNTS;

        $incomeConceptsOf = function (string $incomeCode): array {
            $concepts = array_merge(self::CONCEPTS_BY_INCOME_CODE[$incomeCode], ['28', '29', '30', '31', '32', '33', '34', '35']);
            sort($concepts);

            return array_map(fn (string $concept): array => [
                'concept' => $concept,
                'budget_account' => self::BUDGET[$concept][0],
                'source' => self::BUDGET[$concept][1],
            ], $concepts);
        };

        $accountsOf = fn (string $concept): array => array_map(
            fn (array $row): array => ['account' => $row[0], 'is_debit' => $row[1], 'is_credit' => $row[2]],
            $accounts[$concept] ?? []
        );

        return ContabilizacionReciboCaja::buildEntriesWith($incomeConceptsOf, $accountsOf, $cadastralCode, $years, self::BANK, 2026);
    }

    /**
     * @param array<int, array<string, mixed>> $lines
     *
     * @return array<int, array{string, float, float}>
     */
    private function movements(array $lines): array
    {
        return array_map(fn (array $line): array => [$line['account'], $line['debit'], $line['credit']], $lines);
    }

    /**
     * @param array{budget: array<int, array<string, mixed>>} $entries
     *
     * @return array<int, array{string, float, string}>
     */
    private function budget(array $entries): array
    {
        return array_map(fn (array $line): array => [$line['account'], $line['amount'], $line['income_code']], $entries['budget']);
    }

    /**
     * @param array<int, array<string, mixed>> $lines
     */
    private function debitedOn(string $account, array $lines): float
    {
        return (float) array_sum(array_map(fn (array $line): float => $line['account'] === $account ? $line['debit'] : 0.0, $lines));
    }

    /**
     * @param array<int, array<string, mixed>> $lines
     */
    private function balanceOf(string $account, array $lines): float
    {
        return (float) array_sum(array_map(
            fn (array $line): float => $line['account'] === $account ? $line['debit'] - $line['credit'] : 0.0,
            $lines
        ));
    }
}
