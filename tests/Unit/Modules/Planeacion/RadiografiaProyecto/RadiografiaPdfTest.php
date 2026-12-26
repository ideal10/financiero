<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\RadiografiaProyecto;

use App\Pdf\Issuer;
use Modules\Planeacion\RadiografiaProyecto\DocumentoEjecucion;
use Modules\Planeacion\RadiografiaProyecto\ModificacionRubro;
use Modules\Planeacion\RadiografiaProyecto\Radiografia;
use Modules\Planeacion\RadiografiaProyecto\RadiografiaPdf;
use Modules\Planeacion\RadiografiaProyecto\RadiografiaSearch;
use Modules\Planeacion\RadiografiaProyecto\RadiografiasPdf;
use Modules\Planeacion\RadiografiaProyecto\RubroProyecto;
use Modules\Planeacion\RadiografiaProyecto\SolicitudDelProyecto;
use Modules\Planeacion\SolicitudProyecto\EstadoSolicitud;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;
use Modules\Presupuesto\Modificaciones\TipoModificacion;
use PHPUnit\Framework\TestCase;

final class RadiografiaPdfTest extends TestCase
{
    public function test_imprime_todas_las_secciones(): void
    {
        $rubro = new RubroProyecto('01', '240900100', 'Vias', '1.1', 'Propios', 'CSF', [], 1000.0, new ValoresEjecucion(inicial: 700, reduccion: 50, cdp: 300), certificado: 400.0);
        $proyecto = self::proyecto([$rubro], [
            new SolicitudDelProyecto(312, '2026-01-10', '2026-05-10', 'OBRAS', 'Pavimentar', EstadoSolicitud::Certificada, [$rubro->llave() => 400.0], 15, '2026', '2026-01-12', [9]),
        ], [
            new ModificacionRubro(false, TipoModificacion::Reduccion, false, $rubro->llave(), '240900100', '1.1', 'CSF', 50.0, 4, '104', 'Acuerdo', '2026-04-01', 'F'),
        ]);
        $documentos = [new DocumentoEjecucion(DocumentoEjecucion::RP, '88', '2026', '20/01/2026', 'Contrato', 300.0, 0.0, ['1.1'], ['1', '2', '3', '4', '5', '6'], [])];

        $texto = self::texto(new RadiografiaPdf(new Issuer('Municipio', '1'), $proyecto, self::ficha(), $documentos, printedAt: '26/12/2026 10:00'));

        foreach ([
            'Con diferencias', 'Diferencia', '$1,000.00', '$350.00', '10/01/2026', '15 del 12/01/2026', 'Anulado: 9',
            'En Presupuesto \\(1\\)', '-$50.00', 'RP \\(1\\)', '1, 2, 3, 4 y 2', '30 Km', 'Pintar', '7 del 05/01/2026 por $1,000.00', 'Fecha: 26/12/2026 10:00',
        ] as $esperado) {
            $this->assertStringContainsString($esperado, $texto);
        }
    }

    public function test_uno_sin_banco_ni_datos_dice_que_no_tiene(): void
    {
        $texto = self::texto(new RadiografiaPdf(new Issuer('', ''), self::proyecto([], id: 0), null, []));

        foreach (['No tiene recursos en esta vigencia', 'No tiene modificaciones', 'No tiene solicitudes', 'en el banco de proyectos'] as $esperado) {
            $this->assertStringContainsString($esperado, $texto);
        }
    }

    public function test_el_listado_suma_los_encontrados(): void
    {
        $rubro = static fn (float $valor): RubroProyecto => new RubroProyecto('01', '2409', 'Vias', '1.1', 'Propios', 'CSF', [], $valor, new ValoresEjecucion(inicial: $valor));
        $pdf = (new RadiografiasPdf(new Issuer('Municipio', '1'), RadiografiaSearch::fromInput(['vigencia' => '2026'], '2026'), [self::proyecto([$rubro(1000)]), self::proyecto([$rubro(250.5)])]))->build();
        $pdf->setCompression(false);
        $texto = $pdf->render()->Output('', 'S');

        foreach (['1,250.50', 'Cuadrado', 'TOTAL', '2026'] as $esperado) {
            $this->assertStringContainsString($esperado, $texto);
        }
    }

    private static function texto(RadiografiaPdf $pdf): string
    {
        $pdf->setCompression(false);

        return $pdf->render()->Output('', 'S');
    }

    /**
     * @param  list<RubroProyecto>  $rubros
     * @param  list<SolicitudDelProyecto>  $solicitudes
     * @param  list<ModificacionRubro>  $modificaciones
     */
    private static function proyecto(array $rubros, array $solicitudes = [], array $modificaciones = [], int $id = 5): Radiografia
    {
        return new Radiografia($id, '2024', 'VIAS SEGURAS', '2409 - Vial', $id > 0, $id > 0, '2026', $rubros, $solicitudes, $modificaciones);
    }

    /** @return array<string, mixed> */
    private static function ficha(): array
    {
        return [
            'plan' => 'Plan', 'sector' => '24', 'estado_proyecto' => 'viabilizado', 'dependencia' => '01', 'fecha_registro' => '2026-01-02', 'fecha_actualizacion' => '',
            'inscripciones' => [['numero' => 7, 'fecha' => '2026-01-05', 'vigencia' => '2026', 'valor' => 1000.0, 'vigente' => true]],
            'actividades' => [['indicador' => '240900100', 'descripcion' => 'Pintar']],
            'metas' => [['codigo' => '24.1', 'nombre' => 'Vias', 'indicador' => '240900100', 'nombre_indicador' => 'Vias', 'unidad' => 'Km', 'programada' => 30.0, 'valor' => 1000.0]],
        ];
    }
}
