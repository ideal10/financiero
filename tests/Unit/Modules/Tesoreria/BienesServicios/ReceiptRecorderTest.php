<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Audit\AuditContext;
use Modules\Tesoreria\BienesServicios\Receipt;
use Modules\Tesoreria\BienesServicios\ReceiptCatalog;
use Modules\Tesoreria\BienesServicios\ReceiptLine;
use Modules\Tesoreria\BienesServicios\ReceiptRecorder;
use Modules\Tesoreria\BienesServicios\ReceiptWithholding;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The recorder writes what teso-ingresoBienesServicios.php wrote, quirks
 * included; each quirk has its own test so a later fix is a deliberate change.
 */
final class ReceiptRecorderTest extends TestCase
{
    use ReceiptTables;

    public function test_it_saves_the_receipt_its_lines_and_its_voucher(): void
    {
        $con = $this->database();

        $number = $this->record($con, $this->receipt([$this->line('01', 1000.0)]));

        $this->assertSame(5, $number);
        $this->assertSame(
            [['5', '2026-03-10', '2026', '8', '110505', '', 'Venta', '900', '1000', '0', '0', '1000', 'S', '201']],
            $this->rows($con, 'SELECT * FROM teso_ingreso_bienes_servicios WHERE id_recibos = 5'),
        );
        $this->assertSame([['13', '5', '01', 'Software', 'D', '0', '1000', '01', '1.2.1', 'S']], $this->receiptLines($con));
        // The legacy screen left the voucher's totals at zero.
        $this->assertSame([['5', '42', '2026-03-10', 'VENTA', '0', '0', '0', '0', '1']], $this->rows($con, 'SELECT numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado FROM comprobante_cab'));
        $this->assertSame([
            ['42 5', '110505', '900', '01', 'Causación SOFTWARE', '', '1000', '0', '1', '2026'],
            ['42 5', '130', '900', '01', 'Causación SOFTWARE', '', '0', '1000', '1', '2026'],
        ], $this->voucherLines($con));
    }

    public function test_a_bank_receipt_debits_the_bank_account_of_the_number(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesobancosctas VALUES ('111005', '800', '123-45', 'Corriente', 'S', '')");

        $this->record($con, $this->receipt([$this->line('01', 1000.0)], mode: 'banco', bankAccount: '123-45'));

        $this->assertSame([['', '111005']], $this->rows($con, 'SELECT cuentacaja, cuentabanco FROM teso_ingreso_bienes_servicios WHERE id_recibos = 5'));
        $this->assertSame('111005', $this->voucherLines($con)[0][1]);
    }

    public function test_the_causation_takes_the_oldest_parametrization(): void
    {
        $con = $this->database();
        $this->conceptAccount($con, 'C', '03', '131', true, '2025-01-01');
        $this->conceptAccount($con, 'C', '03', '129', true, '2021-01-01');
        $this->conceptAccount($con, 'C', '03', '999', true, '2026-03-10');

        $this->record($con, $this->receipt([$this->line('01', 1000.0)]));

        $this->assertSame('129', $this->voucherLines($con)[1][1]);
    }

    public function test_every_causation_line_takes_off_all_the_added_and_general_withholdings(): void
    {
        $con = $this->database();
        $withholdings = [
            new ReceiptWithholding('06', 'ESTAMPILLAS', '2.00', 20.0, 'L'),
            new ReceiptWithholding('07', '07 - ICA', '1', 5.0, 'N'),
        ];

        $this->record($con, $this->receipt([$this->line('01', 1000.0), $this->line('01', 500.0)], $withholdings, generalWithheld: 20.0));

        $causation = array_values(array_filter($this->voucherLines($con), fn (array $line): bool => str_starts_with($line[4], 'Causación')));
        $this->assertSame(['975', '975', '475', '475'], array_map(fn (array $line): string => $line[6] !== '0' ? $line[6] : $line[7], $causation));
        $this->assertSame([['1500', '25', '1475']], $this->rows($con, 'SELECT valor, retencion, neto_pagar FROM teso_ingreso_bienes_servicios WHERE id_recibos = 5'));
    }

    public function test_the_vat_is_paired_by_position_and_credited_to_the_causation_account(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesoingresos_ventas VALUES ('02', 'ASESORIA', 'S', 'S', '', '', 'N', '')");
        $con->query("INSERT INTO tesoingresos_ventas_det (codigo, concepto, cuentapres, vigencia) VALUES ('02', '03', '', '2026')");
        $lines = [
            new ReceiptLine('02', 'ASESORIA', '01', '1.2.1', 500.0, 500.0, 0.0),
            new ReceiptLine('01', 'SOFTWARE', '01', '1.2.1', 1000.0, 1190.0, 190.0),
        ];

        $this->record($con, $this->receipt($lines, vatWithheld: 10.0));

        // The VAT row of the second line is saved with the first line's VAT and income name.
        $this->assertSame([['01', 'IVA GENERADO', 'I', '19', '0', '01', '1.2.1']], $this->rows($con, "SELECT codigo, nombre, tipo, porcentaje, valor, cc, fuente FROM teso_ingreso_bienes_servicios_det WHERE tipo = 'I'"));
        $vat = array_values(array_filter($this->voucherLines($con), fn (array $line): bool => ! str_starts_with($line[4], 'Causación')));
        $this->assertSame([
            ['42 5', '110505', '900', '01', 'Iva IVA GENERADO', '', '-10', '0', '1', '2026'],
            ['42 5', '130', '900', '01', 'IG ASESORIA', '', '0', '-10', '1', '2026'],
        ], $vat);
        $this->assertSame([['190', '1690']], $this->rows($con, 'SELECT iva, neto_pagar FROM teso_ingreso_bienes_servicios WHERE id_recibos = 5'));
    }

    public function test_an_added_withholding_is_booked_against_the_causation_account(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesoretenciones_det (codigo, conceptoingreso, tipoconce) VALUES ('07', '14', 'RE-RI')");
        $this->conceptAccount($con, 'RI', '14', '290', true);
        $withholdings = [
            new ReceiptWithholding('06', 'ESTAMPILLAS', '2.00', 20.0, 'L'),
            new ReceiptWithholding('07', '07 - ICA', '1', 5.0, 'N'),
        ];

        $this->record($con, $this->receipt([$this->line('01', 1000.0)], $withholdings, generalWithheld: 20.0));

        $this->assertSame([
            ['06', 'ESTAMPILLAS', 'RL', '2.00', '20', '01', '1.2.1'],
            ['07', '07 - ICA', 'RN', '1', '5', '01', '1.2.1'],
        ], $this->rows($con, "SELECT codigo, nombre, tipo, porcentaje, valor, cc, fuente FROM teso_ingreso_bienes_servicios_det WHERE tipo IN ('RL', 'RN') ORDER BY id_det"));
        // Only the added one reaches the voucher, its debit described with the income in its own position (none here).
        $withheld = array_values(array_filter($this->voucherLines($con), fn (array $line): bool => str_starts_with($line[4], 'Retención')));
        $this->assertSame([
            ['42 5', '130', '900', '01', 'Retención 07 - ICA', '', '0', '5', '1', '2026'],
            ['42 5', '290', '900', '01', 'Retención ', '', '5', '0', '1', '2026'],
        ], $withheld);
    }

    public function test_a_receipt_without_settlement_writes_no_voucher(): void
    {
        $con = $this->database();

        $this->record($con, new Receipt('1969-12-31', 'caja', '', '', '', '', 0.0, [], [], 0.0, 0.0));

        $this->assertSame([['5', '1969-12-31', '1969', '0', '0']], $this->rows($con, 'SELECT id_recibos, fecha, vigencia, id_recaudo, neto_pagar FROM teso_ingreso_bienes_servicios WHERE id_recibos = 5'));
        $this->assertSame([], $this->voucherLines($con));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab'));
    }

    public function test_a_closed_period_saves_nothing(): void
    {
        $con = $this->database();
        $con->query("UPDATE dominios SET valor_final = '2026-04-01'");

        try {
            $this->record($con, $this->receipt([$this->line('01', 1000.0)]));
            $this->fail('It saved in a closed period.');
        } catch (InvalidComprobanteWrite $e) {
            $this->assertSame(WriteGuard::CLOSED_PERIOD, $e->getMessage());
        }

        $this->assertSame([['0'], ['1']], [$this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab')[0], $this->rows($con, 'SELECT COUNT(*) FROM teso_ingreso_bienes_servicios')[0]]);
    }

    public function test_saving_writes_the_audit_log(): void
    {
        $con = $this->database();

        (new ReceiptRecorder($con, new ReceiptCatalog($con)))
            ->record($this->receipt([$this->line('01', 1000.0)]), $this->guard($con), new AuditContext(4, 1930, 1, '10.0.0.1', '2026-03-10 09:30:00'));

        $this->assertSame([['4', '1930', '1', 'crear', '10.0.0.1', 'Ingreso bienes y servicios', '2026-03-10 09:30:00', '5']], $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo FROM auditoria'));
        $this->assertStringContainsString('Cuenta|110505', $this->rows($con, 'SELECT detalle FROM auditoria')[0][0]);
    }

    public function test_without_an_audit_context_nothing_is_logged(): void
    {
        $con = $this->database();

        $this->record($con, $this->receipt([$this->line('01', 1000.0)]));

        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    private function database(): mysqli
    {
        $con = $this->receiptDatabase();
        $con->query("INSERT INTO teso_ingreso_bienes_servicios (id_recibos, id_recaudo, estado) VALUES (4, 1, 'S')");
        $con->query("INSERT INTO teso_ingreso_bienes_servicios_det (id_det, id_recibos, tipo, estado) VALUES (12, 4, 'D', 'S')");
        $con->query("INSERT INTO tesoparametros (cuentacaja) VALUES ('110505')");
        $con->query("INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '1900-01-01', '')");
        $con->query("INSERT INTO tesoingresos_ventas VALUES ('01', 'SOFTWARE', 'S', 'S', '', '', 'S', '01')");
        $con->query("INSERT INTO tesoingresos_ventas_det (codigo, concepto, cuentapres, vigencia) VALUES ('01', '03', '', '2026')");
        $con->query("INSERT INTO conceptoscontables VALUES ('01', 'IVA GENERADO', '4', 'IG', '19')");
        $this->conceptAccount($con, 'C', '03', '410', false);
        $this->conceptAccount($con, 'C', '03', '130', true);

        return $con;
    }

    private function line(string $income, float $value): ReceiptLine
    {
        return new ReceiptLine($income, 'Software', '01', '1.2.1', $value, $value, 0.0);
    }

    /**
     * @param  list<ReceiptLine>  $lines
     * @param  list<ReceiptWithholding>  $withholdings
     */
    private function receipt(array $lines, array $withholdings = [], string $mode = 'caja', string $bankAccount = '', float $vatWithheld = 0.0, float $generalWithheld = 0.0): Receipt
    {
        $value = array_sum(array_map(fn (ReceiptLine $line): float => $line->value, $lines));

        return new Receipt('2026-03-10', $mode, $bankAccount, '8', 'Venta', '900', $value, $lines, $withholdings, $vatWithheld, $generalWithheld);
    }

    private function record(mysqli $con, Receipt $receipt): int
    {
        return (new ReceiptRecorder($con, new ReceiptCatalog($con)))->record($receipt, $this->guard($con));
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    /**
     * @return list<list<string>>
     */
    private function receiptLines(mysqli $con): array
    {
        return $this->rows($con, 'SELECT * FROM teso_ingreso_bienes_servicios_det WHERE id_recibos = 5 ORDER BY id_det');
    }

    /**
     * @return list<list<string>>
     */
    private function voucherLines(mysqli $con): array
    {
        return $this->rows($con, 'SELECT id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia FROM comprobante_det ORDER BY id_det');
    }
}
