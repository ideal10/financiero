<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionIngresos;

use Modules\Presupuesto\EjecucionIngresos\FiltrosIngresos;
use Modules\Presupuesto\EjecucionIngresos\InvalidEjecucionIngresos;
use PHPUnit\Framework\TestCase;

/**
 * Los filtros de la ejecución de ingresos, tal como llegan del formulario.
 */
final class FiltrosIngresosTest extends TestCase
{
    public function test_lee_los_filtros_del_formulario(): void
    {
        $filtros = FiltrosIngresos::desde([
            'fecha_inicial' => '2025-01-01',
            'fecha_final' => ' 2025-06-30 ',
            'unidad' => '16',
            'seccion' => '16',
            'medio_pago' => 'csf',
            'vigencia_gasto' => '1',
            'fuentes' => ['1.2.1', '', '1.2.1', '1.3.2'],
            'clasificador' => '7',
            'nivel' => '4',
        ]);

        $this->assertSame([
            'fecha_inicial' => '2025-01-01',
            'fecha_final' => '2025-06-30',
            'unidad' => '16',
            'seccion' => '16',
            'medio_pago' => 'CSF',
            'vigencia_gasto' => '1',
            'fuentes' => ['1.2.1', '1.3.2'],
            'clasificador' => '7',
            'nivel' => '4',
        ], $filtros->toArray());
    }

    /**
     * Las vigencias leídas son los años de las dos fechas, como la legacy.
     */
    public function test_las_vigencias_son_los_anios_de_las_dos_fechas(): void
    {
        $this->assertSame(['2025'], FiltrosIngresos::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31'])->vigencias());
        $this->assertSame(['2024', '2025'], FiltrosIngresos::desde(['fecha_inicial' => '2024-07-01', 'fecha_final' => '2025-06-30'])->vigencias());
    }

    public function test_rechaza_filtros_invalidos_con_sus_mensajes(): void
    {
        try {
            FiltrosIngresos::desde(['fecha_inicial' => '', 'fecha_final' => '2025-13-40', 'medio_pago' => 'XYZ', 'clasificador' => 'a', 'nivel' => '10', 'seccion' => "16'; --", 'fuentes' => ['1.2.1 OR 1']]);
            $this->fail('Debió rechazar los filtros.');
        } catch (InvalidEjecucionIngresos $error) {
            $this->assertSame([
                'fecha_inicial' => ['Escriba la fecha inicial.'],
                'fecha_final' => ['Escriba la fecha final.'],
                'medio_pago' => ['El medio de pago es CSF o SSF.'],
                'clasificador' => ['El clasificador no es válido.'],
                'nivel' => ['El nivel va de 1 a 9.'],
                'seccion' => ['El valor no es válido.'],
                'fuentes' => ['Una de las fuentes no es válida.'],
            ], $error->errors);
        }
    }

    public function test_la_fecha_final_no_puede_ser_anterior(): void
    {
        $this->expectException(InvalidEjecucionIngresos::class);

        FiltrosIngresos::desde(['fecha_inicial' => '2025-06-30', 'fecha_final' => '2025-01-01']);
    }
}
