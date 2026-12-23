<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DevolucionComision;

use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\DevolucionComision\DevolucionComision;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionAnnulment;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionCatalog;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionRecorder;
use Modules\Tesoreria\DevolucionComision\InvalidDevolucionComision;
use mysqli;
use PHPUnit\Framework\TestCase;

final class DevolucionComisionAnnulmentTest extends TestCase
{
    use RefundTables;

    public function test_it_annuls_the_refund_its_voucher_and_writes_the_audit(): void
    {
        $con = $this->refundDatabase();
        $number = (new DevolucionComisionRecorder($con, new DevolucionComisionCatalog($this->throwawayConnection())))->record(
            DevolucionComision::fromInput(['fecha' => '2026-03-10', 'obligacion' => '10', 'cuenta_bancaria' => '123-45', 'valor' => '100', 'detalle' => 'X']),
            $this->guard($con),
            $this->audit(),
        );

        $this->annul($con, $number);

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM teso_devolucion_comision'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT estado FROM comprobante_cab'));
        $this->assertSame([['0'], ['0']], $this->rows($con, 'SELECT estado FROM comprobante_det'));
        $this->assertSame([['Crear'], ['Anular']], $this->rows($con, 'SELECT accion FROM teso_auditoria ORDER BY id'));
        $this->assertSame([['crear'], ['anular']], $this->rows($con, 'SELECT accion FROM auditoria ORDER BY id'));
        $this->assertStringContainsString('Activo → Anulado', $this->rows($con, 'SELECT detalle FROM auditoria ORDER BY id')[1][0]);
    }

    public function test_a_refund_without_an_active_voucher_is_still_annulled(): void
    {
        $con = $this->refundDatabase();
        $number = $this->savedRefund($con);

        $this->annul($con, $number);

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM teso_devolucion_comision'));
    }

    public function test_an_annulled_refund_or_a_locked_date_is_refused(): void
    {
        $con = $this->refundDatabase();
        $annulled = $this->savedRefund($con, status: 'N');
        $locked = $this->savedRefund($con, obligation: 12, date: '2025-12-31');

        $this->assertRefused($con, $annulled, DevolucionComisionAnnulment::NOT_ACTIVE);
        $this->assertRefused($con, $locked, DevolucionComisionAnnulment::NOT_ALLOWED);
        $this->assertRefused($con, 99, 'La devolución de comisión 99 no existe.');
        $this->assertSame([], $this->rows($con, 'SELECT * FROM teso_auditoria'));
    }

    public function test_the_button_is_offered_for_an_active_refund_on_or_after_the_lock_date(): void
    {
        $con = $this->refundDatabase();
        $annulment = new DevolucionComisionAnnulment($con);

        $this->assertTrue($annulment->canAnnul('S', '2026-01-01', 'jdoe'));
        $this->assertFalse($annulment->canAnnul('S', '2025-12-31', 'jdoe'));
        $this->assertFalse($annulment->canAnnul('N', '2026-03-10', 'jdoe'));
        $this->assertFalse($annulment->canAnnul('S', '2026-03-10', 'nobody'));
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    private function annul(mysqli $con, int $number): void
    {
        (new DevolucionComisionAnnulment($con))->annul($number, $this->guard($con), $this->audit());
    }

    private function assertRefused(mysqli $con, int $number, string $message): void
    {
        try {
            $this->annul($con, $number);
            $this->fail('It annulled: '.$message);
        } catch (InvalidDevolucionComision $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}
