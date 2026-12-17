<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use mysqli;
use Modules\Contabilidad\VoucherReportRequest;
use Modules\Contabilidad\TrazabilidadAlmacen\StockPurchaseTrace;
use Modules\Contabilidad\TrazabilidadAlmacen\StockPurchaseTraceCalculator;
use Modules\Contabilidad\TrazabilidadAlmacen\StockPurchaseTraceSpreadsheet;
use Modules\Contabilidad\TrazabilidadAlmacen\WarehouseEntryTrace;
use Modules\Contabilidad\TrazabilidadAlmacen\WarehouseEntryTraceCalculator;
use Modules\Contabilidad\TrazabilidadAlmacen\WarehouseEntryTraceSpreadsheet;
use Modules\Contabilidad\TrazabilidadAlmacen\WarehouseTraceabilityCriteria;
use Modules\Contabilidad\TrazabilidadAlmacen\WarehouseTraceabilityReport;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Trazabilidad >
 * Trazabilidad documentos radicados stock de almacén and Trazabilidad
 * entradas almacén. Replaces cont-trazabilidadRadicados.php and
 * cont-trazabilidadEntradasAlmacen.php (with their endpoint
 * vue/cont-trazabilidadRadicados.php), which now forward here; the two
 * screens share the filters and the view, told apart by the report
 * (WarehouseTraceabilityReport) their route renders and their requests post
 * as `reporte`. The rows come from Modules\Contabilidad\TrazabilidadAlmacen,
 * which reproduces the legacy endpoint. This controller only reads the
 * request and answers.
 */
class TrazabilidadAlmacenController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'cont-estadocomprobantes';

    private const string URL_PATH = '/contabilidad/herramientas/estado-comprobantes/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:cont-estadocomprobantes');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function radicados(): void
    {
        $this->reporte(WarehouseTraceabilityReport::StockPurchases);
    }

    public function entradas(): void
    {
        $this->reporte(WarehouseTraceabilityReport::WarehouseEntries);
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
     * POST reporte (a WarehouseTraceabilityReport), fecha and fecha2 (Y-m-d;
     * blank takes the legacy default).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        $report = WarehouseTraceabilityReport::tryFrom((string) ($_POST['reporte'] ?? ''));
        if ($report === null) {
            $this->respond(['status' => false, 'msg' => 'El reporte no es válido.']);
        }

        try {
            $criteria = $this->criteria();
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond([
            'status' => true,
            'data' => array_map(fn (StockPurchaseTrace|WarehouseEntryTrace $trace): array => $trace->toArray(), $this->traces($report, $criteria, Database::mysqli())),
        ]);
    }

    /**
     * POST the filters of the last Buscar, reporte included: the Excel of the
     * whole report (see StockPurchaseTraceSpreadsheet and
     * WarehouseEntryTraceSpreadsheet).
     */
    public function exportar(): void
    {
        $this->requirePermission();

        $report = WarehouseTraceabilityReport::tryFrom((string) ($_POST['reporte'] ?? ''));
        if ($report === null) {
            http_response_code(422);
            echo 'El reporte no es válido.';
            die();
        }

        try {
            $criteria = $this->criteria();
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $connection = Database::mysqli();
        $traces = $this->traces($report, $criteria, $connection);
        $generatedAt = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
        $spreadsheet = $report === WarehouseTraceabilityReport::StockPurchases
            ? new StockPurchaseTraceSpreadsheet(Issuer::current($connection), $criteria, $traces, $generatedAt, Branding::logoPath())
            : new WarehouseEntryTraceSpreadsheet(Issuer::current($connection), $criteria, $traces, $generatedAt, Branding::logoPath());
        $spreadsheet->download();
    }

    /**
     * @return list<StockPurchaseTrace>|list<WarehouseEntryTrace>
     */
    private function traces(WarehouseTraceabilityReport $report, WarehouseTraceabilityCriteria $criteria, mysqli $connection): array
    {
        return $report === WarehouseTraceabilityReport::StockPurchases
            ? (new StockPurchaseTraceCalculator($connection))->calculate($criteria)
            : (new WarehouseEntryTraceCalculator($connection))->calculate($criteria);
    }

    private function reporte(WarehouseTraceabilityReport $report): void
    {
        $this->requirePermission();

        $url = URL.self::URL_PATH.$report->routeSegment();
        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => $url],
            'excel' => ['mostrar' => true, 'funcion' => 'exportar()'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $url],
            'atras' => ['mostrar' => true, 'url' => URL.self::URL_PATH.'trazabilidad'],
        ];
        $data['titulo_pagina'] = $report->title();
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Herramientas/EstadoComprobantes/trazabilidad_almacen.js';
        $data['reporte'] = $report;
        $data['url_reporte'] = $url;
        $this->view->getView($this, 'Contabilidad/Herramientas/EstadoComprobantes/TrazabilidadAlmacen/reporte', $data, true);
    }

    /**
     * The posted period. The legacy pages listed nothing for an inverted
     * one; the new screen says why, as the other redesigned ones do.
     *
     * @throws InvalidArgumentException when a date is not valid or the period is inverted
     */
    private function criteria(): WarehouseTraceabilityCriteria
    {
        [$dateFrom, $dateTo] = VoucherReportRequest::dateRange($_POST, $this->today());
        if ($dateFrom > $dateTo) {
            throw new InvalidArgumentException('La Fecha Inicial no puede ser mayor a la Fecha Final');
        }

        return new WarehouseTraceabilityCriteria($dateFrom, $dateTo);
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
