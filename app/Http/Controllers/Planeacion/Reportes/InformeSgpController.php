<?php

declare(strict_types=1);

namespace App\Http\Controllers\Planeacion\Reportes;

use App\Database;
use App\Storage\Branding;
use Modules\Planeacion\InformeSgp\FuenteSgp;
use Modules\Planeacion\InformeSgp\InformeSgp;
use Modules\Planeacion\InformeSgp\InformeSgpPdf;
use Modules\Planeacion\InformeSgp\InformeSgpQuery;
use Modules\Planeacion\InformeSgp\InformeSgpSpreadsheet;
use Modules\Planeacion\InformeSgp\LineaSgp;
use Modules\Planeacion\InformeSgp\ModoSgp;
use Modules\Planeacion\InformeSgp\ParticipacionSgp;
use Modules\Planeacion\InformeSgp\SgpSearch;
use Modules\Planeacion\MetasPlan\RecursoDeMeta;
use Modules\Planeacion\Poai\Poai;
use Modules\Planeacion\RadiografiaProyecto\RadiografiaQuery;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Planeación > Reportes > Reporte SGP, en pantalla, PDF y Excel. La lógica está
 * en Modules\Planeacion\InformeSgp (ver docs/es/planeacion/informe-sgp.md).
 */
final class InformeSgpController extends ReporteController
{
    protected const string OPCION = 'planeacion/reportes/informe-sgp/buscar';

    private const string RADIOGRAFIA = 'planeacion/reportes/radiografia-proyecto';

    public function buscar(): void
    {
        $this->exigir();
        $actual = $this->ahora('Y');
        $vigencias = (new RadiografiaQuery(Database::connection()))->vigencias();
        $this->view->getView($this, 'Planeacion/Reportes/InformeSgp/informe-sgp', [
            'botones' => [
                'ventana' => ['mostrar' => true, 'url' => URL.'/principal/modulo/planeacion'],
                'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPCION],
                'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
                'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            ],
            'titulo_pagina' => 'Reporte SGP',
            'nombre_tipo_pagina' => 'Reporte',
            'tipo_pagina' => 3,
            'modulo' => 'plan',
            'cargando' => true,
            'vue' => true,
            'js' => 'Planeacion/Reportes/informe_sgp.js',
            'vigencias' => $vigencias === [] ? [$actual] : $vigencias,
            'vigencia' => in_array($actual, $vigencias, true) ? $actual : ($vigencias[0] ?? $actual),
            // El proyecto se abre en su radiografía, si el usuario puede verla.
            'radiografia' => checkPermiso('r', self::RADIOGRAFIA.'/buscar') ? URL.'/'.self::RADIOGRAFIA.'/ver/' : '',
        ], true);
    }

    /**
     * POST los filtros (SgpSearch::fromInput()): los proyectos con sus recursos,
     * las fuentes por participación, los totales, los avisos y las opciones.
     */
    public function getDatos(): void
    {
        $this->exigir(json: true);
        try {
            $informe = $this->informe($_POST);
            $respuesta = [
                'status' => true,
                'corte' => $informe->search->corte,
                'proyectos' => array_map(self::proyecto(...), $informe->proyectos()),
                'totales' => self::conEjecucion(LineaSgp::sumar($informe->lineas())),
                'estados' => $informe->estados(),
                'participaciones' => array_map(static fn (string $participacion, array $fuentes): array => [
                    'nombre' => ParticipacionSgp::from($participacion)->nombre(),
                    'fuentes' => array_map(static fn (FuenteSgp $fuente): array => ['codigo' => $fuente->codigo, 'nombre' => $fuente->nombre] + $fuente->valores(), $fuentes),
                    'totales' => FuenteSgp::sumar($fuentes),
                ], array_keys($informe->porParticipacion()), $informe->porParticipacion()),
                'totales_fuentes' => FuenteSgp::sumar($informe->fuentes()),
                'avisos' => $informe->avisos(),
                'opciones' => $informe->opciones(),
            ];
        } catch (Throwable $error) {
            error_log('Reporte SGP: '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $respuesta = ['status' => false, 'msg' => 'No se pudo leer el reporte, inténtelo de nuevo.'];
        }
        $this->responder($respuesta);
    }

    /** GET con los filtros y el modo (ModoSgp) en la URL. */
    public function pdf(): void
    {
        $this->exigir();
        $informe = $this->informe($_GET);
        $modo = ModoSgp::desde($_GET['modo'] ?? null);
        (new InformeSgpPdf($this->entidad(), $informe, $modo, Branding::logoPath(), (string) ($_SESSION['nickusu'] ?? ''), (string) ($_SERVER['REMOTE_ADDR'] ?? ''), $this->ahora('d/m/Y H:i')))
            ->build()->render()->Output($informe->nombreArchivo($modo, 'pdf'), 'I');
        die();
    }

    /** GET con los filtros y el modo (ModoSgp) en la URL. */
    public function excel(): void
    {
        $this->exigir();
        $informe = $this->informe($_GET);
        $modo = ModoSgp::desde($_GET['modo'] ?? null);
        $libro = (new InformeSgpSpreadsheet($this->entidad(), $informe, $modo, $this->ahora('d/m/Y H:i'), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$informe->nombreArchivo($modo, 'xlsx').'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($libro, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * @param  list<LineaSgp>  $lineas  las de un proyecto
     * @return array<string, mixed>
     */
    private static function proyecto(array $lineas): array
    {
        $datos = $lineas[0];

        return [
            'bpin' => $datos->bpin,
            'nombre' => $datos->proyecto,
            'responsable' => $datos->responsable,
            'linea' => $datos->linea(),
            'sector' => "{$datos->sector} - {$datos->nombreSector}",
            'programa' => "{$datos->programa} - {$datos->nombrePrograma}",
            'totales' => self::conEjecucion(LineaSgp::sumar($lineas)),
            'recursos' => array_map(static fn (LineaSgp $linea): array => [
                'meta' => $linea->meta,
                'nombre_meta' => $linea->nombreMeta,
                'indicador' => $linea->indicador,
                'nombre_indicador' => $linea->nombreIndicador,
                'unidad' => $linea->unidad,
                'programado' => Poai::cantidad($linea->programado),
                'certificada' => Poai::cantidad($linea->cantidadCertificada),
                'avance' => $linea->avance(),
                'fuente' => $linea->fuente,
                'nombre_fuente' => $linea->nombreFuente,
                'medio_pago' => $linea->medioPago,
                'repartido' => $linea->repartido,
                'diferencia' => $linea->diferencia(),
                'estado' => $linea->estado()->value,
                'nombre_estado' => $linea->estado()->nombre(),
            ] + self::conEjecucion($linea->valores), $lineas),
        ];
    }

    /**
     * @param  array<string, float>  $valores
     * @return array<string, float|null>
     */
    private static function conEjecucion(array $valores): array
    {
        return $valores + ['saldo' => LineaSgp::saldo($valores), 'ejecucion' => RecursoDeMeta::ejecucion($valores)];
    }

    /**
     * @param  array<array-key, mixed>  $filtros
     */
    private function informe(array $filtros): InformeSgp
    {
        return (new InformeSgpQuery(Database::connection()))->informe(SgpSearch::fromInput($filtros, $this->ahora('Y-m-d')), $this->ahora('Y-m-d'));
    }
}
