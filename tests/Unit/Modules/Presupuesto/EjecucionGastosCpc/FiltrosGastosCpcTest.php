<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosCpc;

use Modules\Presupuesto\EjecucionGastos\InvalidEjecucionGastos;
use Modules\Presupuesto\EjecucionGastosCpc\FiltrosGastosCpc;
use PHPUnit\Framework\TestCase;

/**
 * Los filtros de la ejecución de gastos por CPC, tal como llegan del formulario.
 */
final class FiltrosGastosCpcTest extends TestCase
{
    public function test_lee_los_filtros_del_formulario(): void
    {
        $filtros = FiltrosGastosCpc::desde([
            'fecha_inicial' => '2025-01-01',
            'fecha_final' => '31/12/2025',
            'unidad' => '16',
            'seccion' => '16',
            'medio_pago' => 'csf',
            'vigencia_gasto' => '1',
            'fuentes' => ['1.2.1', '', '1.2.1', '1.3.2'],
            'solo_bienes_servicios' => 'true',
        ]);

        $this->assertSame([
            'fecha_inicial' => '2025-01-01',
            'fecha_final' => '2025-12-31',
            'unidad' => '16',
            'seccion' => '16',
            'medio_pago' => 'CSF',
            'vigencia_gasto' => '1',
            'fuentes' => ['1.2.1', '1.3.2'],
            'solo_bienes_servicios' => true,
            'clasificador' => '',
        ], $filtros->toArray());
        $this->assertFalse(FiltrosGastosCpc::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31', 'solo_bienes_servicios' => 'false'])->soloBienesYServicios);
    }

    /**
     * Las vigencias leídas son los años de las dos fechas, como la legacy.
     */
    public function test_las_vigencias_son_los_anios_de_las_dos_fechas(): void
    {
        $this->assertSame(['2024', '2025'], FiltrosGastosCpc::desde(['fecha_inicial' => '2024-07-01', 'fecha_final' => '2025-06-30'])->vigencias());
    }

    public function test_rechaza_filtros_invalidos_con_sus_mensajes(): void
    {
        try {
            FiltrosGastosCpc::desde(['fecha_inicial' => '', 'fecha_final' => '2025-13-40', 'medio_pago' => 'XYZ', 'seccion' => "16'; --", 'fuentes' => ['1.2.1 OR 1']]);
            $this->fail('Debió rechazar los filtros.');
        } catch (InvalidEjecucionGastos $error) {
            $this->assertSame([
                'fecha_inicial' => ['Escriba la fecha inicial.'],
                'fecha_final' => ['Escriba la fecha final.'],
                'medio_pago' => ['El medio de pago es CSF o SSF.'],
                'seccion' => ['El valor no es válido.'],
                'fuentes' => ['Una de las fuentes no es válida.'],
            ], $error->errors);
        }
    }

    public function test_la_fecha_final_no_puede_ser_anterior(): void
    {
        $this->expectException(InvalidEjecucionGastos::class);

        FiltrosGastosCpc::desde(['fecha_inicial' => '2025-06-30', 'fecha_final' => '2025-01-01']);
    }

    public function test_el_clasificador_es_un_numero(): void
    {
        $rango = ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31'];
        $this->assertSame('7', FiltrosGastosCpc::desde($rango + ['clasificador' => ' 7 '])->clasificador);

        try {
            FiltrosGastosCpc::desde($rango + ['clasificador' => '7 OR 1']);
            $this->fail('Se aceptó un clasificador que no es un número.');
        } catch (InvalidEjecucionGastos $error) {
            $this->assertArrayHasKey('clasificador', $error->errors);
        }
    }
}
