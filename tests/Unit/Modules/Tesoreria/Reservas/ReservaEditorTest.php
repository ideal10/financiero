<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Reservas;

use Modules\Tesoreria\Reservas\InvalidReserva;
use Modules\Tesoreria\Reservas\Reserva;
use Modules\Tesoreria\Reservas\ReservaEdicion;
use Modules\Tesoreria\Reservas\ReservaEditor;
use PHPUnit\Framework\TestCase;

final class ReservaEditorTest extends TestCase
{
    use ReserveTables;

    public function test_the_ceiling_is_what_the_agreement_added_for_the_line_or_its_value(): void
    {
        $con = $this->reserveDatabase();
        $number = $this->savedReserve($con, lines: [['1.1.01', '1.2.1', 500.0], ['1.7', '1.2.1', 80.0]]);

        $this->assertSame([1 => 600.0, 2 => 80.0], (new ReservaEditor($con))->ceilings($number));
    }

    public function test_it_edits_date_concept_and_values_and_audits_the_changes(): void
    {
        $con = $this->reserveDatabase();
        $number = $this->savedReserve($con, lines: [['1.1.01', '1.2.1', 500.0], ['1.7', '1.2.1', 80.0]]);

        (new ReservaEditor($con))->edit(new ReservaEdicion($number, '2026-04-01', 'Nuevo concepto', [1 => 599.9]), $this->audit());

        $this->assertSame([['2026-04-01', 'Nuevo concepto', '679']], $this->rows($con, 'SELECT fecha, concepto, valor FROM tesoreservas'));
        $this->assertSame([['599.9'], ['80']], $this->rows($con, 'SELECT valor FROM tesoreservas_det ORDER BY id'));
        $this->assertSame([['editar', (string) $number]], $this->rows($con, 'SELECT accion, consecutivo FROM auditoria'));
        $detail = json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true);
        $this->assertContains('Concepto|RECAUDO → Nuevo concepto', $detail['cabecera']);
        $this->assertContains('Valor|580.00 → 679.00', $detail['cabecera']);
        $this->assertSame(['Eliminada|1.1.01|1.2.1|500.00', 'Agregada|1.1.01|1.2.1|599.90'], $detail['detalle']['contenido']);
    }

    public function test_saving_without_changes_says_so_in_the_audit(): void
    {
        $con = $this->reserveDatabase();
        $number = $this->savedReserve($con);

        (new ReservaEditor($con))->edit(new ReservaEdicion($number, '2026-03-10', 'RECAUDO'), $this->audit());

        $detail = json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true);
        $this->assertContains('Cambios|Ninguno', $detail['cabecera']);
    }

    public function test_a_value_above_the_ceiling_or_an_annulled_collection_is_refused(): void
    {
        $con = $this->reserveDatabase();
        $active = $this->savedReserve($con, lines: [['1.1.01', '1.2.1', 500.0], ['1.7', '1.2.1', 80.0]]);
        $annulled = $this->savedReserve($con, status: 'N');

        foreach ([
            [new ReservaEdicion($active, '2026-04-01', 'X', [2 => 81.0]), Reserva::ABOVE_ADDITION],
            [new ReservaEdicion($active, '2026-04-01', 'X', [1 => 601.0]), Reserva::ABOVE_ADDITION],
            [new ReservaEdicion($annulled, '2026-04-01', 'X'), ReservaEditor::NOT_ACTIVE],
            [new ReservaEdicion(99, '2026-04-01', 'X'), 'La reserva 99 no existe.'],
        ] as [$edit, $message]) {
            try {
                (new ReservaEditor($con))->edit($edit, $this->audit());
                $this->fail('Se editó una reserva inválida');
            } catch (InvalidReserva $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->assertSame([['RECAUDO'], ['RECAUDO']], $this->rows($con, 'SELECT concepto FROM tesoreservas'));
        $this->assertSame([], $this->rows($con, 'SELECT * FROM auditoria'));
    }

    public function test_the_edit_input_is_read_and_checked(): void
    {
        $edit = ReservaEdicion::fromInput(['reserva' => '7', 'fecha' => '2026-04-01', 'concepto' => 'X', 'valores' => '{"3":"10"}']);

        $this->assertSame([7, '2026-04-01', 'X', [3 => 10.0]], [$edit->number, $edit->date, $edit->concept, $edit->values]);
        $this->expectExceptionMessage(Reserva::MISSING_DATA);
        ReservaEdicion::fromInput(['reserva' => '7', 'fecha' => '', 'concepto' => 'X']);
    }
}
