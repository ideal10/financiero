<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Superavit;

use Modules\Tesoreria\Superavit\InvalidSuperavit;
use Modules\Tesoreria\Superavit\Superavit;
use Modules\Tesoreria\Superavit\SuperavitCatalog;
use Modules\Tesoreria\Superavit\SuperavitRecorder;
use mysqli;
use PHPUnit\Framework\TestCase;

final class SuperavitRecorderTest extends TestCase
{
    use SurplusTables;

    public function test_it_saves_the_header_one_line_per_income_addition_and_the_audit(): void
    {
        $con = $this->surplusDatabase();
        $this->savedSurplus($con);

        $number = $this->record($con, new Superavit('2026-03-10', '2026', 5, 'Recaudo, acuerdo "3"', [1 => 250.7]));

        $this->assertSame(2, $number);
        // The total adds the whole parts, as parseInt() did: 250 + 400.
        $this->assertSame([['2', '5', 'Recaudo, acuerdo "3"', '2026-03-10', '2026', '650', 'S']], $this->rows($con, 'SELECT * FROM tesosuperavit WHERE id = 2'));
        $this->assertSame(
            [
                ['1.1.01', '1.2.1', '1', '0', '', '250.7', '16', 'CSF', 'C1'],
                ['1.1.02', '1.2.3', '1', '0', '', '400', '16', 'SSF', ''],
            ],
            $this->rows($con, 'SELECT rubro, fuente, vigencia_gasto, clasificacion, clasificador, valor, seccion_presupuestal, medio_pago, clasificador_superavit FROM tesosuperavit_det WHERE id_tesosuperavit = 2 ORDER BY id'),
        );
        $audit = $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo FROM auditoria');
        $this->assertSame([['4', '77', '3', 'crear', 'Superavit', '2']], $audit);
        $detail = json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true);
        $this->assertContains('Valor|650.00', $detail['cabecera']);
        $this->assertSame(['1.1.01|1.2.1|250.70', '1.1.02|1.2.3|400.00'], $detail['detalle']['contenido']);
    }

    public function test_an_agreement_may_be_collected_again_and_one_without_lines_saves_zero(): void
    {
        $con = $this->surplusDatabase();

        $this->record($con, new Superavit('2026-03-10', '2026', 5, 'Primero'));
        $this->record($con, new Superavit('2026-03-10', '2026', 5, 'Segundo'));
        $this->record($con, new Superavit('2026-03-10', '2024', 5, 'Sin ingresos'));

        $this->assertSame([['1', '1000'], ['2', '1000'], ['3', '0']], $this->rows($con, 'SELECT id, valor FROM tesosuperavit ORDER BY id'));
        $this->assertSame([], $this->rows($con, 'SELECT * FROM tesosuperavit_det WHERE id_tesosuperavit = 3'));
    }

    public function test_a_value_out_of_range_or_an_agreement_without_addition_saves_nothing(): void
    {
        $con = $this->surplusDatabase();

        foreach ([
            [new Superavit('2026-03-10', '2026', 5, 'X', [1 => 601.0]), Superavit::ABOVE_ADDITION],
            [new Superavit('2026-03-10', '2026', 5, 'X', [3 => -1.0]), Superavit::NEGATIVE],
            [new Superavit('2026-03-10', '2026', 6, 'X'), SuperavitRecorder::NO_AGREEMENT],
            [new Superavit('2026-03-10', '2026', 99, 'X'), SuperavitRecorder::NO_AGREEMENT],
        ] as [$surplus, $message]) {
            try {
                $this->record($con, $surplus);
                $this->fail('Se guardó un superávit inválido');
            } catch (InvalidSuperavit $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }

        $this->assertSame([], $this->rows($con, 'SELECT * FROM tesosuperavit'));
        $this->assertSame([], $this->rows($con, 'SELECT * FROM auditoria'));
    }

    private function record(mysqli $con, Superavit $surplus): int
    {
        return (new SuperavitRecorder($con, new SuperavitCatalog($this->throwawayConnection())))->record($surplus, $this->audit());
    }
}
