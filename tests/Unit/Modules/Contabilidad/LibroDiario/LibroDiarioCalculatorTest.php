<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\LibroDiario;

use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\LibroDiario\LibroDiarioCalculator;
use Modules\Contabilidad\LibroDiario\LibroDiarioCriteria;
use Modules\Contabilidad\LibroDiario\LibroDiarioEntry;
use Modules\Contabilidad\LibroDiario\OrdenLibroDiario;
use Modules\Contabilidad\LibroDiario\LibroDiarioResult;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces the date order of cont-librodiario.php, quirks
 * included; the voucher and account orders take the same lines.
 */
final class LibroDiarioCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    private const string SUPPLIERS = '240101001';

    public function test_each_voucher_line_of_the_month_by_date_with_the_totals(): void
    {
        $result = $this->calculate(new LibroDiarioCriteria(2026, 3));

        $this->assertSame([
            [true, '2026-03-10', '2026-03-10', 'Recibo', '2', self::BANK, 'BANCO UNO', '01', '1001', 'ANA MARIA PEREZ', 'Abono', 250.0, 0.0],
            [false, '2026-03-10', '2026-03-10', 'Recibo', '2', self::SUPPLIERS, 'PROVEEDORES', '01', '2002', 'EMPRESA SAS', '', 0.0, 250.0],
            [true, '2026-03-11', '2026-03-11', 'Egreso', '1', self::BANK, 'BANCO UNO', '02', '2002', 'EMPRESA SAS', 'Pago', 0.0, 100.0],
        ], $this->rows($result));
        $this->assertSame([250.0, 350.0], [$result->totalDebits, $result->totalCredits]);
    }

    public function test_each_line_carries_the_totals_above_it(): void
    {
        $entries = $this->calculate(new LibroDiarioCriteria(2026, 3))->entries;

        $this->assertSame([[0.0, 0.0], [250.0, 0.0], [250.0, 250.0]], array_map(fn (LibroDiarioEntry $entry): array => [$entry->debitsBefore, $entry->creditsBefore], $entries));
    }

    public function test_the_opening_and_reserved_voucher_types_and_annulled_vouchers_are_left_out(): void
    {
        $con = $this->database();
        foreach ([7, 102, 100, 101, 103, 104] as $type) {
            $this->voucher($con, $type, 1, '2026-03-15', [[self::BANK, 1, 0]]);
        }
        $this->voucher($con, 13, 1, '2026-03-15', [[self::BANK, 13, 0]]);
        $this->voucher($con, 19, 1, '2026-03-15', [[self::BANK, 19, 0]]);

        $this->assertSame(250.0 + 13 + 19, $this->calculate(new LibroDiarioCriteria(2026, 3), $con)->totalDebits);
    }

    public function test_summarized_by_date_gives_one_line_per_voucher_with_its_concept(): void
    {
        $result = $this->calculate(new LibroDiarioCriteria(2026, 3, summarized: true));

        $this->assertSame([
            ['2026-03-10', 'Recibo', '2', 'Recibo marzo', 250.0, 250.0],
            ['2026-03-11', 'Egreso', '1', 'Pago marzo', 0.0, 100.0],
        ], array_map(fn (LibroDiarioEntry $entry): array => [$entry->date, $entry->voucherTypeName, $entry->voucherNumber, $entry->detail, $entry->debit, $entry->credit], $result->entries));
        $this->assertSame([self::BANK, '01'], [$result->entries[0]->account, $result->entries[0]->costCenter]);
    }

    public function test_a_voucher_stored_twice_lists_its_lines_twice(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (1, 6, '2026-03-11', '', 0, 0, 0, 0, '1')");

        $this->assertSame(350.0 + 100, $this->calculate(new LibroDiarioCriteria(2026, 3), $con)->totalCredits);
    }

    public function test_the_voucher_type_name_compares_the_code_as_text(): void
    {
        $con = $this->database();
        $con->query("UPDATE tipo_comprobante SET codigo = '06' WHERE codigo = '6'");

        $entry = $this->calculate(new LibroDiarioCriteria(2026, 3), $con)->entries[2];

        $this->assertSame(['6', '', ''], [$entry->voucherType, $entry->voucherTypeName, $entry->voucherCategory]);
    }

    public function test_each_line_carries_the_voucher_category_and_the_amounts_as_the_database_writes_them(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 8, '2026-03-21', [[self::BANK, 0.0000000074505805969238, 1000]]);

        $entry = $this->calculate(new LibroDiarioCriteria(2026, 3), $con)->entries[3];

        $this->assertSame(['2', '0.0000000074505805969238', '1000'], [$entry->voucherCategory, $entry->storedDebit, $entry->storedCredit]);
    }

    public function test_by_voucher_the_lines_come_by_type_and_number_under_a_band_per_type(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 7, '2026-03-20', [[self::BANK, 7, 0]]);

        $entries = $this->calculate(new LibroDiarioCriteria(2026, 3, OrdenLibroDiario::ByVoucher), $con)->entries;

        $this->assertSame(
            [[true, 'Recibo', '2'], [false, 'Recibo', '2'], [false, 'Recibo', '7'], [true, 'Egreso', '1']],
            array_map(fn (LibroDiarioEntry $entry): array => [$entry->startsGroup, $entry->group, $entry->voucherNumber], $entries),
        );
    }

    public function test_by_account_the_lines_come_under_a_band_per_account(): void
    {
        $entries = $this->calculate(new LibroDiarioCriteria(2026, 3, OrdenLibroDiario::ByAccount))->entries;

        $this->assertSame(
            [[true, self::BANK.' BANCO UNO', 250.0], [false, self::BANK.' BANCO UNO', 0.0], [true, self::SUPPLIERS.' PROVEEDORES', 0.0]],
            array_map(fn (LibroDiarioEntry $entry): array => [$entry->startsGroup, $entry->group, $entry->debit], $entries),
        );
    }

    public function test_summarized_by_account_gives_one_line_per_account(): void
    {
        $result = $this->calculate(new LibroDiarioCriteria(2026, 3, OrdenLibroDiario::ByAccount, true));

        $this->assertSame(
            [[false, self::BANK, 'BANCO UNO', '', '', 250.0, 100.0], [false, self::SUPPLIERS, 'PROVEEDORES', '', '', 0.0, 250.0]],
            array_map(fn (LibroDiarioEntry $entry): array => [$entry->startsGroup, $entry->account, $entry->accountName, $entry->date, $entry->voucherNumber, $entry->debit, $entry->credit], $result->entries),
        );
        $this->assertSame([250.0, 350.0], [$result->totalDebits, $result->totalCredits]);
    }

    public function test_an_empty_month_gives_an_empty_report(): void
    {
        $result = $this->calculate(new LibroDiarioCriteria(2030, 1));

        $this->assertSame([[], 0.0, 0.0], [$result->entries, $result->totalDebits, $result->totalCredits]);
    }

    public function test_the_orders_come_from_the_domain_by_code(): void
    {
        $this->assertSame(
            [['code' => '1', 'name' => 'Fecha'], ['code' => '2', 'name' => 'Comprobantes'], ['code' => '3', 'name' => 'Cuenta']],
            $this->libroDiario($this->database())->orders(),
        );
    }

    private function calculate(LibroDiarioCriteria $criteria, ?mysqli $con = null): LibroDiarioResult
    {
        return $this->libroDiario($con ?? $this->database())->calculate($criteria);
    }

    private function libroDiario(mysqli $con): LibroDiarioCalculator
    {
        return new LibroDiarioCalculator($this->throwawayConnection(), new LegacyNames($con));
    }

    /**
     * @return list<list<bool|float|string>>
     */
    private function rows(LibroDiarioResult $result): array
    {
        return array_map(fn (LibroDiarioEntry $entry): array => [
            $entry->startsGroup, $entry->group, $entry->date, $entry->voucherTypeName, $entry->voucherNumber, $entry->account, $entry->accountName,
            $entry->costCenter, $entry->thirdParty, $entry->thirdPartyName, $entry->detail, $entry->debit, $entry->credit,
        ], $result->entries);
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int, 3?: string, 4?: string, 5?: string}>  $lines  account, debit, credit, cost center, third party, detail
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1', string $concept = ''): void
    {
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES ({$number}, {$type}, '{$date}', '{$concept}', 0, 0, 0, 0, '{$status}')");
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, ?, ?, ?, '', ?, ?, 'S', ?, ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $costCenter = $line[3] ?? '01';
            $thirdParty = $line[4] ?? '1001';
            $detail = $line[5] ?? '';
            $year = substr($date, 0, 4);
            $statement->bind_param('sssssddsii', $idComp, $line[0], $thirdParty, $costCenter, $detail, $line[1], $line[2], $year, $type, $number);
            $statement->execute();
        }
    }

    /**
     * A March receipt with two lines, a March payment, a February receipt,
     * an annulled March receipt, the voucher types and the order domain.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);

        $con->query('CREATE TABLE cuentas (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10))');
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10))');
        $con->query("INSERT INTO cuentasnicsp VALUES ('".self::BANK."', 'BANCO UNO', 'Auxiliar'), ('".self::SUPPLIERS."', 'PROVEEDORES', 'Auxiliar')");
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('1001', 'ANA', 'MARIA', 'PEREZ', '', ''), ('2002', '', '', '', '', 'EMPRESA SAS')");
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT, nombre VARCHAR(300), estado VARCHAR(1), codigo VARCHAR(4), fijo VARCHAR(1), id_cat VARCHAR(5), tipo_movimiento INT)');
        $con->query("INSERT INTO tipo_comprobante VALUES (1, 'Recibo', 'S', '5', 'S', '2', 0), (2, 'Egreso', 'S', '6', 'S', '3', 0)");
        $con->query('CREATE TABLE dominios (valor_inicial VARCHAR(20), valor_final VARCHAR(100), descripcion_valor VARCHAR(100), nombre_dominio VARCHAR(50), tipo VARCHAR(10), descripcion_dominio VARCHAR(100))');
        $con->query("INSERT INTO dominios VALUES ('2', 'Comprobantes', '', 'ORDENA_LIBROS', NULL, ''), ('3', 'Cuenta', '', 'ORDENA_LIBROS', NULL, ''), ('1', 'Fecha', '', 'ORDENA_LIBROS', NULL, ''), ('1', 'Otro', '', 'OTRO_DOMINIO', NULL, '')");

        $this->voucher($con, 5, 1, '2026-02-10', [[self::BANK, 300, 0]]);
        $this->voucher($con, 5, 2, '2026-03-10', [[self::BANK, 250, 0, '01', '1001', 'Abono'], [self::SUPPLIERS, 0, 250, '01', '2002']], concept: 'Recibo marzo');
        $this->voucher($con, 6, 1, '2026-03-11', [[self::BANK, 0, 100, '02', '2002', 'Pago']], concept: 'Pago marzo');
        $this->voucher($con, 5, 3, '2026-03-10', [[self::BANK, 999, 0]], '0');

        return $con;
    }
}
