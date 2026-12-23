<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos;

use Modules\Tesoreria\OtrosTributos\Ingreso;
use Modules\Tesoreria\OtrosTributos\IngresoDiagnostico;
use PHPUnit\Framework\TestCase;

final class IngresoTest extends TestCase
{
    public function test_muestra_los_datos_del_ingreso_y_sus_anomalias_con_su_tipo(): void
    {
        $row = Ingreso::fromRow(self::row('S', 'M', 2, 2, 'sgp'), [self::line('13', '1.1.02')], ['13' => 'DONACIONES'], new IngresoDiagnostico('57', 'CONVENIOS', ['Falta A.'], ['Revise B.'], ['Falta A.' => 'Sin A']));

        $this->assertSame([
            'code' => '57',
            'name' => 'CONVENIOS',
            'active' => true,
            'type_label' => 'Simple',
            'income_type' => 'SGP',
            'owner' => 'Propio',
            'destination' => 'Municipal',
            'affects_budget' => 'Sí',
            'concepts' => ['13 - DONACIONES'],
            'accounts' => ['1.1.02'],
            'anomalies' => [['type' => 'Sin A', 'message' => 'Falta A.', 'error' => true], ['type' => 'Revise B.', 'message' => 'Revise B.', 'error' => false]],
        ], $row->toArray());
    }

    public function test_un_compuesto_muestra_los_conceptos_y_cuentas_de_todas_sus_lineas_sin_repetir(): void
    {
        $row = Ingreso::fromRow(self::row('C', '', 1, 1), [self::line('13', '1.1.02'), self::line('99', ''), self::line('13', '1.1.03')], ['13' => 'DONACIONES']);

        $this->assertSame(['Compuesto', 'De terceros', 'Otros', 'No'], [$row->typeLabel(), $row->owner, $row->destination, $row->affectsBudget]);
        $this->assertSame([['13 - DONACIONES', '99'], ['1.1.02', '1.1.03']], [$row->concepts, $row->accounts]);
    }

    public function test_lo_que_no_esta_definido_se_dice(): void
    {
        $row = Ingreso::fromRow(self::row('S', '1', null, 0), [], []);

        $this->assertSame(['Sin definir', '', 'Sin definir', [], []], [$row->owner, $row->destination, $row->affectsBudget, $row->concepts, $row->accounts]);
    }

    private static function row(string $type, string $destination, ?int $thirdParty, ?int $affectsBudget, string $incomeType = 'normal'): object
    {
        return (object) ['codigo' => '57', 'nombre' => 'CONVENIOS', 'tipo' => $type, 'estado' => 'S', 'terceros' => $destination, 'tipoIngreso' => $incomeType, 'is_tercero' => $thirdParty, 'is_cuenta' => $affectsBudget];
    }

    private static function line(string $concept, string $account): object
    {
        return (object) ['concepto' => $concept, 'cuentapres' => $account];
    }
}
