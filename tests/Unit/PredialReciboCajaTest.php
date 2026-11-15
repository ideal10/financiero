<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Treasury\PropertyTax\Accounting\CashReceiptAccounting;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

require_once __DIR__.'/../../vendor/autoload.php';

/**
 * Concept rules of a predial cash receipt (comprobante type 5), checked against
 * AMS v0.1's PredialTransactionContabilidad and the cash desk.
 *
 * The chart is Cubarral's, and the main scenario is fiscal year 2018 of a real
 * cash-desk receipt there (recibo 48259, a rural property paying prior years),
 * so the expected lines are the ones production booked.
 */
final class PredialReciboCajaTest extends TestCase
{
    private const BANCO = '111006097';

    /** Rows of `conceptoscontables_det` (modulo 4, tipo PR): concepto => [[cuenta, debito, credito], ...]. */
    private const CUENTAS = [
        '20' => [['130507001', 'S', 'N'], ['410507001', 'N', 'S']],
        '21' => [['130507002', 'S', 'N'], ['410507002', 'N', 'S']],
        '22' => [['130507003', 'S', 'N'], ['410507003', 'N', 'S']],
        '23' => [['130507004', 'S', 'N'], ['410507004', 'N', 'S']],
        '24' => [['240719001', 'N', 'S'], ['240719001', 'S', 'N']],
        '25' => [['240719003', 'S', 'N'], ['240719003', 'N', 'S']],
        '26' => [['130562001', 'S', 'N'], ['410562001', 'N', 'S']],
        '27' => [['410562002', 'N', 'S'], ['130562002', 'S', 'N']],
        '28' => [['130507001', 'S', 'N'], ['410507002', 'N', 'S']],
        '29' => [['240719002', 'N', 'S'], ['240719002', 'S', 'N']],
        '30' => [['138435002', 'S', 'N'], ['411003002', 'N', 'S']],
        '31' => [['419510001', 'N', 'S']],
        '34' => [['130545001', 'S', 'N'], ['410545001', 'N', 'S']],
        '35' => [['131190001', 'S', 'N'], ['411090001', 'N', 'S']],
    ];

    /** Budget account and source of each concept in `tesoingresos_predial_det`. */
    private const PRESUPUESTO = [
        '20' => ['1.1.01.01.200.01', '1.2.1.0.00'], '22' => ['1.1.01.01.200.01', '1.2.1.0.00'],
        '21' => ['1.1.01.01.200.02', '1.2.1.0.00'], '23' => ['1.1.01.01.200.02', '1.2.1.0.00'],
        '24' => ['1.1.01.01.014.01', '1.2.3.1.01'], '25' => ['1.1.01.01.014.02', '1.2.3.1.01'],
        '26' => ['1.1.01.02.212', '1.2.3.1.14'], '27' => ['1.1.01.02.212', '1.2.3.1.14'],
        '28' => ['1.1.02.03.002', '1.2.1.0.00'], '29' => ['1.1.02.03.002', '1.2.1.0.00'], '30' => ['1.1.02.03.002', '1.2.1.0.00'],
        '31' => ['', ''], '32' => ['', ''], '33' => ['', ''],
        '34' => ['1.1.01.02.211', '1.2.3.1.05'], '35' => ['1.1.02.02.015', '1.2.1.0.00'],
    ];

    /** Concepts of each income code: predial, ambiental and bomberil vary, the rest are shared. */
    private const CONCEPTOS_POR_CODIGO = [
        '01' => ['20', '24', '26'], '02' => ['22', '24', '26'],
        '03' => ['21', '25', '27'], '04' => ['23', '25', '27'],
    ];

    private const URBANO = '010001000009001';

    private const RURAL = '000100010001000';

    /**
     * @return array<string, array{string, int, string}>
     */
    public static function incomeCodes(): array
    {
        return [
            'urban, current year' => [self::URBANO, 2026, '01'],
            'urban, prior year' => [self::URBANO, 2018, '02'],
            'rural, current year' => [self::RURAL, 2026, '03'],
            'rural, prior year' => [self::RURAL, 2018, '04'],
        ];
    }

    #[DataProvider('incomeCodes')]
    public function test_the_income_code_follows_the_property_zone_and_the_fiscal_year(string $cedula, int $vigencia, string $codigo): void
    {
        $this->assertSame($codigo, CashReceiptAccounting::incomeCode($cedula, $vigencia === 2026));
        $this->assertSame([['codigo' => $codigo, 'valor' => 4670.0]], $this->construir($cedula, [$this->vigencia2018(['vigencia' => $vigencia])])['recibo_det']);
    }

    public function test_a_prior_year_of_a_rural_property_books_the_lines_the_cash_desk_books(): void
    {
        $asientos = $this->construir(self::RURAL, [$this->vigencia2018()]);

        $this->assertEqualsCanonicalizing([
            // Predial otras vigencias (23): receivable against the bank.
            ['130507004', 0.0, 1188.0], [self::BANCO, 1188.0, 0.0],
            // Sobretasa ambiental (25): the liability account against the bank.
            ['240719003', 0.0, 179.0], [self::BANCO, 179.0, 0.0],
            // Sobretasa bomberil (27): recognition, then the receivable against the bank.
            ['410562002', 0.0, 36.0], ['130562002', 36.0, 0.0], ['130562002', 0.0, 36.0], [self::BANCO, 36.0, 0.0],
            // Intereses predial (28).
            ['410507002', 0.0, 2768.0], ['130507001', 2768.0, 0.0], ['130507001', 0.0, 2768.0], [self::BANCO, 2768.0, 0.0],
            // Intereses sobretasa ambiental (29).
            ['240719002', 0.0, 416.0], [self::BANCO, 416.0, 0.0],
            // Intereses sobretasa bomberil (30).
            ['411003002', 0.0, 83.0], ['138435002', 83.0, 0.0], ['138435002', 0.0, 83.0], [self::BANCO, 83.0, 0.0],
        ], $this->movimientos($asientos['lineas']));

        CashReceiptAccounting::assertBalanced($asientos['lineas']);
    }

    #[DataProvider('incomeCodes')]
    public function test_the_bank_is_debited_exactly_what_was_collected(string $cedula, int $vigencia, string $codigo): void
    {
        $d = $this->vigencia2018(['vigencia' => $vigencia, 'predial_descuento' => 100.0, 'alumbrado' => 250.0, 'cargo_administrativo' => 2619.0]);
        $d['total_liquidacion'] += 250.0 + 2619.0;

        $asientos = $this->construir($cedula, [$d]);

        CashReceiptAccounting::assertBalanced($asientos['lineas']);
        $this->assertSame($d['total_liquidacion'], $this->debitoEn(self::BANCO, $asientos['lineas']));
    }

    public function test_bomberil_and_interest_leave_no_balance_on_their_receivable(): void
    {
        $asientos = $this->construir(self::RURAL, [$this->vigencia2018()]);

        foreach (['130562002', '130507001', '138435002'] as $porCobrar) {
            $this->assertSame(0.0, $this->saldoDe($porCobrar, $asientos['lineas']), "Receivable {$porCobrar} should net to zero.");
        }
    }

    public function test_street_lighting_is_recognized_and_collected_on_the_bank(): void
    {
        $d = $this->vigencia2018(['alumbrado' => 250.0]);
        $soloAlumbrado = array_values(array_filter(
            $this->construir(self::RURAL, [$d])['lineas'],
            fn (array $linea): bool => strpos($linea['detalle'], 'Alumbrado') !== false
        ));

        $this->assertEqualsCanonicalizing([
            ['410545001', 0.0, 250.0], ['130545001', 250.0, 0.0], ['130545001', 0.0, 250.0], [self::BANCO, 250.0, 0.0],
        ], $this->movimientos($soloAlumbrado));
    }

    public function test_the_prompt_payment_discount_is_credited_with_the_predial_and_debited_on_its_own_account(): void
    {
        $d = ['vigencia' => 2026, 'predial' => 900.0, 'predial_descuento' => 100.0, 'total_liquidacion' => 900.0] + $this->vigenciaVacia();

        $asientos = $this->construir(self::URBANO, [$d]);

        $this->assertEqualsCanonicalizing([
            ['130507001', 0.0, 1000.0], [self::BANCO, 900.0, 0.0], ['419510001', 100.0, 0.0],
        ], $this->movimientos($asientos['lineas']));
        $this->assertSame([['1.1.01.01.200.01', 900.0, '01']], $this->presupuesto($asientos));
    }

    public function test_budget_lines_carry_each_concepts_amount_under_its_income_code(): void
    {
        $asientos = $this->construir(self::RURAL, [$this->vigencia2018(['alumbrado' => 250.0])]);

        $this->assertEqualsCanonicalizing([
            ['1.1.01.01.200.02', 1009.0, '04'],   // predial 1188 less ambiental 179
            ['1.1.01.01.014.02', 179.0, '04'],
            ['1.1.01.02.212', 36.0, '04'],
            ['1.1.02.03.002', 2768.0, '04'],
            ['1.1.02.03.002', 416.0, '04'],
            ['1.1.02.03.002', 83.0, '04'],
            ['1.1.01.02.211', 250.0, '04'],
        ], $this->presupuesto($asientos));
    }

    public function test_the_predial_budget_keeps_the_environmental_charge_in_years_ams_did_not_charge_it(): void
    {
        $d = ['vigencia' => 2018, 'predial' => 1188.0, 'total_liquidacion' => 1188.0] + $this->vigenciaVacia();

        $this->assertSame([['1.1.01.01.200.02', 1188.0, '04']], $this->presupuesto($this->construir(self::RURAL, [$d])));
    }


    public function test_the_receipt_fee_is_booked_on_concept_35_like_the_cash_desk(): void
    {
        $d = $this->vigencia2018(['vigencia' => 2026, 'cargo_administrativo' => 2619.0]);
        $asientos = $this->construir(self::RURAL, [$d]);

        $soloCargo = array_values(array_filter($asientos['lineas'], fn (array $linea): bool => strpos($linea['detalle'], 'impresion') !== false));

        $this->assertEqualsCanonicalizing([
            ['411090001', 0.0, 2619.0], ['131190001', 2619.0, 0.0], ['131190001', 0.0, 2619.0], [self::BANCO, 2619.0, 0.0],
        ], $this->movimientos($soloCargo));
        $this->assertContains(['1.1.02.02.015', 2619.0, '03'], $this->presupuesto($asientos));
    }

    public function test_a_tenant_without_concept_35_leaves_the_receipt_fee_unbooked(): void
    {
        $d = $this->vigencia2018(['vigencia' => 2026, 'cargo_administrativo' => 2619.0]);
        $cuentas = self::CUENTAS;
        unset($cuentas['35']);

        $conCargo = $this->construir(self::RURAL, [$d], $cuentas);
        $sinCargo = $this->construir(self::RURAL, [$this->vigencia2018(['vigencia' => 2026])]);

        $this->assertSame($sinCargo['lineas'], $conCargo['lineas']);
        $this->assertSame($sinCargo['presupuesto'], $conCargo['presupuesto']);
    }

    public function test_an_amount_without_a_configured_concept_is_refused(): void
    {
        $cuentas = self::CUENTAS;
        unset($cuentas['27']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('bomberil');

        $this->construir(self::RURAL, [$this->vigencia2018()], $cuentas);
    }

    public function test_the_receipt_fee_rides_on_the_latest_fiscal_year(): void
    {
        $vigencias = CashReceiptAccounting::assignAdministrativeCharge([
            ['vigencia' => 2026, 'total_liquidacion' => 100.0, 'cargo_administrativo' => 0.0],
            ['vigencia' => 2018, 'total_liquidacion' => 50.0, 'cargo_administrativo' => 0.0],
        ], 2619.0);

        $this->assertSame([2719.0, 50.0], array_column($vigencias, 'total_liquidacion'));
        $this->assertSame([2619.0, 0.0], array_column($vigencias, 'cargo_administrativo'));
    }

    public function test_assessment_details_collapse_into_the_amounts_the_rules_use(): void
    {
        $detalle = fn (string $type, array $valores = []): array => $valores + [
            'type' => $type, 'net_value' => '0', 'incentive_discount' => '0', 'interest' => '0', 'interest_discount' => '0', 'total' => '0',
        ];

        [$conAmbiental, $sinAmbiental] = CashReceiptAccounting::summarizeAssessments([
            ['fiscal_year' => 2018, 'details' => [
                $detalle('property', ['net_value' => '900', 'incentive_discount' => '100', 'interest' => '50', 'interest_discount' => '20', 'total' => '930']),
                $detalle('environmental', ['net_value' => '179', 'interest' => '416', 'total' => '595']),
                $detalle('fire_department', ['net_value' => '36', 'total' => '36']),
                $detalle('street_lighting', ['net_value' => '250', 'total' => '250']),
            ]],
            ['fiscal_year' => 2019, 'details' => [$detalle('property', ['net_value' => '1224', 'total' => '1224'])]],
        ]);

        $this->assertSame(
            ['vigencia' => 2018, 'predial' => 900.0, 'predial_descuento' => 100.0, 'predial_intereses' => 30.0, 'ambiental' => 179.0, 'ambiental_intereses' => 416.0, 'ambiental_cobrado' => true, 'bomberil' => 36.0, 'bomberil_intereses' => 0.0, 'alumbrado' => 250.0, 'cargo_administrativo' => 0.0, 'total_liquidacion' => 1811.0],
            $conAmbiental
        );
        $this->assertFalse($sinAmbiental['ambiental_cobrado']);
    }

    /**
     * Fiscal year 2018 of recibo 48259.
     *
     * @param  array<string, int|float|bool>  $cambios
     * @return array<string, int|float|bool>
     */
    private function vigencia2018(array $cambios = []): array
    {
        return $cambios + [
            'vigencia' => 2018,
            'predial' => 1188.0, 'predial_descuento' => 0.0, 'predial_intereses' => 2768.0,
            'ambiental' => 179.0, 'ambiental_intereses' => 416.0, 'ambiental_cobrado' => true,
            'bomberil' => 36.0, 'bomberil_intereses' => 83.0,
            'alumbrado' => 0.0, 'cargo_administrativo' => 0.0,
            'total_liquidacion' => 4670.0,
        ];
    }

    /**
     * @return array<string, int|float|bool>
     */
    private function vigenciaVacia(): array
    {
        return [
            'predial_descuento' => 0.0, 'predial_intereses' => 0.0,
            'ambiental' => 0.0, 'ambiental_intereses' => 0.0, 'ambiental_cobrado' => false,
            'bomberil' => 0.0, 'bomberil_intereses' => 0.0,
            'alumbrado' => 0.0, 'cargo_administrativo' => 0.0,
        ];
    }

    /**
     * Builds the entries over the Cubarral chart.
     *
     * @param  array<int, array<string, int|float|bool>>  $vigencias
     * @param  array<string, array<int, array{string, string, string}>>|null  $cuentas
     * @return array{lineas: array<int, array<string, mixed>>, presupuesto: array<int, array<string, mixed>>, recibo_det: array<int, array<string, mixed>>}
     */
    private function construir(string $cedula, array $vigencias, ?array $cuentas = null): array
    {
        $cuentas = $cuentas ?? self::CUENTAS;

        $ingresosDe = function (string $codigo): array {
            $conceptos = array_merge(self::CONCEPTOS_POR_CODIGO[$codigo], ['28', '29', '30', '31', '32', '33', '34', '35']);
            sort($conceptos);

            return array_map(fn (string $concepto): array => [
                'codigo' => $codigo,
                'concepto' => $concepto,
                'cuentapres' => self::PRESUPUESTO[$concepto][0],
                'fuente' => self::PRESUPUESTO[$concepto][1],
            ], $conceptos);
        };

        $cuentasDe = fn (string $concepto): array => array_map(
            fn (array $fila): array => ['cuenta' => $fila[0], 'debito' => $fila[1], 'credito' => $fila[2]],
            $cuentas[$concepto] ?? []
        );

        return CashReceiptAccounting::buildEntriesWith($ingresosDe, $cuentasDe, $cedula, $vigencias, self::BANCO, 2026);
    }

    /**
     * @param  array<int, array<string, mixed>>  $lineas
     * @return array<int, array{string, float, float}>
     */
    private function movimientos(array $lineas): array
    {
        return array_map(fn (array $linea): array => [$linea['cuenta'], $linea['debito'], $linea['credito']], $lineas);
    }

    /**
     * @param  array{presupuesto: array<int, array<string, mixed>>}  $asientos
     * @return array<int, array{string, float, string}>
     */
    private function presupuesto(array $asientos): array
    {
        return array_map(fn (array $linea): array => [$linea['cuenta'], $linea['valor'], $linea['ingreso']], $asientos['presupuesto']);
    }

    /**
     * @param  array<int, array<string, mixed>>  $lineas
     */
    private function debitoEn(string $cuenta, array $lineas): float
    {
        return (float) array_sum(array_map(fn (array $linea): float => $linea['cuenta'] === $cuenta ? $linea['debito'] : 0.0, $lineas));
    }

    /**
     * @param  array<int, array<string, mixed>>  $lineas
     */
    private function saldoDe(string $cuenta, array $lineas): float
    {
        return (float) array_sum(array_map(fn (array $linea): float => $linea['cuenta'] === $cuenta ? $linea['debito'] - $linea['credito'] : 0.0, $lineas));
    }
}
