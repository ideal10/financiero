<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Reservas;

use Modules\Tesoreria\Reservas\FechaReserva;
use Modules\Tesoreria\Reservas\InvalidReserva;
use Modules\Tesoreria\Reservas\Reserva;
use Modules\Tesoreria\Reservas\ReservaEdicion;
use Modules\Tesoreria\Reservas\ReservaEditor;
use Modules\Tesoreria\Reservas\ReservaRecorder;
use PHPUnit\Framework\TestCase;
use mysqli;

final class ReservaEditorTest extends TestCase
{
    use ReserveTables;

    private const array LINES = [['1.1.01', '1.2.1', 500.0], ['1.7', '1.2.1', 80.0]];

    public function test_the_ceiling_is_what_others_have_not_collected_or_the_current_value(): void
    {
        $con = $this->reserveDatabase();
        $number = $this->savedReserve($con, lines: self::LINES);
        $this->assertSame([1 => 600.0, 2 => 80.0], $this->editor($con)->ceilings($number));

        $this->savedReserve($con, lines: [['1.1.01', '1.2.1', 70.0]]);
        $this->assertSame([1 => 530.0, 2 => 80.0], $this->editor($con)->ceilings($number));
    }

    public function test_it_edits_date_concept_and_values_and_audits_the_changes(): void
    {
        $con = $this->reserveDatabase();
        $number = $this->savedReserve($con, lines: self::LINES);

        $this->editor($con)->edit(new ReservaEdicion($number, '2026-04-01', 'Nuevo concepto', [1 => 599.9]), $this->audit());

        $this->assertSame([['2026-04-01', 'Nuevo concepto', '679.9']], $this->rows($con, 'SELECT fecha, concepto, valor FROM tesoreservas'));
        $this->assertSame([['599.9'], ['80']], $this->rows($con, 'SELECT valor FROM tesoreservas_det ORDER BY id'));
        $detail = json_decode($this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'editar'")[0][0], true);
        $this->assertContains('Concepto|RECAUDO → Nuevo concepto', $detail['cabecera']);
        $this->assertContains('Valor|580.00 → 679.90', $detail['cabecera']);
        $this->assertSame(['Eliminada|1.1.01|1.2.1|500.00', 'Agregada|1.1.01|1.2.1|599.90'], $detail['detalle']['contenido']);
    }

    public function test_an_old_one_whose_total_is_not_its_lines_keeps_it_when_only_the_concept_changes(): void
    {
        $con = $this->reserveDatabase();
        $number = $this->savedReserve($con, lines: []);
        $con->query("UPDATE tesoreservas SET valor = 1000 WHERE id = {$number}");

        $this->editor($con)->edit(new ReservaEdicion($number, '2026-03-10', 'Otro'), $this->audit());

        $this->assertSame([['Otro', '1000']], $this->rows($con, 'SELECT concepto, valor FROM tesoreservas'));
    }

    public function test_an_invalid_edit_changes_nothing(): void
    {
        $con = $this->reserveDatabase();
        $active = $this->savedReserve($con, lines: self::LINES);
        $annulled = $this->savedReserve($con, status: 'N');
        $date = '2026-03-10';

        foreach ([
            [new ReservaEdicion($active, $date, 'X', [2 => 80.01]), Reserva::ABOVE_ADDITION],
            [new ReservaEdicion($active, $date, 'X', [1 => 601.0]), Reserva::ABOVE_ADDITION],
            [new ReservaEdicion($active, $date, 'X', [1 => -1.0]), Reserva::NEGATIVE],
            [new ReservaEdicion($active, $date, 'X', [1 => 0.0, 2 => 0.0]), ReservaRecorder::NO_VALUE],
            [new ReservaEdicion($active, $date, 'RECAUDO', [1 => 500.0]), ReservaEditor::NO_CHANGES],
            [new ReservaEdicion($active, '2025-12-31', 'X'), FechaReserva::CLOSED],
            [new ReservaEdicion($annulled, $date, 'X'), ReservaEditor::NOT_ACTIVE],
            [new ReservaEdicion(99, $date, 'X'), 'La reserva 99 no existe.'],
        ] as [$edit, $message]) {
            try {
                $this->editor($con)->edit($edit, $this->audit());
                $this->fail("Se guardó: {$message}");
            } catch (InvalidReserva $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->assertSame([['RECAUDO', '580'], ['RECAUDO', '600']], $this->rows($con, 'SELECT concepto, valor FROM tesoreservas'));
        $this->assertSame([['500'], ['80'], ['600']], $this->rows($con, 'SELECT valor FROM tesoreservas_det ORDER BY id'));
        $this->assertSame([], $this->rows($con, 'SELECT * FROM auditoria'));
    }

    public function test_the_edit_input_is_read_and_checked(): void
    {
        $edit = ReservaEdicion::fromInput(['reserva' => '7', 'fecha' => '2026-04-01', 'concepto' => 'X', 'valores' => '{"3":"10"}']);
        $this->assertSame([7, '2026-04-01', 'X', [3 => 10.0]], [$edit->number, $edit->date, $edit->concept, $edit->values]);

        $this->expectExceptionMessage(Reserva::MISSING_DATA);
        ReservaEdicion::fromInput(['reserva' => '7', 'fecha' => '', 'concepto' => 'X']);
    }

    private function editor(mysqli $con): ReservaEditor
    {
        return new ReservaEditor($con, $this->catalog(), $this->dates($con));
    }
}
