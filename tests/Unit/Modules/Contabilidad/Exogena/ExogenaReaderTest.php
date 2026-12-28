<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Exogena;

use Modules\Contabilidad\Exogena\Reporte\CuentaReporte;
use Modules\Contabilidad\Exogena\Reporte\ExogenaReader;
use Modules\Contabilidad\Exogena\Reporte\MovimientoReporte;
use Modules\Contabilidad\Exogena\TipoValor;
use mysqli;
use PHPUnit\Framework\TestCase;

final class ExogenaReaderTest extends TestCase
{
    use ExogenaTables;

    public function test_reads_the_columns_and_the_accounts_by_column(): void
    {
        $con = $this->exogenaDatabase();
        $con->query("INSERT INTO contexogenaparametros_cab (formato, columna, valor, tipo, visible) VALUES ('1001', 1, 0, 1, 1), ('1001', 14, 100, 2, 1), ('1001', 15, 0, 2, 0)");
        $con->query("INSERT INTO contexogenaparametros_det (formato, concepto, columna_id, cuenta, tipo) VALUES ('1001', '5002', 15, '2436', 2), ('1001', '5002', 14, '5111', 4), ('1001', '5002', 0, '5112', 4)");

        $columns = $this->reader()->columns('1001');

        $this->assertSame([[1, 'Fija 1', false, 0, true], [14, 'Pagos', true, 100, true], [15, 'Retención', true, 0, false]], array_map(static fn (object $column): array => array_values((array) $column), $columns));
        $this->assertEquals([new CuentaReporte('5002', '5111', 14, TipoValor::DebitoCredito, true), new CuentaReporte('5002', '2436', 15, TipoValor::Credito, false)], $this->reader()->accounts('1001'));
    }

    public function test_quirk_reads_the_accounts_other_formats_gave_the_same_column(): void
    {
        $con = $this->exogenaDatabase();
        $con->query("INSERT INTO contexogenaparametros_cab (formato, columna, valor, tipo, visible) VALUES ('1001', 14, 100, 2, 1), ('1003', 14, 0, 2, 0)");
        $con->query("INSERT INTO contexogenaparametros_det (formato, concepto, columna_id, cuenta, tipo) VALUES ('1003', '01', 14, '2436', 2)");

        $this->assertEquals([new CuentaReporte('01', '2436', 14, TipoValor::Credito, true)], $this->reader()->accounts('1001'));
    }

    public function test_adds_up_the_movements_of_the_year_by_account_third_party_and_number(): void
    {
        $con = $this->voucherDatabase();
        $this->voucher($con, 1, 6, '2026-01-01', [['511101001', '900', 100, 0], ['511101001', '900', 20, 0], ['243601001', '900', 0, 5]]);
        // The same number in another type is added to it, as the legacy report did.
        $this->voucher($con, 1, 9, '2026-12-31', [['511101001', '900', 3, 0]]);
        $this->voucher($con, 2, 6, '2025-12-31', [['511101001', '900', 1000, 0]]);
        $this->voucher($con, 3, 6, '2026-05-05', [['511101001', '900', 1000, 0]], '0');
        $this->voucher($con, 4, 100, '2026-05-05', [['511101001', '900', 1000, 0]]);

        $this->assertEquals([new MovimientoReporte('511101001', '900', 123.0, 0.0, '1')], $this->reader()->movements('5111', 2026));
    }

    public function test_the_opening_balance_adds_the_opening_voucher_and_the_years_before(): void
    {
        $con = $this->voucherDatabase();
        $this->voucher($con, 1, 102, '2018-01-01', [['130505001', '900', 1000, 0], ['130505001', '900', 7, 0, '03']]);
        $this->voucher($con, 1, 6, '2017-12-31', [['130505001', '900', 5000, 0]]);
        $this->voucher($con, 2, 6, '2025-12-31', [['130505001', '900', 0, 300], ['130505001', '800', 9, 0], ['130505001', '900', 11, 0, '03']]);
        $this->voucher($con, 3, 6, '2026-01-01', [['130505001', '900', 50, 0]]);

        // Cost center 03 belongs to another entity.
        $this->assertSame(700.0, $this->reader()->openingBalance('130505001', '900', 2026));
    }

    public function test_the_last_of_a_repeated_document_wins(): void
    {
        $con = $this->voucherDatabase();
        $con->query("INSERT INTO terceros (tipodoc, cedulanit, codver, razonsocial) VALUES (31, '900', '1', 'PRIMERA'), (31, '900', '2', 'SEGUNDA')");

        $this->assertSame('SEGUNDA', $this->reader()->thirdParties()['900']->companyName);
    }

    private function voucherDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query("CREATE TABLE centrocosto (id_cc VARCHAR(2) NOT NULL PRIMARY KEY, entidad VARCHAR(1) NOT NULL)");
        $con->query("INSERT INTO centrocosto VALUES ('01', 'S'), ('03', 'N')");
        $con->query("CREATE TABLE terceros (id_tercero INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', direccion VARCHAR(100) NOT NULL DEFAULT '', tipodoc INT NOT NULL, cedulanit VARCHAR(50) NOT NULL, codver VARCHAR(1) NOT NULL, depto VARCHAR(10) NOT NULL DEFAULT '', mnpio VARCHAR(10) NOT NULL DEFAULT '')");

        return $con;
    }

    /**
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4?: string}>  $lines  account, third party, debit, credit, cost center
     */
    private function voucher(mysqli $con, int $number, int $type, string $date, array $lines, string $state = '1'): void
    {
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, estado) VALUES ({$number}, {$type}, '{$date}', '{$state}')");
        foreach ($lines as $line) {
            $con->query("INSERT INTO comprobante_det (cuenta, tercero, valdebito, valcredito, centrocosto, tipo_comp, numerotipo) VALUES ('{$line[0]}', '{$line[1]}', {$line[2]}, {$line[3]}, '".($line[4] ?? '01')."', {$type}, {$number})");
        }
    }

    private function reader(): ExogenaReader
    {
        return new ExogenaReader($this->throwawayConnection());
    }
}
