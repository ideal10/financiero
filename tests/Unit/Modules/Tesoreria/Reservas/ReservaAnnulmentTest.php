<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Reservas;

use Modules\Tesoreria\Reservas\FechaReserva;
use Modules\Tesoreria\Reservas\InvalidReserva;
use Modules\Tesoreria\Reservas\ReservaAnnulment;
use PHPUnit\Framework\TestCase;

final class ReservaAnnulmentTest extends TestCase
{
    use ReserveTables;

    public function test_it_annuls_the_header_keeps_the_lines_and_writes_the_audit(): void
    {
        $con = $this->reserveDatabase();
        $number = $this->savedReserve($con);

        (new ReservaAnnulment($con, $this->dates($con)))->annul($number, $this->audit());

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesoreservas'));
        $this->assertSame([['600']], $this->rows($con, 'SELECT valor FROM tesoreservas_det'));
        $this->assertSame([['anular', 'Reservas', (string) $number]], $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo FROM auditoria'));
        $this->assertStringContainsString('Estado|Activa → Anulada', implode("\n", json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true)['cabecera']));
    }

    public function test_annulling_leaves_its_incomes_pending_again(): void
    {
        $con = $this->reserveDatabase();
        $number = $this->savedReserve($con);
        $this->assertSame(400.0, $this->catalog()->pendingAgreements()[0]->pending());

        (new ReservaAnnulment($con, $this->dates($con)))->annul($number, $this->audit());

        $this->assertSame(1000.0, $this->catalog()->pendingAgreements()[0]->pending());
    }

    public function test_an_annulled_missing_or_closed_reserve_is_refused(): void
    {
        $con = $this->reserveDatabase();
        $annulled = $this->savedReserve($con, status: 'N');
        $closed = $this->savedReserve($con, date: '2025-12-31');

        foreach ([[$annulled, ReservaAnnulment::NOT_ACTIVE], [$closed, FechaReserva::CLOSED], [99, 'La reserva 99 no existe.']] as [$number, $message]) {
            try {
                (new ReservaAnnulment($con, $this->dates($con)))->annul($number, $this->audit());
                $this->fail('Se anuló una reserva que no se podía anular');
            } catch (InvalidReserva $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->assertSame([], $this->rows($con, 'SELECT * FROM auditoria'));
    }
}
