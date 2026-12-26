<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DevolucionComision;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\DevolucionComision\DevolucionComision;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionCatalog;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionRecorder;
use Modules\Tesoreria\DevolucionComision\InvalidDevolucionComision;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The recorder writes what teso-devolucion-comision-crear.php wrote; each
 * kept rule has its own test.
 */
final class DevolucionComisionRecorderTest extends TestCase
{
    use RefundTables;

    public function test_it_saves_the_refund_its_voucher_and_its_audit(): void
    {
        $con = $this->refundDatabase();

        $number = $this->record($con, $this->refund());

        $this->assertSame(1, $number);
        $this->assertSame(
            [['1', '2026-03-10', '10', '900', '250.5', '123-45', '111005', 'Reintegro viaticos', 'S']],
            $this->rows($con, 'SELECT * FROM teso_devolucion_comision'),
        );
        $this->assertSame(
            [['1', '49', '2026-03-10', 'Reintegro viaticos', '0', '250.5', '250.5', '0', '1']],
            $this->rows($con, 'SELECT numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado FROM comprobante_cab'),
        );
        // Debit to the bank's accounting account, credit to the obligation's first debit account, in its section's cost center.
        $this->assertSame([
            ['111005', '900', '02', 'Devolucion de comision', '250.5', '0'],
            ['5101', '900', '02', 'Devolucion de comision', '0', '250.5'],
        ], $this->rows($con, 'SELECT cuenta, tercero, centrocosto, detalle, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
        $this->assertSame(
            [['12', 'Crear', 'jdoe', 'jdoe', '10.0.0.1', '1']],
            $this->rows($con, 'SELECT teso_funciones_id, accion, cedula, usuario, ip, consecutivo FROM teso_auditoria'),
        );
        // As HelperVarios::auditoria(), ucfirst(strtolower()) leaves accented capitals as they are.
        $this->assertSame(
            [['4', '77', '3', 'crear', 'DevoluciÓn de comisiÓn', '1']],
            $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo FROM auditoria'),
        );
    }

    public function test_the_audit_tells_what_was_saved(): void
    {
        $con = $this->refundDatabase();

        $this->record($con, $this->refund());

        $detail = $this->rows($con, 'SELECT detalle FROM auditoria')[0][0];
        foreach (['900 - ANA PEREZ', '123-45 - BANCO AGRARIO', '250.50', 'Reintegro viaticos', '111005', '5101'] as $text) {
            $this->assertStringContainsString($text, $detail);
        }
    }

    public function test_a_value_above_a_million_keeps_its_pesos_and_cents(): void
    {
        $con = $this->refundDatabase();
        $con->query('UPDATE tesoordenpago SET valorpagar = 2000000 WHERE id_orden = 10');

        $this->record($con, $this->refund(value: '1234567.89'));

        $this->assertSame([['1234567.89']], $this->rows($con, 'SELECT valor_devolucion FROM teso_devolucion_comision'));
    }

    public function test_an_obligation_without_a_debit_account_is_refused(): void
    {
        $con = $this->refundDatabase();
        $con->query('DELETE FROM tesoordenpago_cuenta WHERE id_orden = 10');

        $this->assertRefused($con, $this->refund(), DevolucionComisionRecorder::NO_ACCOUNT);
    }

    public function test_the_obligation_value_is_to_pay_minus_withholdings(): void
    {
        $con = $this->refundDatabase();

        $this->record($con, $this->refund(value: '900'));

        $this->assertSame([['900', '900']], $this->rows($con, 'SELECT valor_obligacion, valor_devolucion FROM teso_devolucion_comision'));
    }

    public function test_a_value_above_the_obligations_is_refused(): void
    {
        $con = $this->refundDatabase();

        $this->assertRefused($con, $this->refund(value: '900.01'), DevolucionComision::TOO_HIGH);
    }

    public function test_only_what_was_not_settled_can_be_refunded(): void
    {
        $con = $this->refundDatabase();
        $this->savedSettlement($con, 10, '600.5');

        $this->assertRefused($con, $this->refund(value: '299.51'), DevolucionComision::TOO_HIGH);
        $this->record($con, $this->refund(value: '299.5'));

        // El valor de la obligación sigue siendo el pagado.
        $this->assertSame([['900', '299.5']], $this->rows($con, 'SELECT valor_obligacion, valor_devolucion FROM teso_devolucion_comision'));
        $this->assertStringContainsString('600.50', $this->rows($con, 'SELECT detalle FROM auditoria')[0][0]);
    }

    public function test_several_refunds_never_pass_what_was_paid(): void
    {
        $con = $this->refundDatabase();
        $this->savedRefund($con, status: 'N', value: '900');

        $this->record($con, $this->refund(value: '250.5'));
        $this->assertRefused($con, $this->refund(value: '649.51'), DevolucionComision::TOO_HIGH, saved: 2);
        $this->record($con, $this->refund(value: '649.5'));
        $this->assertRefused($con, $this->refund(value: '1'), DevolucionComisionRecorder::NOT_AVAILABLE, saved: 3);

        // Cada una con su comprobante, y la segunda dice en la auditoría lo que ya se había devuelto.
        $this->assertSame([['2', '250.5'], ['3', '649.5']], $this->rows($con, 'SELECT numerotipo, total_debito FROM comprobante_cab ORDER BY numerotipo'));
        $this->assertStringContainsString('Ya devuelto|250.50', $this->rows($con, 'SELECT detalle FROM auditoria ORDER BY id DESC LIMIT 1')[0][0]);
    }

    public function test_a_reversed_obligation_is_refused_but_an_annulled_one_is_offered(): void
    {
        $con = $this->refundDatabase();

        $this->assertRefused($con, $this->refund(obligation: '11'), DevolucionComisionRecorder::NOT_AVAILABLE);
        $this->assertRefused($con, $this->refund(obligation: '13'), DevolucionComisionRecorder::NOT_AVAILABLE);

        $this->record($con, $this->refund(obligation: '12', value: '100'));
        // The annulled obligation's section has no cost center: the voucher lines carry none.
        $this->assertSame([['111005', ''], ['5103', '']], $this->rows($con, 'SELECT cuenta, centrocosto FROM comprobante_det ORDER BY id_det'));
    }

    public function test_an_inactive_bank_account_is_refused(): void
    {
        $con = $this->refundDatabase();
        $con->query("UPDATE tesobancosctas SET estado = 'N'");

        $this->assertRefused($con, $this->refund(), DevolucionComisionRecorder::BANK_NOT_FOUND);
    }

    public function test_a_closed_period_saves_nothing(): void
    {
        $con = $this->refundDatabase();
        $con->query("UPDATE dominios SET valor_final = '2026-04-01'");

        try {
            $this->record($con, $this->refund());
            $this->fail('It saved in a closed period.');
        } catch (InvalidComprobanteWrite) {
        }

        $this->assertSame([['0', '0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM teso_devolucion_comision), (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM teso_auditoria)'));
    }

    public function test_without_a_module_only_the_treasury_audit_is_written(): void
    {
        $con = $this->refundDatabase();

        $this->record($con, $this->refund(), moduleId: 0);

        $this->assertSame([['1', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM teso_auditoria), (SELECT COUNT(*) FROM auditoria)'));
    }

    private function refund(string $obligation = '10', string $value = '250.5'): DevolucionComision
    {
        return DevolucionComision::fromInput(['fecha' => '2026-03-10', 'obligacion' => $obligation, 'cuenta_bancaria' => '123-45', 'valor' => $value, 'detalle' => 'Reintegro viaticos']);
    }

    private function record(mysqli $con, DevolucionComision $refund, int $moduleId = 4): int
    {
        return (new DevolucionComisionRecorder($con, new DevolucionComisionCatalog($this->throwawayConnection())))
            ->record($refund, WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe'), $this->audit($moduleId));
    }

    private function assertRefused(mysqli $con, DevolucionComision $refund, string $message, int $saved = 0): void
    {
        try {
            $this->record($con, $refund);
            $this->fail('It saved: '.$message);
        } catch (InvalidDevolucionComision $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame([[(string) $saved]], $this->rows($con, 'SELECT COUNT(*) FROM teso_devolucion_comision'));
    }
}
