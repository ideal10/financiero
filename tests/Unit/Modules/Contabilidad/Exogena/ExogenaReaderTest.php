<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Exogena;

use Modules\Contabilidad\Exogena\Reporte\CuentaReporte;
use Modules\Contabilidad\Exogena\Reporte\ExogenaCalculator;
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

    public function test_leaves_out_the_accounts_other_formats_gave_to_the_same_column(): void
    {
        $con = $this->exogenaDatabase();
        $this->sharedAccount($con);

        $this->assertEquals([new CuentaReporte('1303', '415530', 14, TipoValor::Credito, true)], $this->reader()->accounts('1003'));
        $this->assertEquals([new CuentaReporte('4001', '415530', 16, TipoValor::Credito, true)], $this->reader()->accounts('1007'));
    }

    /**
     * The case of format 1003 in 2025: format 1007 has the same account in a
     * column hidden here. The voucher with VAT opened the row and each one
     * without it was added twice (11800 here).
     */
    public function test_a_voucher_is_added_once_although_another_format_has_its_account(): void
    {
        $con = $this->voucherTables($this->exogenaDatabase());
        $this->sharedAccount($con);
        $con->query("INSERT INTO terceros (tipodoc, cedulanit, codver, razonsocial) VALUES (31, '900', '1', 'EMPRESA')");
        $this->voucher($con, 256, 6, '2025-02-01', [['415530001', '900', 0, 1000], ['240805001', '900', 0, 190]]);
        $this->voucher($con, 264, 6, '2025-03-01', [['415530003', '900', 0, 1800]]);
        $this->voucher($con, 326, 6, '2025-04-01', [['415530002', '900', 0, 3600]]);

        $this->assertSame([6400.0], (new ExogenaCalculator($this->reader()))->calculate('1003', 2025)->totals());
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

    /**
     * Account 415530 in formats 1003 (column 14) and 1007 (column 16), and the
     * VAT in 1005 (column 15). Each has a row for every column: its own, main
     * and visible, and the others', hidden.
     */
    private function sharedAccount(mysqli $con): void
    {
        foreach (['1003' => 14, '1005' => 15, '1007' => 16] as $format => $own) {
            for ($column = 1; $column <= 16; $column++) {
                $isOwn = (int) ($column === $own);
                $con->query("INSERT INTO contexogenaparametros_cab (formato, columna, valor, tipo, visible) VALUES ('{$format}', {$column}, {$isOwn}, ".($column > 13 ? 2 : 1).", {$isOwn})");
            }
        }
        $con->query("INSERT INTO contexogenaparametros_det (formato, concepto, columna_id, cuenta, tipo) VALUES ('1003', '1303', 14, '415530', 2), ('1005', '01', 15, '240805', 2), ('1007', '4001', 16, '415530', 2)");
    }

    private function voucherDatabase(): mysqli
    {
        return $this->voucherTables($this->throwawayDatabase());
    }

    private function voucherTables(mysqli $con): mysqli
    {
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
