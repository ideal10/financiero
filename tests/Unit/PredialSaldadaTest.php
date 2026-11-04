<?php

declare(strict_types=1);

namespace Tests\Unit;

use InvalidArgumentException;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

require_once __DIR__.'/../../Modelos/Tesoreria/Predial/ContabilidadPredialSaldada.php';

/**
 * Write-off voucher lines (prescripción 18, exoneración 32, exento 33).
 *
 * The line-building cases need a MariaDB/MySQL server where the configured user
 * may create databases (PREDIAL_TEST_DB_HOST, _PORT, _USER, _PASSWORD); they are
 * skipped otherwise. Each case works in its own uniquely named database, seeded
 * with the write-off concepts as the Cubarral chart configures them, and drops
 * it afterwards.
 */
final class PredialSaldadaTest extends TestCase
{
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

    private ?mysqli $con = null;

    private ?string $database = null;

    protected function tearDown(): void
    {
        if ($this->con !== null && $this->database !== null) {
            $this->con->query("DROP DATABASE `{$this->database}`");
        }

        if ($this->con !== null) {
            $this->con->close();
        }

        $this->con = null;
        $this->database = null;
    }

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
        $this->assertSame($expected, predial_saldada_conceptos($tipoComp));
    }

    public function test_an_unknown_voucher_type_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('comprobante type 5');

        predial_saldada_conceptos(5);
    }

    /**
     * @param  array{predial: string, bomberil: string, ambiental: string}  $conceptos
     */
    #[DataProvider('conceptSets')]
    public function test_lines_are_booked_on_the_voucher_types_concept_accounts(int $tipoComp, array $conceptos): void
    {
        $con = $this->seededConnection();

        $lineas = predial_saldada_lineas($con, $tipoComp, [$this->vigencia(2019, 1000.0, 100.0, 50.0)], 'Etiqueta', '010001000009001', '2026-11-04');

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
        predial_verificar_balance($lineas);
    }

    public function test_exoneration_does_not_fall_back_to_the_prescription_concepts(): void
    {
        $con = $this->seededConnection();
        $con->query("DELETE FROM conceptoscontables_det WHERE codigo = '06'");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('concepto 06');

        predial_saldada_lineas($con, 32, [$this->vigencia(2019, 0.0, 0.0, 50.0)], 'Exoneracion', '010001000009001', '2026-11-04');
    }

    public function test_a_concept_without_an_amount_is_not_looked_up(): void
    {
        $con = $this->seededConnection();
        $con->query("DELETE FROM conceptoscontables_det WHERE codigo IN ('08', '09')");

        $lineas = predial_saldada_lineas($con, 33, [$this->vigencia(2019, 1000.0, 0.0, 0.0)], 'Exento', '010001000009001', '2026-11-04');

        $this->assertEqualsCanonicalizing(['419510002', '130507001'], array_column($lineas, 'cuenta'));
    }

    public function test_the_accounts_in_force_on_the_voucher_date_are_used(): void
    {
        $con = $this->seededConnection();
        $con->query(
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial) VALUES
                ('07', 'PR', 'N', '419510099', '01', 'S', 'N', 'S', '4', '2027-01-01'),
                ('07', 'PR', 'N', '130507099', '01', 'N', 'S', 'S', '4', '2027-01-01')"
        );

        $vigencias = [$this->vigencia(2019, 1000.0, 0.0, 0.0)];

        $this->assertEqualsCanonicalizing(['419510002', '130507001'], array_column(predial_saldada_lineas($con, 33, $vigencias, 'Exento', '010001000009001', '2026-12-31'), 'cuenta'));
        $this->assertEqualsCanonicalizing(['419510099', '130507099'], array_column(predial_saldada_lineas($con, 33, $vigencias, 'Exento', '010001000009001', '2027-01-01'), 'cuenta'));
    }

    public function test_a_concept_configured_only_after_the_voucher_date_is_refused(): void
    {
        $con = $this->seededConnection();
        $con->query("UPDATE conceptoscontables_det SET fechainicial = '2025-01-01' WHERE codigo = '03'");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('concepto 03');

        predial_saldada_lineas($con, 18, [$this->vigencia(2019, 0.0, 0.0, 50.0)], 'Prescripcion', '010001000009001', '2024-06-01');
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
        $host = getenv('PREDIAL_TEST_DB_HOST');

        if ($host === false || $host === '') {
            $this->markTestSkipped('PREDIAL_TEST_DB_HOST is not set.');
        }

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $this->con = new mysqli($host, (string) getenv('PREDIAL_TEST_DB_USER'), (string) getenv('PREDIAL_TEST_DB_PASSWORD'), '', (int) (getenv('PREDIAL_TEST_DB_PORT') ?: 3306));
        $this->con->set_charset('utf8');

        $database = 'predial_saldada_test_'.bin2hex(random_bytes(6));
        $this->con->query("CREATE DATABASE `{$database}`");
        $this->database = $database;
        $this->con->select_db($database);

        $this->con->query(
            "CREATE TABLE conceptoscontables_det (
                id_det INT AUTO_INCREMENT PRIMARY KEY,
                codigo VARCHAR(5) NOT NULL, tipo VARCHAR(2) NOT NULL, tipocuenta VARCHAR(3) NOT NULL,
                cuenta VARCHAR(10) NOT NULL, cc VARCHAR(2) NOT NULL, debito VARCHAR(1) NOT NULL,
                credito VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL, modulo VARCHAR(2) NOT NULL,
                fechainicial DATE NOT NULL
            )"
        );

        $stmt = $this->con->prepare(
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial)
             VALUES (?, 'PR', 'N', ?, '01', ?, ?, 'S', '4', '2022-01-01')"
        );

        foreach (self::CHART as $codigo => $cuentas) {
            foreach ($cuentas as [$cuenta, $debito]) {
                $codigo = (string) $codigo;
                $credito = $debito === 'S' ? 'N' : 'S';
                $stmt->bind_param('ssss', $codigo, $cuenta, $debito, $credito);
                $stmt->execute();
            }
        }

        return $this->con;
    }
}
