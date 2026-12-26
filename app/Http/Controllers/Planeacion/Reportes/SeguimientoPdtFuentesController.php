<?php

declare(strict_types=1);

namespace App\Http\Controllers\Planeacion\Reportes;

use App\Database;
use App\Storage\Branding;
use Modules\Planeacion\MetasPlan\MetaPlan;
use Modules\Planeacion\MetasPlan\MetasPlanQuery;
use Modules\Planeacion\MetasPlan\RecursoDeMeta;
use Modules\Planeacion\Poai\Poai;
use Modules\Planeacion\SeguimientoPdt\FuentesSearch;
use Modules\Planeacion\SeguimientoPdt\RecursoSeguido;
use Modules\Planeacion\SeguimientoPdt\ResumenFuentes;
use Modules\Planeacion\SeguimientoPdt\SeguimientoFuentes;
use Modules\Planeacion\SeguimientoPdt\SeguimientoFuentesPdf;
use Modules\Planeacion\SeguimientoPdt\SeguimientoFuentesSpreadsheet;
use Modules\Planeacion\SeguimientoPdt\SeguimientoPdtQuery;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Planeación > Reportes > Seguimiento PDT por fuentes, en pantalla, PDF y Excel.
 * La lógica está en Modules\Planeacion\SeguimientoPdt (ver
 * docs/es/planeacion/seguimiento-pdt-fuentes.md).
 */
final class SeguimientoPdtFuentesController extends ReporteController
{
    protected const string OPCION = 'planeacion/reportes/seguimiento-pdt-fuentes/buscar';

    private const string RADIOGRAFIA = 'planeacion/reportes/radiografia-proyecto';

    public function buscar(): void
    {
        $this->exigir();
        $this->view->getView($this, 'Planeacion/Reportes/SeguimientoPdt/seguimiento-pdt-fuentes-buscar', [
            'botones' => [
                'ventana' => ['mostrar' => true, 'url' => URL.'/principal/modulo/planeacion'],
                'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPCION],
                'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
                'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            ],
            'titulo_pagina' => 'Seguimiento al PDT por fuentes',
            'nombre_tipo_pagina' => 'Reporte',
            'tipo_pagina' => 3,
            'modulo' => 'plan',
            'cargando' => true,
            'vue' => true,
            'js' => 'Planeacion/Reportes/seguimiento_pdt_fuentes.js',
            'planes' => (new MetasPlanQuery(Database::connection()))->planes(),
            // El proyecto se abre en su radiografía, si el usuario puede verla.
            'radiografia' => checkPermiso('r', self::RADIOGRAFIA.'/buscar') ? URL.'/'.self::RADIOGRAFIA.'/ver/' : '',
        ], true);
    }

    /** POST los filtros (SeguimientoSearch y FuentesSearch): las fuentes, las metas, los avisos y las opciones. */
    public function getDatos(): void
    {
        $this->exigir(json: true);
        try {
            $fuentes = $this->fuentes($_POST);
            $total = $fuentes->total()->valores()['definitivo'];
            $tipos = array_map(static fn (array $tipo): array => [
                'tipo' => self::resumen($tipo['tipo'], $total),
                'fuentes' => array_map(static fn (ResumenFuentes $fuente): array => self::resumen($fuente, $total), $tipo['fuentes']),
            ], $fuentes->tipos());
            $respuesta = [
                'status' => true,
                'plan' => $fuentes->search->plan->plan,
                'vigencia' => $fuentes->search->plan->vigencia,
                'tipos' => $tipos,
                'metas' => array_map(self::meta(...), $fuentes->porMeta()),
                'total' => self::resumen($fuentes->total(), $total) + ['fuentes' => array_sum(array_map(static fn (array $tipo): int => count($tipo['fuentes']), $tipos))],
                'estados' => $fuentes->estados(),
                'avisos' => $fuentes->avisos(),
                'opciones' => $fuentes->opciones(),
            ];
        } catch (Throwable $error) {
            error_log('Seguimiento PDT por fuentes: '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $respuesta = ['status' => false, 'msg' => 'No se pudo leer el seguimiento, inténtelo de nuevo.'];
        }
        $this->responder($respuesta);
    }

    /** GET con los filtros y el `modo` (fuentes o metas) en la URL. */
    public function pdf(): void
    {
        $this->exigir();
        $fuentes = $this->fuentes($_GET);
        (new SeguimientoFuentesPdf($this->entidad(), $fuentes, self::porMeta(), Branding::logoPath(), (string) ($_SESSION['nickusu'] ?? ''), (string) ($_SERVER['REMOTE_ADDR'] ?? ''), $this->ahora('d/m/Y H:i')))
            ->build()->render()->Output($fuentes->nombreArchivo(self::porMeta(), 'pdf'), 'I');
        die();
    }

    /** GET como pdf(). */
    public function excel(): void
    {
        $this->exigir();
        $fuentes = $this->fuentes($_GET);
        $libro = (new SeguimientoFuentesSpreadsheet($this->entidad(), $fuentes, self::porMeta(), $this->ahora('d/m/Y H:i'), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$fuentes->nombreArchivo(self::porMeta(), 'xlsx').'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($libro, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * @param  non-empty-list<RecursoSeguido>  $recursos  los de una meta
     * @return array<string, mixed>
     */
    private static function meta(array $recursos): array
    {
        $seguida = $recursos[0]->meta;

        return [
            'codigo' => $seguida->meta->codigo,
            'nombre' => $seguida->meta->nombre,
            'indicador' => $seguida->meta->indicador,
            'nombre_indicador' => $seguida->clasificacion->nombreIndicador,
            'unidad' => $seguida->unidad(),
            'programado' => Poai::cantidad($seguida->programado()),
            'certificado' => Poai::cantidad($seguida->certificado()),
            'avance' => $seguida->avance(),
            'recursos' => array_map(static fn (RecursoSeguido $recurso): array => [
                'bpin' => $recurso->proyecto->bpin,
                'proyecto' => $recurso->proyecto->nombre,
                'vigencia' => $recurso->proyecto->vigencia,
                'fuente' => $recurso->fuente->codigo,
                'nombre_fuente' => $recurso->fuente->nombre,
                'medio_pago' => $recurso->fuente->medioPago,
                'repartido' => $recurso->fuente->repartido,
                'cantidad' => Poai::cantidad($recurso->fuente->cantidad),
                'cantidad_obligada' => Poai::cantidad($recurso->fuente->cantidadDe('cxp')),
                'estado' => $recurso->estado()->value,
                'nombre_estado' => $recurso->estado()->nombre(),
            ] + self::conEjecucion($recurso->fuente->valores), $recursos),
        ] + self::conEjecucion((new ResumenFuentes('', '', $recursos))->valores());
    }

    /**
     * @param  float  $total  el presupuesto de todo lo que está en la tabla
     * @return array<string, mixed>
     */
    private static function resumen(ResumenFuentes $resumen, float $total): array
    {
        $valores = $resumen->valores();

        return [
            'codigo' => $resumen->codigo,
            'nombre' => $resumen->nombre,
            'metas' => $resumen->metas(),
            'proyectos' => $resumen->proyectos(),
            'sin_comprometer' => $resumen->sinComprometer(),
            'participacion' => MetaPlan::fraccion($valores['definitivo'], $total),
        ] + self::conEjecucion($valores);
    }

    /**
     * @param  array<string, float>  $valores
     * @return array<string, float|null>
     */
    private static function conEjecucion(array $valores): array
    {
        return $valores + ['ejecucion' => RecursoDeMeta::ejecucion($valores)];
    }

    private static function porMeta(): bool
    {
        return ($_GET['modo'] ?? '') === 'metas';
    }

    /**
     * @param  array<array-key, mixed>  $filtros
     */
    private function fuentes(array $filtros): SeguimientoFuentes
    {
        $seguimiento = (new SeguimientoPdtQuery(Database::connection()))->seguimiento($filtros, $this->ahora('Y-m-d'));

        return new SeguimientoFuentes($seguimiento, FuentesSearch::fromInput($filtros, $seguimiento->search));
    }
}
