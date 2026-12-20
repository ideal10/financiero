<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\ComprobanteReportRequest;
use Modules\Contabilidad\ComparacionRetenciones\ComparacionRetencionesCalculator;
use Modules\Contabilidad\ComparacionRetenciones\ComparacionRetencionesCriteria;
use Modules\Contabilidad\ComparacionRetenciones\ComparacionRetencionesEntry;
use Modules\Contabilidad\ComparacionRetenciones\ComparacionRetencionesMode;
use Modules\Contabilidad\ComparacionRetenciones\ComparacionRetencionesSpreadsheet;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Tesoreria\ParametrosContables;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Comparación > Comparar
 * valor CxP contabilidad - CxP tesorería (retenciones) and Comparar valor
 * egreso contabilidad - egreso tesorería (retenciones). Replaces
 * cont-comparacxp.php and cont-comparaegresocxp.php, which now forward here:
 * one screen with two modes, which the entity's treasury parameters pick
 * (it pays through payables or not, as the comparison menu read it). The rows
 * come from Modules\Contabilidad\ComparacionRetenciones, which reproduces the legacy
 * pages. This controller only reads the request and answers.
 */
class CompararRetencionesContabilidadController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/herramientas/estado-comprobantes/menu';

    private const string URL_PATH = '/contabilidad/herramientas/estado-comprobantes/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:contabilidad/herramientas/estado-comprobantes/menu');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function reporte(): void
    {
        $this->requirePermission();

        $mode = $this->mode();
        $url = URL.self::URL_PATH.'comparar-retenciones';
        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => $url],
            'excel' => ['mostrar' => true, 'funcion' => 'exportar()'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $url],
            'atras' => ['mostrar' => true, 'url' => URL.self::URL_PATH.'comparacion'],
        ];
        $data['titulo_pagina'] = $mode->title();
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Herramientas/EstadoComprobantes/comparar_retenciones_contabilidad.js';
        $data['modo'] = $mode;
        $data['url_reporte'] = $url;
        $this->view->getView($this, 'Contabilidad/Herramientas/EstadoComprobantes/CompararRetencionesContabilidad/reporte', $data, true);
    }

    /**
     * The legacy default dates: January 1 of this year and today, in Bogota.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $today = $this->today();
        $this->respond([
            'status' => true,
            'fecha' => $today->format('Y').'-01-01',
            'fecha2' => $today->format('Y-m-d'),
        ]);
    }

    /**
     * POST fecha and fecha2 (Y-m-d; blank takes the legacy default). The mode
     * is the entity's, not the request's.
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            [$dateFrom, $dateTo] = ComprobanteReportRequest::dateRange($_POST, $this->today());
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $connection = Database::mysqli();
        $mode = ComparacionRetencionesMode::forPayablePayments(ParametrosContables::paysThroughPayables($connection));
        $entries = (new ComparacionRetencionesCalculator(Database::connection()))->calculate($mode, new ComparacionRetencionesCriteria($dateFrom, $dateTo));
        $this->respond(['status' => true, 'data' => array_map(fn (ComparacionRetencionesEntry $entry): array => $entry->toArray(), $entries)]);
    }

    /**
     * POST the filters of the last Comparar: the Excel of the whole report
     * (see ComparacionRetencionesSpreadsheet).
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            [$dateFrom, $dateTo] = ComprobanteReportRequest::dateRange($_POST, $this->today());
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $connection = Database::mysqli();
        $mode = ComparacionRetencionesMode::forPayablePayments(ParametrosContables::paysThroughPayables($connection));
        (new ComparacionRetencionesSpreadsheet(
            Issuer::current($connection),
            $mode,
            $dateFrom,
            $dateTo,
            (new ComparacionRetencionesCalculator(Database::connection()))->calculate($mode, new ComparacionRetencionesCriteria($dateFrom, $dateTo)),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->download();
    }

    private function mode(): ComparacionRetencionesMode
    {
        return ComparacionRetencionesMode::forPayablePayments(ParametrosContables::paysThroughPayables(Database::mysqli()));
    }

    private function today(): DateTimeImmutable
    {
        return new DateTimeImmutable('today', new DateTimeZone('America/Bogota'));
    }

    private function requirePermission(bool $json = false): void
    {
        if (checkPermiso('w', self::OPTION)) {
            return;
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
