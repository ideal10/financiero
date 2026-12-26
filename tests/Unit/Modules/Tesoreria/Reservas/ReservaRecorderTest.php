<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Reservas;

use Modules\Tesoreria\Reservas\FechaReserva;
use Modules\Tesoreria\Reservas\InvalidReserva;
use Modules\Tesoreria\Reservas\Reserva;
use Modules\Tesoreria\Reservas\ReservaRecorder;
use PHPUnit\Framework\TestCase;
use mysqli;

final class ReservaRecorderTest extends TestCase
{
    use ReserveTables;

    public function test_it_saves_the_header_one_line_per_income_and_the_audit(): void
    {
        $con = $this->reserveDatabase();

        $number = $this->record($con, new Reserva('2026-03-10', 5, 'Recaudo, acuerdo "3"', [1 => 250.7]));

        $this->assertSame(1, $number);
        // Con centavos: la legacy sumaba solo las partes enteras.
        $this->assertSame([['1', '5', 'Recaudo, acuerdo "3"', '2026-03-10', '2026', '650.7', 'S']], $this->rows($con, 'SELECT * FROM tesoreservas'));
        $this->assertSame(
            [
                ['1.1.01', '1.2.1', '1', '16', 'CSF', '250.7'],
                // La legacy guardaba siempre la sección 16.
                ['1.2.10.01', '1.2.3', '1', '21', 'SSF', '400'],
            ],
            $this->rows($con, 'SELECT rubro, fuente, vigencia_gasto, clasificacion, clasificador, valor FROM tesoreservas_det ORDER BY id'),
        );
        $this->assertSame([['4', '77', '3', 'crear', 'Reservas', '1']], $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo FROM auditoria'));
        $detail = json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true);
        $this->assertContains('Acto administrativo|Acuerdo 3 de 2026', $detail['cabecera']);
        $this->assertContains('Valor|650.70', $detail['cabecera']);
        $this->assertSame(['1.1.01|1.2.1|250.70', '1.2.10.01|1.2.3|400.00'], $detail['detalle']['contenido']);
    }

    public function test_an_agreement_is_collected_in_parts_but_never_twice(): void
    {
        $con = $this->reserveDatabase();
        $this->record($con, new Reserva('2026-03-10', 5, 'Primero', [1 => 250.7, 3 => 0.0]));
        $this->record($con, new Reserva('2026-03-10', 5, 'Lo que falta'));

        $this->assertSame([['1', '250.7'], ['2', '749.3']], $this->rows($con, 'SELECT id, valor FROM tesoreservas ORDER BY id'));
        $this->assertRefused($con, new Reserva('2026-03-10', 5, 'Otra vez'), ReservaRecorder::NOTHING_PENDING);
        $this->assertRefused($con, new Reserva('2026-03-10', 5, 'Otra vez', [1 => 1.0]), Reserva::ABOVE_ADDITION);
        $this->assertCount(2, $this->rows($con, 'SELECT id FROM tesoreservas'));
    }

    public function test_an_invalid_reserve_saves_nothing(): void
    {
        $con = $this->reserveDatabase();
        $con->query("INSERT INTO ccpetacuerdos (id_acuerdo, consecutivo, numero_acuerdo, fecha, vigencia, valoradicion, estado) VALUES (7, 5, 'ANULADA', '2026-02-01', '2026', 1, 'N')");
        $date = '2026-03-10';

        foreach ([
            [new Reserva($date, 5, 'X', [1 => 600.01]), Reserva::ABOVE_ADDITION],
            [new Reserva($date, 5, 'X', [3 => -1.0]), Reserva::NEGATIVE],
            [new Reserva($date, 5, 'X', [1 => 0.0, 3 => 0.0]), ReservaRecorder::NO_VALUE],
            [new Reserva($date, 6, 'X'), ReservaRecorder::NOTHING_PENDING],
            [new Reserva($date, 7, 'X'), ReservaRecorder::NO_AGREEMENT],
            [new Reserva($date, 99, 'X'), ReservaRecorder::NO_AGREEMENT],
            [new Reserva('2025-12-31', 5, 'X'), FechaReserva::CLOSED],
        ] as [$reserve, $message]) {
            $this->assertRefused($con, $reserve, $message);
        }
        $this->assertSame([], $this->rows($con, 'SELECT * FROM tesoreservas'));
        $this->assertSame([], $this->rows($con, 'SELECT * FROM tesoreservas_det'));
        $this->assertSame([], $this->rows($con, 'SELECT * FROM auditoria'));
    }

    private function assertRefused(mysqli $con, Reserva $reserve, string $message): void
    {
        try {
            $this->record($con, $reserve);
            $this->fail("Se guardó: {$message}");
        } catch (InvalidReserva $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }

    private function record(mysqli $con, Reserva $reserve): int
    {
        return (new ReservaRecorder($con, $this->catalog(), $this->dates($con)))->record($reserve, $this->audit());
    }
}
