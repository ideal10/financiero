<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteEditor;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * The editor writes what the legacy ComprobanteModel wrote, through
 * VoucherStore.
 */
final class ComprobanteEditorTest extends TestCase
{
    use VoucherDatabase;

    public function test_update_replaces_the_lines_with_the_fiscal_year_of_the_date_and_sets_the_header(): void
    {
        $con = $this->database();
        $this->seedVoucher($con, 16, 9, '2023-12-30', 'ANTES');
        $this->seedVoucher($con, 16, 10);
        $this->seedLine($con, 16, 9, '1', '1', '01', '5', '0');
        $this->seedLine($con, 16, 10, '2', '2', '01', '7', '0');

        $this->editor($con)->update('16', '9', '2024-02-29', 'DESPUÉS', [
            new ComprobanteLine('110505001', '1001', '01', 'CAJA', '1500.75', '0'),
            new ComprobanteLine('240501001', '1001', '02', 'PAGO', '', '1500.75'),
        ]);

        $this->assertSame(
            [['2024-02-29', 'DESPUÉS'], ['2024-03-10', 'PAGO']],
            $con->query('SELECT fecha, concepto FROM comprobante_cab ORDER BY numerotipo')->fetch_all(),
        );
        $this->assertSame([
            ['16 10', '2', '7', '0', '2024', '16', '10'],
            ['16 9', '110505001', '1500.75', '0', '2024', '16', '9'],
            ['16 9', '240501001', '0', '1500.75', '2024', '16', '9'],
        ], $con->query('SELECT id_comp, cuenta, valdebito, valcredito, vigencia, tipo_comp, numerotipo FROM comprobante_det ORDER BY id_det')->fetch_all());
        $this->assertSame(['1001', '01', 'CAJA', '1'], $con->query("SELECT tercero, centrocosto, detalle, estado FROM comprobante_det WHERE cuenta = '110505001'")->fetch_row());
    }

    public function test_a_failed_update_leaves_the_voucher_as_it_was(): void
    {
        $con = $this->database();
        $this->seedVoucher($con, 16, 9, '2023-12-30', 'ANTES');
        $this->seedLine($con, 16, 9, '1', '1', '01', '5', '0');
        $con->query("CREATE TRIGGER FAIL_ON_ACCOUNT BEFORE INSERT ON comprobante_det FOR EACH ROW FOLLOWS TRG_COMPROBANTE_DET_BI
            BEGIN IF NEW.cuenta = 'FALLA' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'falla'; END IF; END");

        try {
            $this->editor($con)->update('16', '9', '2024-02-29', 'DESPUÉS', [
                new ComprobanteLine('110505001', '1001', '01', 'CAJA', '10', '0'),
                new ComprobanteLine('FALLA', '1001', '01', 'CAJA', '0', '10'),
            ]);
            $this->fail('The update should have failed.');
        } catch (Throwable) {
        }

        $this->assertSame(['2023-12-30', 'ANTES'], $con->query('SELECT fecha, concepto FROM comprobante_cab')->fetch_row());
        $this->assertSame([['1', '5']], $con->query('SELECT cuenta, valdebito FROM comprobante_det')->fetch_all());
    }

    public function test_an_unbalanced_update_is_refused_and_writes_nothing(): void
    {
        $con = $this->database();
        $this->seedVoucher($con, 16, 9, '2023-12-30', 'ANTES');
        $this->seedLine($con, 16, 9, '1', '1', '01', '5', '0');

        try {
            $this->editor($con)->update('16', '9', '2024-02-29', 'DESPUÉS', [new ComprobanteLine('110505001', '1001', '01', 'CAJA', '10', '0')]);
            $this->fail('An unbalanced voucher was saved.');
        } catch (InvalidComprobanteWrite) {
        }

        $this->assertSame(['2023-12-30', 'ANTES'], $con->query('SELECT fecha, concepto FROM comprobante_cab')->fetch_row());
    }

    public function test_annul_marks_the_header_and_its_lines(): void
    {
        $con = $this->database();
        $this->seedVoucher($con, 16, 9);
        $this->seedVoucher($con, 16, 10);
        $this->seedLine($con, 16, 9, '1', '1', '01', '5', '0');

        $this->editor($con)->annul('16', '9');

        $this->assertSame([['9', '0'], ['10', '1']], $con->query('SELECT numerotipo, estado FROM comprobante_cab ORDER BY numerotipo')->fetch_all());
        $this->assertSame('0', $con->query('SELECT estado FROM comprobante_det')->fetch_row()[0]);
    }

    private function editor(mysqli $con): ComprobanteEditor
    {
        return new ComprobanteEditor($con, WriteGuard::forUser(new PeriodoCerrado($con), '100'));
    }

    /**
     * The voucher tables, with user 100 allowed to change documents dated
     * from 2023.
     */
    private function database(): mysqli
    {
        $con = $this->voucherDatabase();
        $con->query('CREATE TABLE dominios (nombre_dominio VARCHAR(100), valor_inicial VARCHAR(100), valor_final VARCHAR(100))');
        $con->query("INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '100', '2023-01-01')");

        return $con;
    }
}
