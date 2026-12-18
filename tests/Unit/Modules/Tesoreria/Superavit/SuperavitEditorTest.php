<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Superavit;

use Modules\Tesoreria\Superavit\InvalidSuperavit;
use Modules\Tesoreria\Superavit\Superavit;
use Modules\Tesoreria\Superavit\SuperavitEdicion;
use Modules\Tesoreria\Superavit\SuperavitEditor;
use PHPUnit\Framework\TestCase;

final class SuperavitEditorTest extends TestCase
{
    use SurplusTables;

    public function test_the_ceiling_is_what_the_agreement_added_for_the_line_or_its_value(): void
    {
        $con = $this->surplusDatabase();
        $number = $this->savedSurplus($con, lines: [['1.1.01', '1.2.1', 500.0], ['1.7', '1.2.1', 80.0]]);

        $this->assertSame([1 => 600.0, 2 => 80.0], (new SuperavitEditor($con))->ceilings($number));
    }

    public function test_it_edits_date_concept_and_values_and_audits_the_changes(): void
    {
        $con = $this->surplusDatabase();
        $number = $this->savedSurplus($con, lines: [['1.1.01', '1.2.1', 500.0], ['1.7', '1.2.1', 80.0]]);

        (new SuperavitEditor($con))->edit(new SuperavitEdicion($number, '2026-04-01', 'Nuevo concepto', [1 => 599.9]), $this->audit());

        $this->assertSame([['2026-04-01', 'Nuevo concepto', '679']], $this->rows($con, 'SELECT fecha, concepto, valor FROM tesosuperavit'));
        $this->assertSame([['599.9'], ['80']], $this->rows($con, 'SELECT valor FROM tesosuperavit_det ORDER BY id'));
        $this->assertSame([['editar', (string) $number]], $this->rows($con, 'SELECT accion, consecutivo FROM auditoria'));
        $detail = json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true);
        $this->assertSame(['1.1.01|1.2.1|500.00|599.90'], $detail['detalle']['contenido']);
        $this->assertContains('Concepto|RECAUDO → Nuevo concepto', $detail['cabecera']);
    }

    public function test_a_value_above_the_ceiling_or_an_annulled_surplus_is_refused(): void
    {
        $con = $this->surplusDatabase();
        $active = $this->savedSurplus($con, lines: [['1.1.01', '1.2.1', 500.0], ['1.7', '1.2.1', 80.0]]);
        $annulled = $this->savedSurplus($con, status: 'N');

        foreach ([
            [new SuperavitEdicion($active, '2026-04-01', 'X', [2 => 81.0]), Superavit::ABOVE_ADDITION],
            [new SuperavitEdicion($active, '2026-04-01', 'X', [1 => 601.0]), Superavit::ABOVE_ADDITION],
            [new SuperavitEdicion($annulled, '2026-04-01', 'X'), SuperavitEditor::NOT_ACTIVE],
            [new SuperavitEdicion(99, '2026-04-01', 'X'), 'El superávit 99 no existe.'],
        ] as [$edit, $message]) {
            try {
                (new SuperavitEditor($con))->edit($edit, $this->audit());
                $this->fail('Se editó un superávit inválido');
            } catch (InvalidSuperavit $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->assertSame([['RECAUDO'], ['RECAUDO']], $this->rows($con, 'SELECT concepto FROM tesosuperavit'));
        $this->assertSame([], $this->rows($con, 'SELECT * FROM auditoria'));
    }

    public function test_the_edit_input_is_read_and_checked(): void
    {
        $edit = SuperavitEdicion::fromInput(['superavit' => '7', 'fecha' => '2026-04-01', 'concepto' => 'X', 'valores' => '{"3":"10"}']);

        $this->assertSame([7, '2026-04-01', 'X', [3 => 10.0]], [$edit->number, $edit->date, $edit->concept, $edit->values]);
        $this->expectExceptionMessage(Superavit::MISSING_DATA);
        SuperavitEdicion::fromInput(['superavit' => '7', 'fecha' => '', 'concepto' => 'X']);
    }
}
