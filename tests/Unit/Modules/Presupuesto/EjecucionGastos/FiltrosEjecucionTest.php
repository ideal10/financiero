<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastos;

use Modules\Presupuesto\EjecucionGastos\FiltrosEjecucion;
use Modules\Presupuesto\EjecucionGastos\InvalidEjecucionGastos;
use PHPUnit\Framework\TestCase;

/**
 * Los filtros del formulario de la ejecución de gastos.
 */
final class FiltrosEjecucionTest extends TestCase
{
    public function test_lee_los_filtros_del_formulario(): void
    {
        $filtros = FiltrosEjecucion::desde([
            'fecha_inicial' => '01/02/2025',
            'fecha_final' => '2025-06-30',
            'unidad' => '16',
            'seccion' => '21',
            'medio_pago' => 'ssf',
            'vigencia_gasto' => '1',
            'tipo_gasto' => '2.3',
            'fuentes' => ['1.2.1.0.00', '', '1.2.1.0.00', '1.3.3.1.00'],
            'clasificador' => '4',
        ]);

        $this->assertSame([
            'fecha_inicial' => '2025-02-01',
            'fecha_final' => '2025-06-30',
            'unidad' => '16',
            'seccion' => '21',
            'medio_pago' => 'SSF',
            'vigencia_gasto' => '1',
            'tipo_gasto' => '2.3',
            'fuentes' => ['1.2.1.0.00', '1.3.3.1.00'],
            'clasificador' => '4',
        ], $filtros->toArray());
        $this->assertSame(['2025'], $filtros->vigencias());
    }

    /**
     * Como vigencia_ini y vigencia_fin de la legacy: un rango que cruza el año lee las dos vigencias.
     */
    public function test_un_rango_entre_dos_anios_lee_las_dos_vigencias(): void
    {
        $filtros = FiltrosEjecucion::desde(['fecha_inicial' => '2025-12-01', 'fecha_final' => '2026-01-31']);

        $this->assertSame(['2025', '2026'], $filtros->vigencias());
    }

    public function test_el_tipo_de_gasto_decide_si_entra_la_inversion(): void
    {
        $filtros = fn (string $tipo): FiltrosEjecucion => new FiltrosEjecucion('2025-01-01', '2025-12-31', tipoGasto: $tipo);

        $this->assertTrue($filtros('')->incluyeInversion());
        $this->assertTrue($filtros('2')->incluyeInversion());
        $this->assertTrue($filtros('2.3')->incluyeInversion());
        $this->assertFalse($filtros('2.1')->incluyeInversion());
        $this->assertFalse($filtros('2.2')->incluyeInversion());
    }

    public function test_rechaza_fechas_y_valores_que_no_sirven(): void
    {
        try {
            FiltrosEjecucion::desde([
                'fecha_inicial' => '2025-06-30',
                'fecha_final' => '2025-01-01',
                'medio_pago' => 'XX',
                'tipo_gasto' => "2.1' OR 1=1",
                'clasificador' => 'a',
                'seccion' => 'x y',
                'fuentes' => ["1.2'"],
            ]);
            $this->fail('Debía rechazar los filtros.');
        } catch (InvalidEjecucionGastos $error) {
            $this->assertSame(['fecha_final', 'medio_pago', 'tipo_gasto', 'clasificador', 'seccion', 'fuentes'], array_keys($error->errors));
        }

        try {
            FiltrosEjecucion::desde(['fecha_inicial' => '31/02/2025', 'fecha_final' => '']);
            $this->fail('Debía pedir las fechas.');
        } catch (InvalidEjecucionGastos $error) {
            $this->assertSame(['fecha_inicial', 'fecha_final'], array_keys($error->errors));
        }
    }
}
