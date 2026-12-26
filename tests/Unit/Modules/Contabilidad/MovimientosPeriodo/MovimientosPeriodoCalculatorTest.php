<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\MovimientosPeriodo;

use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoCalculator;
use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoCriteria;
use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoEntry;
use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoResult;
use InvalidArgumentException;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-auxiliarmovimientos.php, quirks included;
 * each quirk has its own test so a later fix is a deliberate change.
 */
final class MovimientosPeriodoCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    private const string SUPPLIERS = '240101001';

    public function test_each_voucher_line_of_the_period_with_the_totals(): void
    {
        $result = $this->calculate(new MovimientosPeriodoCriteria('2026-03-01', '2026-03-31'));

        $this->assertSame([
            [true, '2026-03-10', 'Recibo', '2', self::BANK, 'BANCO UNO', '01', '1001', 'ANA MARIA PEREZ', 'Abono', 250.0, 0.0],
            [false, '2026-03-10', 'Recibo', '2', self::SUPPLIERS, 'PROVEEDORES', '01', '2002', 'EMPRESA SAS', '', 0.0, 250.0],
            [true, '2026-03-11', 'Egreso', '1', self::BANK, 'BANCO UNO', '02', '2002', 'EMPRESA SAS', 'Pago', 0.0, 100.0],
        ], $this->rows($result));
        $this->assertSame([250.0, 350.0], [$result->totalDebits, $result->totalCredits]);
    }

    public function test_every_voucher_type_counts_when_none_is_chosen(): void
    {
        $con = $this->database();
        foreach ([7, 13, 19, 102] as $type) {
            $this->voucher($con, $type, 30, '2026-03-15', [[self::BANK, $type, 0]]);
        }

        $result = $this->calculate(new MovimientosPeriodoCriteria('2026-03-15', '2026-03-15'), $con);

        $this->assertSame(7.0 + 13 + 19 + 102, $result->totalDebits);
    }

    public function test_the_voucher_type_is_compared_as_a_number(): void
    {
        $result = $this->calculate(new MovimientosPeriodoCriteria('2026-03-01', '2026-03-31', '05'));

        $this->assertSame(['Recibo', 'Recibo'], array_map(fn (MovimientosPeriodoEntry $entry): string => $entry->voucherTypeName, $result->entries));
    }

    public function test_annulled_vouchers_and_other_dates_do_not_count(): void
    {
        $result = $this->calculate(new MovimientosPeriodoCriteria('2026-03-10', '2026-03-10'));

        $this->assertCount(2, $result->entries);
        $this->assertSame(250.0, $result->totalDebits);
    }

    public function test_a_voucher_stored_twice_lists_its_lines_twice(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (1, 6, '2026-03-11', '', 0, 0, 0, 0, '1')");

        $result = $this->calculate(new MovimientosPeriodoCriteria('2026-03-11', '2026-03-11'), $con);

        $this->assertCount(2, $result->entries);
        $this->assertSame(200.0, $result->totalCredits);
        $this->assertTrue($result->entries[0]->startsVoucher);
        $this->assertTrue($result->entries[1]->startsVoucher);
    }

    public function test_the_lines_come_by_date_voucher_type_number_and_line(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 9, '2026-03-20', [[self::BANK, 1, 0], [self::BANK, 2, 0]]);
        $this->voucher($con, 5, 9, '2026-03-20', [[self::BANK, 3, 0]]);
        $this->voucher($con, 5, 0, '2026-03-20', [[self::BANK, 4, 0]]);

        $result = $this->calculate(new MovimientosPeriodoCriteria('2026-03-20', '2026-03-20'), $con);

        $this->assertSame([4.0, 3.0, 1.0, 2.0], array_map(fn (MovimientosPeriodoEntry $entry): float => $entry->debit, $result->entries));
        $this->assertSame([true, true, true, false], array_map(fn (MovimientosPeriodoEntry $entry): bool => $entry->startsVoucher, $result->entries));
    }

    public function test_each_line_carries_the_voucher_type_code_and_category_the_voucher_screen_opens_it_by(): void
    {
        $con = $this->database();
        $this->voucher($con, 13, 4, '2026-03-20', [[self::BANK, 1, 0]]);

        $vouchers = array_map(
            fn (MovimientosPeriodoEntry $entry): array => [$entry->voucherCategory, $entry->voucherType, $entry->voucherTypeName, $entry->voucherNumber],
            $this->calculate(new MovimientosPeriodoCriteria('2026-03-11', '2026-03-31'), $con)->entries,
        );

        $this->assertSame([['3', '6', 'Egreso', '1'], ['', '13', '', '4']], $vouchers);
    }

    public function test_each_line_keeps_its_amounts_as_the_database_writes_them(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 8, '2026-03-21', [[self::BANK, 0.0000000074505805969238, 1000]]);

        $entry = $this->calculate(new MovimientosPeriodoCriteria('2026-03-21', '2026-03-21'), $con)->entries[0];

        $this->assertSame(['0.0000000074505805969238', '1000'], [$entry->storedDebit, $entry->storedCredit]);
    }

    public function test_the_active_voucher_types_come_by_name(): void
    {
        $this->assertSame(
            [['code' => '6', 'name' => 'Egreso'], ['code' => '05', 'name' => 'Recibo']],
            $this->movimientos($this->database())->voucherTypes(),
        );
    }

    public function test_an_empty_period_gives_an_empty_report(): void
    {
        $result = $this->calculate(new MovimientosPeriodoCriteria('2030-01-01', '2030-01-31'));

        $this->assertSame([[], 0.0, 0.0], [$result->entries, $result->totalDebits, $result->totalCredits]);
    }

    public function test_the_exported_totals_keep_14_significant_digits(): void
    {
        $result = new MovimientosPeriodoResult([], 45703413.38499999, 0.0);

        $this->assertSame(['total_debits' => 45703413.385, 'total_credits' => 0.0], $result->exportedTotals());
    }

    public function test_the_criteria_need_y_m_d_dates_and_a_numeric_voucher_type(): void
    {
        $this->assertSame('05', (new MovimientosPeriodoCriteria('2026-03-01', '2026-03-31', '05'))->voucherType);

        $this->expectException(InvalidArgumentException::class);
        new MovimientosPeriodoCriteria('01/03/2026', '2026-03-31');
    }

    public function test_the_criteria_refuse_a_voucher_type_that_is_not_a_number(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new MovimientosPeriodoCriteria('2026-03-01', '2026-03-31', "5 OR 1=1");
    }

    private function calculate(MovimientosPeriodoCriteria $criteria, ?mysqli $con = null): MovimientosPeriodoResult
    {
        return $this->movimientos($con ?? $this->database())->calculate($criteria);
    }

    private function movimientos(mysqli $con): MovimientosPeriodoCalculator
    {
        return new MovimientosPeriodoCalculator($this->throwawayConnection(), new LegacyNames($con));
    }

    /**
     * @return list<list<bool|float|string>>
     */
    private function rows(MovimientosPeriodoResult $result): array
    {
        return array_map(fn (MovimientosPeriodoEntry $entry): array => [
            $entry->startsVoucher, $entry->date, $entry->voucherTypeName, $entry->voucherNumber, $entry->account, $entry->accountName,
            $entry->costCenter, $entry->thirdParty, $entry->thirdPartyName, $entry->detail, $entry->debit, $entry->credit,
        ], $result->entries);
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int, 3?: string, 4?: string, 5?: string}>  $lines  account, debit, credit, cost center, third party, detail
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1'): void
    {
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES ({$number}, {$type}, '{$date}', '', 0, 0, 0, 0, '{$status}')");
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
     * an annulled March receipt and the voucher types (one inactive).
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
        $con->query("INSERT INTO tipo_comprobante VALUES (1, 'Recibo', 'S', '05', 'S', '2', 0), (2, 'Egreso', 'S', '6', 'S', '3', 0), (3, 'Anulado', 'N', '99', 'S', '1', 0)");

        $this->voucher($con, 5, 1, '2026-02-10', [[self::BANK, 300, 0]]);
        $this->voucher($con, 5, 2, '2026-03-10', [[self::BANK, 250, 0, '01', '1001', 'Abono'], [self::SUPPLIERS, 0, 250, '01', '2002']]);
        $this->voucher($con, 6, 1, '2026-03-11', [[self::BANK, 0, 100, '02', '2002', 'Pago']]);
        $this->voucher($con, 5, 3, '2026-03-10', [[self::BANK, 999, 0]], '0');

        return $con;
    }
}
