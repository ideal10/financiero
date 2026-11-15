<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Treasury\PropertyTax\Accounting\CashReceiptAccounting;
use App\Treasury\PropertyTax\Accounting\SettlementVoucherAccounting;
use InvalidArgumentException;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

require_once __DIR__.'/ThrowawayDatabase.php';
require_once __DIR__.'/../../vendor/autoload.php';

/**
 * Write-off voucher lines (prescripción 18, exoneración 32, exento 33).
 *
 * The cases that read or write the chart need a database server (see
 * ThrowawayDatabase) and are skipped without one. They work on the write-off
 * concepts as the Cubarral chart configures them.
 */
final class PredialSaldadaTest extends TestCase
{
    use ThrowawayDatabase;

    /**
     * Rows of `conceptoscontables_det` (modulo 4, tipo PR): codigo => [[cuenta, debito], ...].
     */
    private const CHART = [
        '01' => [['419510002', 'S'], ['130507002', 'N']],
        '02' => [['419548001', 'S'], ['130562002', 'N']],
        '03' => [['991590001', 'S'], ['939015001', 'N']],
        '04' => [['419510002', 'S'], ['130507001', 'N']],
        '05' => [['419548002', 'S'], ['130562001', 'N']],
        '06' => [['939015001', 'S'], ['991590001', 'N']],
        '07' => [['419510002', 'S'], ['130507001', 'N']],
        '08' => [['419548002', 'S'], ['130562001', 'N']],
        '09' => [['939015001', 'S'], ['991590001', 'N']],
    ];

    /**
     * @return array<string, array{int, array{predial: string, bomberil: string, ambiental: string}}>
     */
    public static function conceptSets(): array
    {
        return [
            'prescripción' => [18, ['predial' => '01', 'bomberil' => '02', 'ambiental' => '03']],
            'exoneración' => [32, ['predial' => '04', 'bomberil' => '05', 'ambiental' => '06']],
            'exento' => [33, ['predial' => '07', 'bomberil' => '08', 'ambiental' => '09']],
        ];
    }

    /**
     * @param  array{predial: string, bomberil: string, ambiental: string}  $expected
     */
    #[DataProvider('conceptSets')]
    public function test_each_voucher_type_has_its_own_write_off_concepts(int $tipoComp, array $expected): void
    {
        $this->assertSame($expected, SettlementVoucherAccounting::concepts($tipoComp));
    }

    public function test_an_unknown_voucher_type_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('comprobante type 5');

        SettlementVoucherAccounting::concepts(5);
    }

    /**
     * @param  array{predial: string, bomberil: string, ambiental: string}  $conceptos
     */
    #[DataProvider('conceptSets')]
    public function test_lines_are_booked_on_the_voucher_types_concept_accounts(int $tipoComp, array $conceptos): void
    {
        $con = $this->seededConnection();

        $lineas = SettlementVoucherAccounting::lines($con, $tipoComp, [$this->vigencia(2019, 1000.0, 100.0, 50.0)], 'Etiqueta', '010001000009001');

        $expected = [];
        foreach (['predial' => 1000.0, 'bomberil' => 100.0, 'ambiental' => 50.0] as $campo => $valor) {
            foreach (self::CHART[$conceptos[$campo]] as [$cuenta, $debito]) {
                $expected[] = [
                    'cuenta' => $cuenta,
                    'debito' => $debito === 'S' ? $valor : 0.0,
                    'credito' => $debito === 'S' ? 0.0 : $valor,
                    'detalle' => 'ETIQUETA '.strtoupper($campo).' COD CAT 010001000009001 - 2019',
                ];
            }
        }

        $actual = array_map(fn (array $linea): array => [
            'cuenta' => $linea['cuenta'],
            'debito' => $linea['debito'],
            'credito' => $linea['credito'],
            'detalle' => $linea['detalle'],
        ], $lineas);

        $this->assertEqualsCanonicalizing($expected, $actual);
        CashReceiptAccounting::assertBalanced($lineas);
    }

    public function test_exoneration_does_not_fall_back_to_the_prescription_concepts(): void
    {
        $con = $this->seededConnection();
        $con->query("DELETE FROM conceptoscontables_det WHERE codigo = '06'");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('concepto 06');

        SettlementVoucherAccounting::lines($con, 32, [$this->vigencia(2019, 0.0, 0.0, 50.0)], 'Exoneracion', '010001000009001');
    }

    public function test_a_concept_without_an_amount_is_not_looked_up(): void
    {
        $con = $this->seededConnection();
        $con->query("DELETE FROM conceptoscontables_det WHERE codigo IN ('08', '09')");

        $lineas = SettlementVoucherAccounting::lines($con, 33, [$this->vigencia(2019, 1000.0, 0.0, 0.0)], 'Exento', '010001000009001');

        $this->assertEqualsCanonicalizing(['419510002', '130507001'], array_column($lineas, 'cuenta'));
    }

    public function test_the_latest_parametrization_of_a_concept_is_used_whatever_its_date(): void
    {
        $con = $this->seededConnection();
        $this->seedConceptAccount($con, '07', '419510000', 'S', '2020-01-01');
        // AMS v0.1 took the newest rows even when they start after the voucher's date.
        $this->seedConceptAccount($con, '07', '419510099', 'S', '2099-01-01');
        $this->seedConceptAccount($con, '07', '130507099', 'N', '2099-01-01');

        $lineas = SettlementVoucherAccounting::lines($con, 33, [$this->vigencia(2019, 1000.0, 0.0, 0.0)], 'Exento', '010001000009001');

        $this->assertEqualsCanonicalizing(['419510099', '130507099'], array_column($lineas, 'cuenta'));
    }

    public function test_inactive_account_rows_are_ignored(): void
    {
        $con = $this->seededConnection();
        $this->seedConceptAccount($con, '07', '419510099', 'S', '2099-01-01', 'N');

        $lineas = SettlementVoucherAccounting::lines($con, 33, [$this->vigencia(2019, 1000.0, 0.0, 0.0)], 'Exento', '010001000009001');

        $this->assertEqualsCanonicalizing(['419510002', '130507001'], array_column($lineas, 'cuenta'));
    }

    public function test_a_voucher_is_written_with_every_required_column_and_the_next_number_of_its_type(): void
    {
        $con = $this->seededConnection();
        $this->createVoucherTables($con);
        SettlementVoucherAccounting::ensureRegistry($con);
        $con->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES'");
        // The legacy screen already numbered vouchers of this type.
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (692, 18, '2026-09-09', 'PRESCRIPCION', 0, 0, 0, 0, '1')");

        $lineas = SettlementVoucherAccounting::lines($con, 18, [$this->vigencia(2019, 1000.0, 0.0, 0.0)], 'Prescripcion', '010001000009001');
        $numerotipo = SettlementVoucherAccounting::record($con, 18, 7, $lineas, 'PRESCRIPCION No. 7', '2026-11-04', '17300000', '010001000009001');

        $this->assertSame(693, $numerotipo);
        $this->assertSame(
            [['419510002', '1000', '0', '1', '2026', '18', '693', '010001000009001'], ['130507002', '0', '1000', '1', '2026', '18', '693', '010001000009001']],
            $con->query("SELECT cuenta, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, cedula_catastral FROM comprobante_det WHERE id_comp = '18 693' ORDER BY id_det")->fetch_all(MYSQLI_NUM)
        );
        $this->assertSame(
            ['1000', '1000', '0', '1'],
            $con->query('SELECT total_debito, total_credito, diferencia, estado FROM comprobante_cab WHERE tipo_comp = 18 AND numerotipo = 693')->fetch_row()
        );
        $this->assertSame(['numerotipo' => 693, 'reversed_at' => null], SettlementVoucherAccounting::registryEntry($con, 18, 7));
    }

    /**
     * @return array<string, int|float>
     */
    private function vigencia(int $year, float $predial, float $bomberil, float $ambiental): array
    {
        return ['vigencia' => $year, 'predial' => $predial, 'bomberil' => $bomberil, 'ambiental' => $ambiental];
    }

    private function seededConnection(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createConceptAccountsTable($con);

        foreach (self::CHART as $codigo => $cuentas) {
            foreach ($cuentas as [$cuenta, $debito]) {
                $this->seedConceptAccount($con, (string) $codigo, $cuenta, $debito);
            }
        }

        return $con;
    }
}
