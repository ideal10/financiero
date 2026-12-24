<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Superavit;

use Modules\Tesoreria\Superavit\FechaSuperavit;
use Modules\Tesoreria\Superavit\InvalidSuperavit;
use Modules\Tesoreria\Superavit\Superavit;
use Modules\Tesoreria\Superavit\SuperavitRecorder;
use PHPUnit\Framework\TestCase;
use mysqli;

final class SuperavitRecorderTest extends TestCase
{
    use SurplusTables;

    public function test_it_saves_the_header_one_line_per_income_and_the_audit(): void
    {
        $con = $this->surplusDatabase();

        $number = $this->record($con, new Superavit('2026-03-10', 5, 'Recaudo, acuerdo "3"', [1 => 250.7]));

        $this->assertSame(1, $number);
        // Con centavos: la legacy sumaba solo las partes enteras.
        $this->assertSame([['1', '5', 'Recaudo, acuerdo "3"', '2026-03-10', '2026', '650.7', 'S']], $this->rows($con, 'SELECT * FROM tesosuperavit'));
        $this->assertSame(
            [
                ['1.1.01', '1.2.1', '1', '0', '', '250.7', '16', 'CSF', 'C1'],
                ['1.2.10.02', '1.2.3', '1', '0', '', '400', '16', 'SSF', ''],
            ],
            $this->rows($con, 'SELECT rubro, fuente, vigencia_gasto, clasificacion, clasificador, valor, seccion_presupuestal, medio_pago, clasificador_superavit FROM tesosuperavit_det ORDER BY id'),
        );
        $this->assertSame([['4', '77', '3', 'crear', 'Superavit', '1']], $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo FROM auditoria'));
        $detail = json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true);
        $this->assertContains('Acto administrativo|Acuerdo 3 de 2026', $detail['cabecera']);
        $this->assertContains('Valor|650.70', $detail['cabecera']);
        $this->assertSame(['1.1.01|1.2.1|250.70', '1.2.10.02|1.2.3|400.00'], $detail['detalle']['contenido']);
    }

    public function test_an_agreement_is_collected_in_parts_but_never_twice(): void
    {
        $con = $this->surplusDatabase();
        $this->record($con, new Superavit('2026-03-10', 5, 'Primero', [1 => 250.7, 3 => 0.0]));
        $this->record($con, new Superavit('2026-03-10', 5, 'Lo que falta'));

        $this->assertSame([['1', '250.7'], ['2', '749.3']], $this->rows($con, 'SELECT id, valor FROM tesosuperavit ORDER BY id'));
        $this->assertRefused($con, new Superavit('2026-03-10', 5, 'Otra vez'), SuperavitRecorder::NOTHING_PENDING);
        $this->assertRefused($con, new Superavit('2026-03-10', 5, 'Otra vez', [1 => 1.0]), Superavit::ABOVE_ADDITION);
        $this->assertCount(2, $this->rows($con, 'SELECT id FROM tesosuperavit'));
    }

    public function test_an_invalid_surplus_saves_nothing(): void
    {
        $con = $this->surplusDatabase();
        $con->query("INSERT INTO ccpetacuerdos (id_acuerdo, consecutivo, numero_acuerdo, fecha, vigencia, valoradicion, estado) VALUES (7, 5, 'ANULADO', '2026-02-01', '2026', 1, 'N')");
        $date = '2026-03-10';

        foreach ([
            [new Superavit($date, 5, 'X', [1 => 600.01]), Superavit::ABOVE_ADDITION],
            [new Superavit($date, 5, 'X', [3 => -1.0]), Superavit::NEGATIVE],
            [new Superavit($date, 5, 'X', [1 => 0.0, 3 => 0.0]), SuperavitRecorder::NO_VALUE],
            [new Superavit($date, 6, 'X'), SuperavitRecorder::NOTHING_PENDING],
            [new Superavit($date, 7, 'X'), SuperavitRecorder::NO_AGREEMENT],
            [new Superavit($date, 99, 'X'), SuperavitRecorder::NO_AGREEMENT],
            [new Superavit('2025-12-31', 5, 'X'), FechaSuperavit::CLOSED],
        ] as [$surplus, $message]) {
            $this->assertRefused($con, $surplus, $message);
        }
        $this->assertSame([], $this->rows($con, 'SELECT * FROM tesosuperavit'));
        $this->assertSame([], $this->rows($con, 'SELECT * FROM tesosuperavit_det'));
        $this->assertSame([], $this->rows($con, 'SELECT * FROM auditoria'));
    }

    private function assertRefused(mysqli $con, Superavit $surplus, string $message): void
    {
        try {
            $this->record($con, $surplus);
            $this->fail("Se guardó: {$message}");
        } catch (InvalidSuperavit $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }

    private function record(mysqli $con, Superavit $surplus): int
    {
        return (new SuperavitRecorder($con, $this->catalog(), $this->dates($con)))->record($surplus, $this->audit());
    }
}
