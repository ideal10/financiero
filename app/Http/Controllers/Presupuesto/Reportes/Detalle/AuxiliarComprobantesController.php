<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Reportes\Detalle;

use App\Database;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial\ConRedPresupuestal;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Modules\Presupuesto\AuxiliarComprobantes\AuxiliarComprobantes;
use Modules\Presupuesto\AuxiliarComprobantes\AuxiliarComprobantesPdf;
use Modules\Presupuesto\AuxiliarComprobantes\AuxiliarComprobantesQuery;
use Modules\Presupuesto\AuxiliarComprobantes\AuxiliarComprobantesSpreadsheet;
use Modules\Presupuesto\AuxiliarComprobantes\Comprobante;
use Modules\Presupuesto\AuxiliarComprobantes\FiltrosComprobantes;
use Modules\Presupuesto\AuxiliarComprobantes\InvalidAuxiliarComprobantes;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * El auxiliar por comprobante: los CDP, RP, obligaciones o egresos que suman
 * en una celda de la ejecución de gastos o de inversión, con su cadena de
 * documentos, en PDF y Excel. Se abre con doble clic desde esas ejecuciones
 * y no tiene opción de menú: pide permiso de lectura de alguna de las dos.
 * Reemplaza ccp-auxiliarporcomprobante.php, que redirige aquí con sus mismos
 * parámetros. La lógica está en Modules\Presupuesto\AuxiliarComprobantes
 * (ver docs/es/presupuesto/auxiliar-comprobantes.md).
 */
final class AuxiliarComprobantesController extends Controller
{
    use ConRedPresupuestal;

    private const string URL = 'presupuesto/reportes/auxiliar/comprobantes';

    /** Las ejecuciones que abren el auxiliar: con permiso en una, se puede ver. */
    private const array OPCIONES = ['ccp-ejecucionpresupuestal-vue', 'ccp-ejecucionpresupuestal-inv', 'ccp-ejecucionpresupuestalcuipo'];

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * GET ccp-auxiliarporcomprobante: la URL vieja, que abren también las
     * ejecuciones legacy; lleva a la nueva con la misma consulta.
     */
    public function legado(): RedirectResponse
    {
        $consulta = (string) ($_SERVER['QUERY_STRING'] ?? '');

        return new RedirectResponse(URL.'/'.self::URL.($consulta !== '' ? '?'.$consulta : ''));
    }

    /**
     * GET: la pantalla. Lee los filtros de la URL y genera al abrir.
     */
    public function reporte(): void
    {
        $this->requirePermission();
        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
        ];
        $data['titulo_pagina'] = AuxiliarComprobantes::TITULO;
        $data['nombre_tipo_pagina'] = 'Reportes';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Reportes/Detalle/auxiliar_comprobantes.js';
        $this->view->getView($this, 'Presupuesto/Reportes/Detalle/auxiliar-comprobantes', $data, true);
    }

    /**
     * POST los filtros (FiltrosComprobantes::desde()): los comprobantes, el
     * resumen y el encabezado.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);
        try {
            $auxiliar = $this->auxiliar(FiltrosComprobantes::desde($_POST));
        } catch (InvalidAuxiliarComprobantes $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        } catch (Throwable $error) {
            error_log(AuxiliarComprobantes::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $this->respond(['status' => false, 'msg' => 'No se pudo leer el auxiliar, inténtelo de nuevo.']);
        }
        $this->respond([
            'status' => true,
            'titulo' => $auxiliar->titulo(),
            'rubro' => $auxiliar->rubro(),
            'clasificadores' => $auxiliar->clasificadores(),
            'rango' => $auxiliar->filtros->rango(),
            'filtros' => $auxiliar->filtros->toQuery(),
            'resumen' => $auxiliar->resumen(),
            'comprobantes' => array_map(fn (Comprobante $comprobante): array => $comprobante->toArray(), $auxiliar->comprobantes),
        ]);
    }

    /**
     * GET pdf con los filtros en la URL.
     */
    public function pdf(): void
    {
        $this->requirePermission();
        $auxiliar = $this->auxiliarPedido();
        (new AuxiliarComprobantesPdf(
            Issuer::current(Database::mysqli()),
            $auxiliar,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now('d/m/Y H:i'),
        ))->build()->render()->Output($auxiliar->nombreArchivo('pdf'), 'I');
        die();
    }

    /**
     * GET excel con los filtros en la URL.
     */
    public function excel(): void
    {
        $this->requirePermission();
        $auxiliar = $this->auxiliarPedido();
        $spreadsheet = (new AuxiliarComprobantesSpreadsheet(Issuer::current(Database::mysqli()), $auxiliar, $this->now('d/m/Y H:i'), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$auxiliar->nombreArchivo('xlsx').'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function auxiliarPedido(): AuxiliarComprobantes
    {
        try {
            return $this->auxiliar(FiltrosComprobantes::desde($_GET));
        } catch (InvalidAuxiliarComprobantes $error) {
            http_response_code(422);
            die(htmlspecialchars($error->getMessage().' '.implode(' ', array_merge(...array_values($error->errors))), ENT_QUOTES, 'UTF-8'));
        }
    }

    /**
     * Lee la base de la red de la dependencia (la propia si no está en la
     * red o no se filtra por dependencia), como la ejecución de la que viene
     * la fila.
     */
    private function auxiliar(FiltrosComprobantes $filtros): AuxiliarComprobantes
    {
        $seccion = $filtros->dependencia !== '' ? SeccionRed::buscar($this->secciones(['in_cuipo_report' => true]), $filtros->dependencia) : null;
        $db = $seccion?->conexion() ?? Database::connection();

        return (new AuxiliarComprobantesQuery($db))->auxiliar($filtros);
    }

    private function now(string $format): string
    {
        date_default_timezone_set('America/Bogota');

        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($format);
    }

    private function requirePermission(bool $json = false): void
    {
        foreach (self::OPCIONES as $opcion) {
            if (checkPermiso('r', $opcion)) {
                return;
            }
        }
        if ($json) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
        header('location: '.URL);
        die();
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }
}
