<?php

declare(strict_types=1);

namespace App\Http\Controllers\Planeacion\Reportes;

use App\Database;
use App\Storage\Branding;
use Modules\Planeacion\MetasPlan\MetasPlanQuery;
use Modules\Planeacion\MetasPlan\RecursoDeMeta;
use Modules\Planeacion\Poai\Poai;
use Modules\Planeacion\SeguimientoPdt\GrupoSeguimiento;
use Modules\Planeacion\SeguimientoPdt\MetaSeguida;
use Modules\Planeacion\SeguimientoPdt\ParteSeguimiento;
use Modules\Planeacion\SeguimientoPdt\ProyectoDeMeta;
use Modules\Planeacion\SeguimientoPdt\ResumenMetas;
use Modules\Planeacion\SeguimientoPdt\SeguimientoPdt;
use Modules\Planeacion\SeguimientoPdt\SeguimientoPdtPdf;
use Modules\Planeacion\SeguimientoPdt\SeguimientoPdtQuery;
use Modules\Planeacion\SeguimientoPdt\SeguimientoPdtSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Planeación > Reportes > Seguimiento PDT, en pantalla, PDF y Excel. La lógica
 * está en Modules\Planeacion\SeguimientoPdt (ver docs/es/planeacion/seguimiento-pdt.md).
 */
final class SeguimientoPdtController extends ReporteController
{
    protected const string OPCION = 'planeacion/reportes/seguimiento-pdt/buscar';

    private const string RADIOGRAFIA = 'planeacion/reportes/radiografia-proyecto';

    public function buscar(): void
    {
        $this->exigir();
        $this->view->getView($this, 'Planeacion/Reportes/SeguimientoPdt/seguimiento-pdt-buscar', [
            'botones' => [
                'ventana' => ['mostrar' => true, 'url' => URL.'/principal/modulo/planeacion'],
                'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPCION],
                'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
                'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            ],
            'titulo_pagina' => 'Seguimiento al PDT',
            'nombre_tipo_pagina' => 'Reporte',
            'tipo_pagina' => 3,
            'modulo' => 'plan',
            'cargando' => true,
            'vue' => true,
            'js' => 'Planeacion/Reportes/seguimiento_pdt.js',
            'planes' => (new MetasPlanQuery(Database::connection()))->planes(),
            // El proyecto se abre en su radiografía, si el usuario puede verla.
            'radiografia' => checkPermiso('r', self::RADIOGRAFIA.'/buscar') ? URL.'/'.self::RADIOGRAFIA.'/ver/' : '',
        ], true);
    }

    /**
     * POST los filtros (SeguimientoSearch::fromInput()): las metas, los
     * resúmenes, los avisos y las opciones.
     */
    public function getDatos(): void
    {
        $this->exigir(json: true);
        try {
            $seguimiento = $this->seguimiento($_POST);
            $resumenes = [];
            foreach (GrupoSeguimiento::cases() as $grupo) {
                $resumenes[$grupo->value] = array_map(self::resumen(...), $seguimiento->resumen($grupo));
            }
            $respuesta = [
                'status' => true,
                'plan' => $seguimiento->search->plan,
                'vigencia' => $seguimiento->search->vigencia,
                'corte' => $seguimiento->search->corte,
                'metas' => array_map(self::meta(...), $seguimiento->metas()),
                'total' => self::resumen($seguimiento->total()),
                'estados' => $seguimiento->rangos(),
                'resumenes' => $resumenes,
                'avisos' => $seguimiento->avisos(),
                'opciones' => $seguimiento->opciones(),
            ];
        } catch (Throwable $error) {
            error_log('Seguimiento PDT: '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $respuesta = ['status' => false, 'msg' => 'No se pudo leer el seguimiento, inténtelo de nuevo.'];
        }
        $this->responder($respuesta);
    }

    /** GET con los filtros en la URL, la `parte` (ParteSeguimiento) y, para el resumen, su `grupo`. */
    public function pdf(): void
    {
        $this->exigir();
        $seguimiento = $this->seguimiento($_GET);
        $parte = ParteSeguimiento::desde($_GET['parte'] ?? null);
        (new SeguimientoPdtPdf($this->entidad(), $seguimiento, self::grupo(), $parte, Branding::logoPath(), (string) ($_SESSION['nickusu'] ?? ''), (string) ($_SERVER['REMOTE_ADDR'] ?? ''), $this->ahora('d/m/Y H:i')))
            ->build()->render()->Output($seguimiento->nombreArchivo(self::grupo(), 'pdf', $parte), 'I');
        die();
    }

    /** GET como pdf(), con las dos partes. */
    public function excel(): void
    {
        $this->exigir();
        $seguimiento = $this->seguimiento($_GET);
        $libro = (new SeguimientoPdtSpreadsheet($this->entidad(), $seguimiento, self::grupo(), $this->ahora('d/m/Y H:i'), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$seguimiento->nombreArchivo(self::grupo(), 'xlsx').'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($libro, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * @return array<string, mixed>
     */
    private static function meta(MetaSeguida $seguida): array
    {
        $meta = $seguida->meta;

        return [
            'codigo' => $meta->codigo,
            'nombre' => $meta->nombre,
            'indicador' => $meta->indicador,
            'nombre_indicador' => $seguida->clasificacion->nombreIndicador,
            'linea' => $seguida->linea(),
            'programa' => $seguida->programa(),
            'unidad' => $seguida->unidad(),
            'acumulada' => $meta->acumulada,
            'programado' => Poai::cantidad($seguida->programado()),
            'certificado' => Poai::cantidad($seguida->certificado()),
            'avance' => $seguida->avance(),
            'cuatrienio' => Poai::cantidad($meta->cuatrienio),
            'certificado_cuatrienio' => Poai::cantidad($meta->certificadoTotal()),
            'avance_cuatrienio' => $meta->avanceCuatrienio(),
            'rango' => $seguida->rango()->value,
            'nombre_rango' => $seguida->rango()->nombre(),
            'proyectos' => array_map(static fn (ProyectoDeMeta $proyecto): array => [
                'bpin' => $proyecto->bpin,
                'nombre' => $proyecto->nombre,
                'responsable' => $proyecto->responsable,
                'vigencia' => $proyecto->vigencia,
                'certificado' => Poai::cantidad($proyecto->certificado),
                'repartido' => $proyecto->repartido,
                'obligado' => $proyecto->valores['cxp'],
            ], $seguida->proyectos),
        ] + self::conEjecucion($seguida->valores());
    }

    /**
     * @return array<string, mixed>
     */
    private static function resumen(ResumenMetas $resumen): array
    {
        return ['nombre' => $resumen->nombre, 'metas' => $resumen->cantidad(), 'con_recursos' => $resumen->conRecursos(), 'cumplidas' => $resumen->cumplidas(), 'rangos' => $resumen->rangos(), 'avance' => $resumen->avance()] + self::conEjecucion($resumen->valores());
    }

    /**
     * @param  array<string, float>  $valores
     * @return array<string, float|null>
     */
    private static function conEjecucion(array $valores): array
    {
        return $valores + [
            'por_comprometer' => RecursoDeMeta::porComprometer($valores),
            'porcentaje_rp' => RecursoDeMeta::delPresupuesto($valores, 'rp'),
            'porcentaje_cxp' => RecursoDeMeta::delPresupuesto($valores, 'cxp'),
            'porcentaje_egreso' => RecursoDeMeta::delPresupuesto($valores, 'egreso'),
        ];
    }

    /** El del resumen; null si se pidieron las metas. */
    private static function grupo(): ?GrupoSeguimiento
    {
        return is_string($_GET['grupo'] ?? null) ? GrupoSeguimiento::tryFrom($_GET['grupo']) : null;
    }

    /**
     * @param  array<array-key, mixed>  $filtros
     */
    private function seguimiento(array $filtros): SeguimientoPdt
    {
        return (new SeguimientoPdtQuery(Database::connection()))->seguimiento($filtros, $this->ahora('Y-m-d'));
    }
}
