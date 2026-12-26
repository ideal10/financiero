<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\RadiografiaProyecto;

use App\Pdf\Issuer;
use Modules\Planeacion\RadiografiaProyecto\DocumentoEjecucion;
use Modules\Planeacion\RadiografiaProyecto\DocumentosEjecucionQuery;
use Modules\Planeacion\RadiografiaProyecto\Enlace;
use Modules\Planeacion\RadiografiaProyecto\EstadoCuadre;
use Modules\Planeacion\RadiografiaProyecto\Hallazgo;
use Modules\Planeacion\RadiografiaProyecto\ModificacionRubro;
use Modules\Planeacion\RadiografiaProyecto\Radiografia;
use Modules\Planeacion\RadiografiaProyecto\RadiografiaSearch;
use Modules\Planeacion\RadiografiaProyecto\RadiografiaSpreadsheet;
use Modules\Planeacion\RadiografiaProyecto\RadiografiasSpreadsheet;
use Modules\Planeacion\RadiografiaProyecto\RubroProyecto;
use Modules\Planeacion\RadiografiaProyecto\SolicitudDelProyecto;
use Modules\Planeacion\SolicitudProyecto\EstadoSolicitud;
use Modules\Presupuesto\AuxiliarComprobantes\Comprobante;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;
use Modules\Presupuesto\Modificaciones\TipoModificacion;
use PHPUnit\Framework\TestCase;

final class DiagnosticoTest extends TestCase
{
    public function test_un_proyecto_cuadrado_no_tiene_hallazgos(): void
    {
        $proyecto = self::proyecto([self::rubro(1000, new ValoresEjecucion(inicial: 1000, cdp: 300, rp: 300, cxp: 200, egreso: 200), certificado: 400)]);

        $this->assertSame([], $proyecto->hallazgos());
        $this->assertSame(EstadoCuadre::Cuadrado, EstadoCuadre::de([]));
        $this->assertSame(600.0, $proyecto->disponible());
    }

    public function test_dice_cual_modificacion_de_presupuesto_no_llego_al_banco(): void
    {
        $rubro = self::rubro(1000, new ValoresEjecucion(inicial: 1000, adicion: 250));

        $hallazgo = $this->unico(self::proyecto([$rubro], modificaciones: [self::modificacion($rubro, TipoModificacion::Adicion, 250, acto: 9)]));

        $this->assertSame([Hallazgo::AVISO, 'Presupuesto tiene más que el banco', 250.0], [$hallazgo->nivel, $hallazgo->titulo, $hallazgo->valor]);
        $this->assertStringContainsString('Coincide con la adición del acto 109 de Presupuesto (01/04/2026)', $hallazgo->porque);
        $this->assertSame(['planeacion/procesos/banco-proyectos/ver/5', 'presupuesto/procesos/modificacion-programacion-presupuestal/ver/1/9', 'presupuesto/procesos/modificacion-programacion-presupuestal/crear'], array_column($hallazgo->enlaces, 'ruta'));
    }

    public function test_sin_una_modificacion_que_lo_explique_lo_dice(): void
    {
        $hallazgo = $this->unico(self::proyecto([self::rubro(1000, new ValoresEjecucion(inicial: 900))]));

        $this->assertSame('El banco tiene más que Presupuesto', $hallazgo->titulo);
        $this->assertStringContainsString('Ninguna modificación de Presupuesto vale eso', $hallazgo->porque);
    }

    public function test_reconoce_la_misma_plata_con_otra_fuente(): void
    {
        $hallazgo = $this->unico(self::proyecto([self::rubro(700, new ValoresEjecucion()), self::rubro(null, new ValoresEjecucion(inicial: 700), fuente: '1.9')]));

        $this->assertSame('La fuente del banco no es la de Presupuesto', $hallazgo->titulo);
        $this->assertStringContainsString('1.1 (CSF) en el banco, 1.9 (CSF) en Presupuesto', $hallazgo->rubro);
    }

    public function test_un_recurso_que_solo_esta_en_un_lado(): void
    {
        $titulos = array_column(self::proyecto([self::rubro(700, new ValoresEjecucion()), self::rubro(null, new ValoresEjecucion(inicial: 300), fuente: '1.9')])->hallazgos(), 'titulo');

        $this->assertSame(['El recurso está en el banco y Presupuesto no tiene nada', 'El recurso está en Presupuesto y no en el banco'], $titulos);
    }

    public function test_uno_sin_banco_dice_solo_eso_y_no_una_diferencia_por_recurso(): void
    {
        $hallazgo = $this->unico(self::proyecto([self::rubro(null, new ValoresEjecucion(inicial: 700))], id: 0));

        $this->assertSame([Hallazgo::ERROR, 700.0], [$hallazgo->nivel, $hallazgo->valor]);
        $this->assertStringContainsString('no está en el banco', $hallazgo->titulo);
    }

    public function test_los_que_se_pasan_salen_primero_con_sus_certificados(): void
    {
        $rubro = self::rubro(900, new ValoresEjecucion(inicial: 500, cdp: 600), certificado: 550);
        $solicitud = new SolicitudDelProyecto(3, '2026-01-01', '2026-05-01', 'Obras', 'X', EstadoSolicitud::Certificada, [$rubro->llave() => 550.0], 12, '2026');

        $hallazgos = self::proyecto([$rubro], [$solicitud])->hallazgos();

        $this->assertSame(
            [['Se certificó más que el presupuesto', 50.0], ['Los CDP superan el presupuesto', 100.0], ['El banco tiene más que Presupuesto', 400.0], ['Hay CDP sin certificado de proyecto', 50.0]],
            array_map(static fn (Hallazgo $hallazgo): array => [$hallazgo->titulo, $hallazgo->valor], $hallazgos),
        );
        $this->assertContains('planeacion/procesos/certificado-proyecto/ver/12/2026', array_column($hallazgos[0]->enlaces, 'ruta'));
        $this->assertSame(EstadoCuadre::Problemas, EstadoCuadre::de($hallazgos));
    }

    public function test_una_modificacion_de_planeacion_que_presupuesto_no_tiene(): void
    {
        $titulo = fn (float $banco): string => $this->unico(self::proyecto([self::rubro($banco, new ValoresEjecucion(inicial: 1000), porIncorporar: 200)]))->titulo;

        $this->assertSame('Presupuesto no ha registrado una modificación de Planeación', $titulo(1000));
        $this->assertSame('El banco ya tiene la modificación y Presupuesto todavía no', $titulo(1200));
    }

    public function test_el_mismo_acto_con_otro_valor_en_presupuesto(): void
    {
        $rubro = self::rubro(1000, new ValoresEjecucion(inicial: 1000));
        $pares = static fn (float $enPresupuesto): array => [
            self::modificacion($rubro, TipoModificacion::Traslado, 500, acto: 1, planeacion: true),
            self::modificacion($rubro, TipoModificacion::Traslado, $enPresupuesto, acto: 9, actoPlaneacion: 1),
        ];

        $hallazgo = $this->unico(self::proyecto([$rubro], modificaciones: $pares(800)));

        $this->assertSame(['La modificación tiene otro valor en Presupuesto', 300.0], [$hallazgo->titulo, $hallazgo->valor]);
        $this->assertSame([], self::proyecto([$rubro], modificaciones: $pares(500))->hallazgos());
    }

    public function test_las_solicitudes_sin_certificar_son_pendientes_y_no_descuadran(): void
    {
        $solicitud = static fn (int $numero, EstadoSolicitud $estado): SolicitudDelProyecto => new SolicitudDelProyecto($numero, '2026-01-01', '2026-05-01', 'Obras', 'X', $estado, ['x' => 10.0]);

        $hallazgos = self::proyecto([], [$solicitud(1, EstadoSolicitud::Pendiente), $solicitud(2, EstadoSolicitud::Vencida), $solicitud(3, EstadoSolicitud::Anulada)])->hallazgos();

        $this->assertSame(['La solicitud 1 está por certificar', 'La solicitud 2 venció sin certificarse'], array_column($hallazgos, 'titulo'));
        $this->assertSame('planeacion/procesos/certificado-proyecto/crear?solicitud=1', $hallazgos[0]->enlaces[0]->ruta);
        $this->assertSame(EstadoCuadre::Cuadrado, EstadoCuadre::de($hallazgos));
    }

    public function test_los_filtros_del_listado(): void
    {
        $proyecto = self::proyecto([self::rubro(1000, new ValoresEjecucion(inicial: 1000))]);
        $cumple = static fn (array $filtros): bool => RadiografiaSearch::fromInput($filtros, '2026')->matches($proyecto);

        $this->assertTrue($cumple(['texto' => 'SEGURAS vias']));
        $this->assertTrue($cumple(['fuente' => '1.1', 'programa' => '2409']));
        $this->assertTrue($cumple(['fuente' => ['1.2', '1.1'], 'programa' => ['3301', '2409']]));
        $this->assertFalse($cumple(['texto' => 'vias acueducto']));
        $this->assertFalse($cumple(['fuente' => '1.2']));
        $this->assertFalse($cumple(['fuente' => ['1.1'], 'programa' => ['3301', '4001']]));
        $this->assertSame('Vigencia: 2026   ·   Programa: 2409, 3301   ·   Fuente: 1.1', RadiografiaSearch::fromInput(['programa' => ['2409', '3301'], 'fuente' => ['1.1']], '2026')->label());
        $this->assertSame('2026', RadiografiaSearch::fromInput(['vigencia' => "2025' OR 1"], '2026')->vigencia);
    }

    public function test_un_documento_con_su_reversion_y_varias_fuentes_es_una_fila(): void
    {
        $comprobante = static fn (float $valor, float $reversado, string $fecha): Comprobante => new Comprobante('documento', '4', '2026', $fecha, $reversado > 0 ? 'REVERSA' : 'OBRA', $reversado > 0 ? '401' : '201', '', '', '', '', $valor, $reversado, ['4'], ['8']);

        [$cdp] = DocumentosEjecucionQuery::juntar(DocumentoEjecucion::CDP, [[$comprobante(0, 30, '2026-05-01'), '1.1'], [$comprobante(100, 0, '2026-02-01'), '1.1'], [$comprobante(50, 0, '2026-02-01'), '1.2']]);

        $this->assertSame(['4', '01/02/2026', 'OBRA', 120.0, 30.0, ['1.1', '1.2'], ['8']], [$cdp->numero, $cdp->fecha, $cdp->objeto, $cdp->valor, $cdp->reversado, $cdp->fuentes, $cdp->rps]);
        $this->assertSame('presupuesto/procesos/cdp/ver/4?vigencia=2026', Enlace::documento($cdp->clase, $cdp->numero, $cdp->vigencia)?->ruta);
        $this->assertNull(Enlace::documento(DocumentoEjecucion::NOMINA, '4', '2026'));
    }

    public function test_los_excel_llevan_los_valores_y_lo_que_hay_que_revisar(): void
    {
        $proyecto = self::proyecto([self::rubro(1000, new ValoresEjecucion(inicial: 900))]);
        $entidad = new Issuer('Municipio', '800');
        $texto = static fn (array $filas): string => json_encode($filas, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $listado = $texto((new RadiografiasSpreadsheet($entidad, new RadiografiaSearch('2026'), [$proyecto], '26/12/2026'))->build()->getActiveSheet()->toArray(formatData: false));
        $uno = $texto((new RadiografiaSpreadsheet($entidad, $proyecto, '26/12/2026'))->build()->getActiveSheet()->toArray(formatData: false));

        $this->assertStringContainsString('CON DIFERENCIAS', $listado);
        $this->assertStringContainsString('TOTAL: 1', $listado);
        $this->assertStringContainsString('El banco tiene más que Presupuesto', $listado);
        $this->assertStringContainsString('$100.00 de diferencia', $uno);
    }

    private function unico(Radiografia $proyecto): Hallazgo
    {
        $hallazgos = $proyecto->hallazgos();
        $this->assertCount(1, $hallazgos, implode(', ', array_column($hallazgos, 'titulo')));

        return $hallazgos[0];
    }

    private static function rubro(?float $proyectado, ValoresEjecucion $presupuesto, float $certificado = 0.0, float $porIncorporar = 0.0, string $fuente = '1.1'): RubroProyecto
    {
        return new RubroProyecto('01', '240900100', 'Vías señalizadas', $fuente, 'Propios', 'CSF', [], $proyectado, $presupuesto, 0.0, $certificado, $porIncorporar);
    }

    private static function modificacion(RubroProyecto $rubro, TipoModificacion $tipo, float $valor, int $acto, bool $planeacion = false, int $actoPlaneacion = 0): ModificacionRubro
    {
        return new ModificacionRubro($planeacion, $tipo, false, $rubro->llave(), $rubro->indicador, $rubro->fuente, $rubro->medioPago, $valor, $acto, (string) (100 + $acto), '', '2026-04-01', 'S', $actoPlaneacion);
    }

    /**
     * @param  list<RubroProyecto>  $rubros
     * @param  list<SolicitudDelProyecto>  $solicitudes
     * @param  list<ModificacionRubro>  $modificaciones
     */
    private static function proyecto(array $rubros, array $solicitudes = [], array $modificaciones = [], int $id = 5): Radiografia
    {
        return new Radiografia($id, '2024', 'VÍAS SEGURAS', '2409 - Vial', $id > 0, $id > 0, '2026', $rubros, $solicitudes, $modificaciones);
    }
}
