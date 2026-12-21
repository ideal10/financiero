<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Reservas;

use Modules\Tesoreria\Reservas\InvalidReserva;
use Modules\Tesoreria\Reservas\Reserva;
use Modules\Tesoreria\Reservas\ReservaCatalog;
use Modules\Tesoreria\Reservas\ReservaRecorder;
use mysqli;
use PHPUnit\Framework\TestCase;

final class ReservaRecorderTest extends TestCase
{
    use ReserveTables;

    public function test_it_saves_the_header_one_line_per_income_addition_and_the_audit(): void
    {
        $con = $this->reserveDatabase();
        $this->savedReserve($con);

        $number = $this->record($con, new Reserva('2026-03-10', '2026', 5, 'Recaudo, acuerdo "3"', [1 => 250.7]));

        $this->assertSame(2, $number);
        // The total adds the whole parts, as parseInt() did: 250 + 400.
        $this->assertSame([['2', '5', 'Recaudo, acuerdo "3"', '2026-03-10', '2026', '650', 'S']], $this->rows($con, 'SELECT * FROM tesoreservas WHERE id = 2'));
        $this->assertSame(
            [
                ['1.1.01', '1.2.1', '1', '16', 'CSF', '250.7'],
                ['1.1.02', '1.2.3', '1', '16', 'SSF', '400'],
            ],
            $this->rows($con, 'SELECT rubro, fuente, vigencia_gasto, clasificacion, clasificador, valor FROM tesoreservas_det WHERE id_reserva = 2 ORDER BY id'),
        );
        $this->assertSame([['4', '77', '3', 'crear', 'Reservas', '2']], $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo FROM auditoria'));
        $detail = json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true);
        $this->assertContains('Valor|650.00', $detail['cabecera']);
        $this->assertSame(['1.1.01|1.2.1|250.70', '1.1.02|1.2.3|400.00'], $detail['detalle']['contenido']);
    }

    public function test_every_line_gets_budget_section_16_as_the_legacy_screen_wrote(): void
    {
        $con = $this->reserveDatabase();

        $this->record($con, new Reserva('2026-03-10', '2026', 5, 'X'));

        // Addition 3 belongs to section 17, but the legacy screen wrote 16 for every line.
        $this->assertSame([['16'], ['16']], $this->rows($con, 'SELECT clasificacion FROM tesoreservas_det ORDER BY id'));
    }

    public function test_an_agreement_may_be_collected_again_and_one_without_income_lines_saves_zero(): void
    {
        $con = $this->reserveDatabase();
        $con->query("INSERT INTO ccpetacuerdos (id_acuerdo, consecutivo, numero_acuerdo, fecha, vigencia, valoradicion, estado) VALUES (8, 5, 'SOLO GASTOS', '2026-02-01', '2026', 10, 'S')");

        $this->record($con, new Reserva('2026-03-10', '2026', 5, 'Primero'));
        $this->record($con, new Reserva('2026-03-10', '2026', 5, 'Segundo'));
        $this->record($con, new Reserva('2026-03-10', '2026', 8, 'Sin ingresos'));

        $this->assertSame([['1', '1000'], ['2', '1000'], ['3', '0']], $this->rows($con, 'SELECT id, valor FROM tesoreservas ORDER BY id'));
        $this->assertSame([], $this->rows($con, 'SELECT * FROM tesoreservas_det WHERE id_reserva = 3'));
    }

    public function test_a_value_out_of_range_or_an_agreement_not_offered_saves_nothing(): void
    {
        $con = $this->reserveDatabase();

        foreach ([
            [new Reserva('2026-03-10', '2026', 5, 'X', [1 => 601.0]), Reserva::ABOVE_ADDITION],
            [new Reserva('2026-03-10', '2026', 5, 'X', [3 => -1.0]), Reserva::NEGATIVE],
            [new Reserva('2026-03-10', '2026', 6, 'X'), ReservaRecorder::NO_AGREEMENT],
            [new Reserva('2026-03-10', '2025', 5, 'X'), ReservaRecorder::NO_AGREEMENT],
            [new Reserva('2026-03-10', '2026', 99, 'X'), ReservaRecorder::NO_AGREEMENT],
        ] as [$reserve, $message]) {
            try {
                $this->record($con, $reserve);
                $this->fail('Se guardó una reserva inválida');
            } catch (InvalidReserva $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }

        $this->assertSame([], $this->rows($con, 'SELECT * FROM tesoreservas'));
        $this->assertSame([], $this->rows($con, 'SELECT * FROM auditoria'));
    }

    private function record(mysqli $con, Reserva $reserve): int
    {
        return (new ReservaRecorder($con, new ReservaCatalog($this->throwawayConnection())))->record($reserve, $this->audit());
    }
}
