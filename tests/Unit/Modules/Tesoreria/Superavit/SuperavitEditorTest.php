<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Superavit;

use Modules\Tesoreria\Superavit\FechaSuperavit;
use Modules\Tesoreria\Superavit\InvalidSuperavit;
use Modules\Tesoreria\Superavit\Superavit;
use Modules\Tesoreria\Superavit\SuperavitEdicion;
use Modules\Tesoreria\Superavit\SuperavitEditor;
use Modules\Tesoreria\Superavit\SuperavitRecorder;
use PHPUnit\Framework\TestCase;
use mysqli;

final class SuperavitEditorTest extends TestCase
{
    use SurplusTables;

    private const array LINES = [['1.1.01', '1.2.1', 500.0], ['1.7', '1.2.1', 80.0]];

    public function test_the_ceiling_is_what_others_have_not_collected_or_the_current_value(): void
    {
        $con = $this->surplusDatabase();
        $number = $this->savedSurplus($con, lines: self::LINES);
        $this->assertSame([1 => 600.0, 2 => 80.0], $this->editor($con)->ceilings($number));

        $this->savedSurplus($con, lines: [['1.1.01', '1.2.1', 70.0]]);
        $this->assertSame([1 => 530.0, 2 => 80.0], $this->editor($con)->ceilings($number));
    }

    public function test_it_edits_date_concept_and_values_and_audits_the_changes(): void
    {
        $con = $this->surplusDatabase();
        $number = $this->savedSurplus($con, lines: self::LINES);

        $this->editor($con)->edit(new SuperavitEdicion($number, '2026-04-01', 'Nuevo concepto', [1 => 599.9]), $this->audit());

        $this->assertSame([['2026-04-01', 'Nuevo concepto', '679.9']], $this->rows($con, 'SELECT fecha, concepto, valor FROM tesosuperavit'));
        $this->assertSame([['599.9'], ['80']], $this->rows($con, 'SELECT valor FROM tesosuperavit_det ORDER BY id'));
        $detail = json_decode($this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'editar'")[0][0], true);
        $this->assertContains('Concepto|RECAUDO → Nuevo concepto', $detail['cabecera']);
        $this->assertContains('Valor|580.00 → 679.90', $detail['cabecera']);
        $this->assertSame(['Eliminada|1.1.01|1.2.1|500.00', 'Agregada|1.1.01|1.2.1|599.90'], $detail['detalle']['contenido']);
    }

    public function test_an_old_one_whose_total_is_not_its_lines_keeps_it_when_only_the_concept_changes(): void
    {
        $con = $this->surplusDatabase();
        $number = $this->savedSurplus($con, lines: []);
        $con->query("UPDATE tesosuperavit SET valor = 1000 WHERE id = {$number}");

        $this->editor($con)->edit(new SuperavitEdicion($number, '2026-03-10', 'Otro'), $this->audit());

        $this->assertSame([['Otro', '1000']], $this->rows($con, 'SELECT concepto, valor FROM tesosuperavit'));
    }

    public function test_an_invalid_edit_changes_nothing(): void
    {
        $con = $this->surplusDatabase();
        $active = $this->savedSurplus($con, lines: self::LINES);
        $annulled = $this->savedSurplus($con, status: 'N');
        $date = '2026-03-10';

        foreach ([
            [new SuperavitEdicion($active, $date, 'X', [2 => 80.01]), Superavit::ABOVE_ADDITION],
            [new SuperavitEdicion($active, $date, 'X', [1 => 601.0]), Superavit::ABOVE_ADDITION],
            [new SuperavitEdicion($active, $date, 'X', [1 => -1.0]), Superavit::NEGATIVE],
            [new SuperavitEdicion($active, $date, 'X', [1 => 0.0, 2 => 0.0]), SuperavitRecorder::NO_VALUE],
            [new SuperavitEdicion($active, $date, 'RECAUDO', [1 => 500.0]), SuperavitEditor::NO_CHANGES],
            [new SuperavitEdicion($active, '2025-12-31', 'X'), FechaSuperavit::CLOSED],
            [new SuperavitEdicion($annulled, $date, 'X'), SuperavitEditor::NOT_ACTIVE],
            [new SuperavitEdicion(99, $date, 'X'), 'El superávit 99 no existe.'],
        ] as [$edit, $message]) {
            try {
                $this->editor($con)->edit($edit, $this->audit());
                $this->fail("Se guardó: {$message}");
            } catch (InvalidSuperavit $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->assertSame([['RECAUDO', '580'], ['RECAUDO', '600']], $this->rows($con, 'SELECT concepto, valor FROM tesosuperavit'));
        $this->assertSame([['500'], ['80'], ['600']], $this->rows($con, 'SELECT valor FROM tesosuperavit_det ORDER BY id'));
        $this->assertSame([], $this->rows($con, 'SELECT * FROM auditoria'));
    }

    public function test_the_edit_input_is_read_and_checked(): void
    {
        $edit = SuperavitEdicion::fromInput(['superavit' => '7', 'fecha' => '2026-04-01', 'concepto' => 'X', 'valores' => '{"3":"10"}']);
        $this->assertSame([7, '2026-04-01', 'X', [3 => 10.0]], [$edit->number, $edit->date, $edit->concept, $edit->values]);

        $this->expectExceptionMessage(Superavit::MISSING_DATA);
        SuperavitEdicion::fromInput(['superavit' => '7', 'fecha' => '', 'concepto' => 'X']);
    }

    private function editor(mysqli $con): SuperavitEditor
    {
        return new SuperavitEditor($con, $this->catalog(), $this->dates($con));
    }
}
