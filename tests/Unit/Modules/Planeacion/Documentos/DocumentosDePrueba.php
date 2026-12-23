<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Documentos;

/**
 * Las filas que devuelven los modelos de solicitud y certificado.
 */
final class DocumentosDePrueba
{
    /**
     * @return array<string, mixed>
     */
    public static function solicitud(string $estado = 'A', int $proyectos = 1, float $futuras = 0): array
    {
        return [
            'id' => 236, 'fecha_solicitud' => '2026-10-01', 'fecha_vencimiento' => '2027-01-29', 'estado' => $estado, 'objeto' => 'SUMINISTRO DE ALIMENTOS',
            'solicita' => 5, 'nombre_solicita' => 'DESARROLLO SOCIAL', 'total' => 77113095, 'numero_vigencia_futura' => '008', 'objeto_vigencia_futura' => 'ADULTO MAYOR',
            'total_vigencia_futura' => $futuras,
            'vigencias_futuras' => [['vigencia' => 2027, 'sector' => '41', 'fuente' => '1.2.4 - SGP', 'proyecto' => '2024506830029', 'valor' => $futuras]],
            'detalle' => array_fill(0, $proyectos, [
                'bpin' => '2024506830029', 'objeto' => 'FORTALECIMIENTO INTEGRAL', 'total_proyecto' => 77113095,
                'sector' => ['codigo' => '41', 'nombre' => 'INCLUSIÓN SOCIAL'], 'programa' => ['codigo' => '4104', 'nombre' => 'Atención integral'],
                'indicadores_seleccionados' => [[
                    'codigo' => '410400800', 'nombre' => 'Adultos mayores atendidos', 'actividades' => [['descripcion' => 'Atender'], ['descripcion' => 'Alimentar']],
                    'metas_seleccionadas' => [[
                        'codigo' => '41.16', 'nombre' => 'Atender 120 adultos', 'cantidad_programada' => 120, 'cantidad' => 45.5,
                        'fuentes_seleccionadas' => [['codigo' => '1.3.3', 'nombre' => 'Estampillas', 'medio_pago' => 'CSF', 'valor' => 77113095]],
                    ]],
                ]],
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function certificado(string $estado = 'CE', int $proyectos = 1): array
    {
        return ['consecutivo' => 277, 'vigencia' => '2026', 'fecha' => '2026-12-16', 'estado' => $estado, 'solicitud' => self::solicitud('A', $proyectos)];
    }
}
