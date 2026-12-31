<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\ReciboCaja\CobroRecibo;
use Modules\Tesoreria\ReciboCaja\ContabilizacionContext;
use Modules\Tesoreria\ReciboCaja\ContabilizacionPredial;
use Modules\Tesoreria\ReciboCaja\InvalidReciboCaja;
use Modules\Tesoreria\ReciboCaja\ReciboCajaCatalog;
use Modules\Tesoreria\ReciboCaja\ReciboCajaQueries;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\PuenteAms\CubarralChart;
use Tests\Unit\Modules\Tesoreria\PuenteAms\ReceiptCases;

/**
 * The voucher of a property tax receipt of the cash desk, of generated
 * settlements: the same accounts and pesos as the bridge books for the same
 * document, also when it was issued the year before it is collected.
 */
final class GeneratedDeskReceiptsTest extends TestCase
{
    use CashReceiptTables;
    use ReceiptCases;

    private const string CASH = '110505';

    private const string FEE_INCOME = '90';

    private const string FEE_ACCOUNT = '481090';

    public function test_every_peso_of_a_settlement_is_booked_in_its_account(): void
    {
        $con = $this->chart();

        $this->eachCase(400, $this->settlement(...), function (array $settlement) use ($con): void {
            $this->store($con, $settlement);
            $ledger = $this->post($con, $settlement);

            $expected = $this->expected($settlement['cadastral_code'], $settlement['assessments'], self::CASH, $settlement['charge']);
            $expected[self::CASH] = ($expected[self::CASH] ?? 0) + $settlement['fee'] * 100;
            $expected[self::FEE_ACCOUNT] = -$settlement['fee'] * 100;
            $expected = array_filter($expected);
            ksort($expected);

            $lines = array_map(static fn (ComprobanteLine $line): array => ['account' => $line->account, 'debit' => $line->debit, 'credit' => $line->credit], $ledger->voucherLines());
            foreach ($lines as $line) {
                // Whole rows stay as they came: the desk rounds them on floats.
                $this->assertMatchesRegularExpression('/^\d+$/', $line['debit'].$line['credit']);
            }
            $this->assertSame($expected, array_map(static fn (int $pesos): int => $pesos * 100, $this->balances($lines)));

            // The surcharge collected with the tax comes off the tax's budget line, when it has one.
            $isOff = static fn (array $year): bool => $settlement['charges_surcharge'] && $year['predial'] + $year['descuentos'] > 0;
            $surcharge = array_sum(array_column(array_filter($settlement['years'], $isOff), 'medioambiente'));
            $budget = array_sum(array_map(intval(...), array_column($ledger->budgetLines(), 'value')));
            $this->assertSame($this->totalOf($settlement['assessments']) + $settlement['charge'] - $surcharge, $budget);
        });
    }

    /**
     * `predial` is already net of the discount. The legacy screen
     * took it off again in the years before the one on the screen, so the bank
     * was debited less than was collected.
     */
    public function test_a_settlement_of_last_year_with_a_discount_is_collected_whole(): void
    {
        $con = $this->chart();
        $assessments = [['fiscal_year' => 2025, 'details' => [
            ['type' => 'property', 'net_value' => '90000', 'incentive_discount' => '10000', 'interest' => '0', 'interest_discount' => '0', 'total' => '90000'],
        ]]];
        $settlement = ['cadastral_code' => CubarralChart::URBAN, 'assessments' => $assessments, 'years' => $this->years($assessments, 0), 'charge' => 0, 'fee' => 0, 'charges_surcharge' => false];
        $this->store($con, $settlement);

        $ledger = $this->post($con, $settlement);

        $this->assertSame([
            ['130507003', '0', '100000'], [self::CASH, '90000', '0'], ['419510001', '10000', '0'],
        ], array_map(static fn (ComprobanteLine $line): array => [$line->account, $line->debit, $line->credit], $ledger->voucherLines()));
        $this->assertSame(['90000'], array_column($ledger->budgetLines(), 'value'));
    }

    public function test_a_component_without_account_is_named_and_refused(): void
    {
        $con = $this->chart();
        $con->query("DELETE FROM conceptoscontables_det WHERE codigo IN ('29', '34')");
        $assessments = [['fiscal_year' => 2024, 'details' => [
            ['type' => 'property', 'net_value' => '1000', 'incentive_discount' => '0', 'interest' => '100', 'interest_discount' => '0', 'total' => '1100'],
            ['type' => 'environmental', 'net_value' => '50', 'incentive_discount' => '0', 'interest' => '5', 'interest_discount' => '0', 'total' => '55'],
            ['type' => 'street_lighting', 'net_value' => '20', 'incentive_discount' => '0', 'interest' => '0', 'interest_discount' => '0', 'total' => '20'],
        ]]];
        $settlement = ['cadastral_code' => CubarralChart::URBAN, 'assessments' => $assessments, 'years' => $this->years($assessments, 0), 'charge' => 0, 'fee' => 0, 'charges_surcharge' => false];
        $this->store($con, $settlement);

        $this->expectExceptionObject(new InvalidReciboCaja(
            'Faltan cuentas contables para recaudar esta liquidación: 2024: interés de la sobretasa ambiental (ingreso predial 02); 2024: alumbrado público (ingreso predial 02). Revise la programación contable de esos conceptos.',
        ));
        $this->post($con, $settlement);
    }

    public function test_a_year_whose_parts_are_not_its_total_is_refused(): void
    {
        $con = $this->chart();
        $settlement = $this->oneYear();
        $settlement['years'][0]['totaliquidavig'] = 1001;
        $this->store($con, $settlement);

        $this->expectExceptionObject(new InvalidReciboCaja(
            'El comprobante lleva a la caja o al banco $1,000.00 y el recibo es de $1,001.00. Revise que los valores de la liquidación sumen su total y que ningún concepto tenga más de una cuenta por cobrar.',
        ));
        $this->post($con, $settlement);
    }

    public function test_a_concept_that_collects_twice_is_refused(): void
    {
        $con = $this->chart();
        $this->account($con, '20', 'PR', '130507099', true, false);
        $settlement = $this->oneYear();
        $this->store($con, $settlement);

        $this->expectException(InvalidReciboCaja::class);
        $this->expectExceptionMessage('lleva a la caja o al banco $2,000.00 y el recibo es de $1,000.00');
        $this->post($con, $settlement);
    }

    /**
     * @return array<string, mixed>
     */
    private function settlement(): array
    {
        $assessments = $this->assessments($this->chance(60) ? self::YEAR : self::YEAR - 1);
        $charge = $this->chance(30) ? $this->pesos() : 0;

        return [
            'cadastral_code' => $this->cadastralCode(),
            'assessments' => $assessments,
            'years' => $this->years($assessments, $charge),
            'charge' => $charge,
            'fee' => $this->chance(30) ? $this->pesos(1) : 0,
            'charges_surcharge' => $this->chance(50),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function oneYear(): array
    {
        $assessments = [['fiscal_year' => self::YEAR, 'details' => [
            ['type' => 'property', 'net_value' => '1000', 'incentive_discount' => '0', 'interest' => '0', 'interest_discount' => '0', 'total' => '1000'],
        ]]];

        return ['cadastral_code' => CubarralChart::URBAN, 'assessments' => $assessments, 'years' => $this->years($assessments, 0), 'charge' => 0, 'fee' => 0, 'charges_surcharge' => false];
    }

    /**
     * The years as `tesoliquidapredial_det` and `_desc` keep them, with the
     * administrative charge on the last one.
     *
     * @param  list<array<string, mixed>>  $assessments
     * @return list<array<string, int>>
     */
    private function years(array $assessments, int $charge): array
    {
        $years = [];
        foreach ($assessments as $assessment) {
            $part = static fn (string $type, string $field): int => (int) (array_column($assessment['details'], $field, 'type')[$type] ?? 0);
            $years[] = [
                'vigliquidada' => $assessment['fiscal_year'],
                'predial' => $part('property', 'net_value'), 'descuentos' => $part('property', 'incentive_discount'), 'intpredial' => $part('property', 'interest'),
                'bomberil' => $part('fire_department', 'net_value'), 'intbomb' => $part('fire_department', 'interest'),
                'medioambiente' => $part('environmental', 'net_value'), 'intmedioambiente' => $part('environmental', 'interest'),
                'totaliquidavig' => $this->totalOf([$assessment]),
                'descuentointpredial' => $part('property', 'interest_discount'), 'descuentointbomberil' => $part('fire_department', 'interest_discount'),
                'descuentointambiental' => $part('environmental', 'interest_discount'),
                'val_alumbrado' => $part('street_lighting', 'net_value'), 'cobro_papeleria' => 0,
            ];
        }
        $last = array_key_last($years);
        $years[$last]['cobro_papeleria'] = $charge;
        $years[$last]['totaliquidavig'] += $charge;

        return $years;
    }

    /**
     * @param  array<string, mixed>  $settlement
     */
    private function store(mysqli $con, array $settlement): void
    {
        foreach (['tesoliquidapredial', 'tesoliquidapredial_det', 'tesoliquidapredial_desc'] as $table) {
            $con->query("DELETE FROM {$table}");
        }
        $this->insert($con, 'tesoliquidapredial', ['idpredial' => 31, 'codigocatastral' => $settlement['cadastral_code'], 'estado' => 'S']);
        $discounts = array_flip(['descuentointpredial', 'descuentointbomberil', 'descuentointambiental', 'val_alumbrado', 'cobro_papeleria']);
        foreach ($settlement['years'] as $year) {
            $this->insert($con, 'tesoliquidapredial_det', ['idpredial' => 31, 'estado' => 'S', ...array_diff_key($year, $discounts)]);
            $this->insert($con, 'tesoliquidapredial_desc', ['id_predial' => 31, 'vigencia' => $year['vigliquidada'], ...array_intersect_key($year, $discounts)]);
        }
    }

    /**
     * @param  array<string, mixed>  $settlement
     */
    private function post(mysqli $con, array $settlement): ReciboCajaQueries
    {
        $catalog = new ReciboCajaCatalog($con);
        $ledger = new ReciboCajaQueries($con, isDraft: true);
        $fee = $settlement['fee'] > 0 ? new CobroRecibo(self::FEE_INCOME, (string) $settlement['fee'], true) : CobroRecibo::none();
        $context = new ContabilizacionContext('8', '2026-01-05', (string) self::YEAR, '900', self::CASH, 'caja', '16');
        $lines = $catalog->settlement(TipoRecibo::PropertyTax, '31', (string) self::YEAR, $fee)->lines;

        (new ContabilizacionPredial($ledger, $catalog, $settlement['charges_surcharge']))->post($context, '31', $fee, $lines);

        return $ledger;
    }

    private function chart(): mysqli
    {
        $con = $this->cashReceiptDatabase();
        foreach (['01', '02', '03', '04'] as $income) {
            foreach (CubarralChart::incomeConcepts($income) as $concept) {
                $this->insert($con, 'tesoingresos_predial_det', ['codigo' => $income, 'concepto' => $concept['concept'], 'porcentaje' => '100', 'cuentapres' => $concept['budget_account'], 'estado' => 'S', 'vigencia' => '2020', 'fuente' => $concept['source']]);
            }
        }
        foreach (CubarralChart::ACCOUNTS as $concept => $accounts) {
            foreach ($accounts as [$account, $isDebit, $isCredit]) {
                $this->account($con, (string) $concept, 'PR', $account, $isDebit, $isCredit);
            }
        }
        $this->insert($con, 'tesoingresos_predial_det', ['codigo' => self::FEE_INCOME, 'concepto' => 'F1', 'porcentaje' => '100', 'cuentapres' => '1.1.09', 'estado' => 'S', 'vigencia' => '2020']);
        $this->account($con, 'F1', 'C', self::FEE_ACCOUNT, false, true);

        return $con;
    }

    private function account(mysqli $con, string $concept, string $type, string $account, bool $isDebit, bool $isCredit): void
    {
        $this->insert($con, 'conceptoscontables_det', [
            'codigo' => $concept, 'tipo' => $type, 'tipocuenta' => 'N', 'cuenta' => $account, 'cc' => '01',
            'debito' => $isDebit ? 'S' : 'N', 'credito' => $isCredit ? 'S' : 'N', 'estado' => 'S', 'modulo' => '4', 'fechainicial' => '2020-01-01',
        ]);
    }
}
