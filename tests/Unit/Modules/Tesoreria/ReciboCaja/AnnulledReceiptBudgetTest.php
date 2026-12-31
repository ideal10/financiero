<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\PagoElectronico\ElectronicPaymentTables;

/**
 * An annulled receipt keeps its budget lines (`pptorecibocajappto`), so what
 * reads them must leave them out by the receipt's state. The queries of
 * `modules/` have their own tests; these are the views and the legacy report.
 */
final class AnnulledReceiptBudgetTest extends TestCase
{
    use ElectronicPaymentTables;

    /**
     * @return array<string, array{string}>
     */
    public static function views(): array
    {
        return ['income execution' => ['vw_ejecucion_ingresos'], 'sources' => ['vw_reporte_fuentes'], 'pac' => ['vw_reporte_pac']];
    }

    #[DataProvider('views')]
    public function test_a_view_does_not_count_the_budget_of_an_annulled_receipt(string $view): void
    {
        $this->receipts();

        $this->assertSame([['100']], $this->rows($this->con, 'SELECT SUM(valor) FROM ('.self::receiptsOf($view).') AS receipts'));
    }

    public function test_the_income_report_does_not_count_it_either(): void
    {
        $this->receipts();
        foreach ([
            'CREATE TABLE tesorecaudos (id_recaudo INT, tercero VARCHAR(20), concepto VARCHAR(100))',
            'CREATE TABLE terceros (cedulanit VARCHAR(20), razonsocial VARCHAR(50), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50))',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(50))',
            "INSERT INTO cuentasnicsp VALUES ('111005', 'Banco')",
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20), ncuentaban VARCHAR(20))',
            "INSERT INTO tesobancosctas VALUES ('111005', '123')",
        ] as $sql) {
            $this->con->query($sql);
        }
        // The page asks for a login on the web only, and does nothing without a form.
        $script = "\$_SERVER += ['REQUEST_URI' => '/', 'HTTP_HOST' => 'localhost']; ob_start(); require 'ccp-informeIngresos.php'; ob_end_clean(); echo json_encode(array_column((new Plantilla())->selectPttoReciboCaja('2026-01-01', '2026-12-31'), 'valor'));";
        $process = proc_open(
            [PHP_BINARY, '-d', 'display_errors=0', '-r', $script],
            [['file', '/dev/null', 'r'], ['pipe', 'w'], ['file', '/dev/null', 'w']],
            $pipes,
            dirname(__DIR__, 5).'/presupuesto_ccpet/plantilla_appui/relacion_ingresos',
            [
                ...getenv(),
                'TENANCY_ENABLED' => 'false',
                'DB_HOST' => (string) getenv('PROPERTY_TAX_TEST_DB_HOST'),
                'DB_PORT' => getenv('PROPERTY_TAX_TEST_DB_PORT') ?: '3306',
                'DB_DATABASE' => (string) $this->database,
                'DB_USERNAME' => (string) getenv('PROPERTY_TAX_TEST_DB_USER'),
                'DB_PASSWORD' => (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'),
            ],
        );
        $this->assertNotFalse($process);
        $answer = (string) stream_get_contents($pipes[1]);
        proc_close($process);

        $this->assertSame('["100"]', $answer);
    }

    /** Receipt 1 of 100, and receipt 2 of 40, voided as the bridge does. */
    private function receipts(): void
    {
        $con = $this->electronicPaymentDatabase();
        foreach ([1 => 100, 2 => 40] as $number => $value) {
            $con->query("INSERT INTO tesoreciboscaja (id_recibos, fecha, vigencia, id_recaudo, cuentabanco, valor, estado, tipo) VALUES ({$number}, '2026-02-01', 2026, 31, '111005', {$value}, 'S', '1')");
            $con->query("INSERT INTO pptorecibocajappto (cuenta, idrecibo, valor, vigencia, tipo, fuente, seccion_presupuestal, medio_pago, vigencia_gasto) VALUES ('1.1.01', {$number}, {$value}, '2026', 'N', '1.2.1', '16', 'CSF', '1')");
        }
        ContabilizacionReciboCaja::voidReceipt($con, 2, WriteGuard::forAnyUser(new PeriodoCerrado($con)));
        $this->assertSame([['140']], $this->rows($con, 'SELECT SUM(valor) FROM pptorecibocajappto'), 'The lines stay.');
    }

    /** The part of a view that reads the receipts, as its latest migration writes it. */
    private static function receiptsOf(string $view): string
    {
        $migrations = array_filter(
            glob(dirname(__DIR__, 5).'/Database/Migraciones/*.php') ?: [],
            fn (string $file): bool => str_contains((string) file_get_contents($file), "'{$view}'"),
        );
        $source = (string) file_get_contents((string) end($migrations));
        $source = substr($source, (int) strpos($source, 'function up'), (int) strrpos($source, 'function down') - (int) strpos($source, 'function up'));
        $selects = array_values(array_filter(
            explode('UNION ALL', substr($source, (int) strpos($source, 'SELECT'))),
            fn (string $select): bool => str_contains($select, 'pptorecibocajappto'),
        ));
        self::assertCount(1, $selects);

        return $selects[0];
    }
}
