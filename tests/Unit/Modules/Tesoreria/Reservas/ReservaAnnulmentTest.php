<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Reservas;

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

        (new ReservaAnnulment($con))->annul($number, $this->audit());

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesoreservas'));
        $this->assertSame([['600']], $this->rows($con, 'SELECT valor FROM tesoreservas_det'));
        $this->assertSame([['anular', 'Reservas', (string) $number]], $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo FROM auditoria'));
        $detail = json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true);
        $this->assertContains('Estado|Activo → Anulado', $detail['cabecera']);
    }

    public function test_an_annulled_or_missing_collection_is_refused(): void
    {
        $con = $this->reserveDatabase();
        $annulled = $this->savedReserve($con, status: 'N');

        foreach ([[$annulled, ReservaAnnulment::NOT_ACTIVE], [99, 'La reserva 99 no existe.']] as [$number, $message]) {
            try {
                (new ReservaAnnulment($con))->annul($number, $this->audit());
                $this->fail('Se anuló una reserva que no estaba activa');
            } catch (InvalidReserva $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->assertSame([], $this->rows($con, 'SELECT * FROM auditoria'));
    }
}
