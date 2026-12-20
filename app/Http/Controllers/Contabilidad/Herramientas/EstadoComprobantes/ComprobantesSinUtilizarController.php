<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\ComprobantesSinUtilizar\ComprobantesSinUtilizar;
use Modules\Contabilidad\ComprobantesSinUtilizar\ComprobantesSinUtilizarCalculator;
use Modules\Contabilidad\ComprobanteReportRequest;
use Modules\Contabilidad\EstadoComprobantes\ComprobanteStatusReport;
use Modules\Contabilidad\EstadoComprobantes\ComprobanteStatusSpreadsheet;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Comprobantes sin utilizar. Replaces cont-compsinutilizar.php, which now
 * forwards here; the gaps come from Modules\Contabilidad\ComprobantesSinUtilizar, which
 * reproduces the legacy screen. This controller only reads the request and
 * answers.
 */
class ComprobantesSinUtilizarController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/herramientas/estado-comprobantes/menu';

    private const string URL_PATH = '/contabilidad/herramientas/estado-comprobantes/comprobantes-sin-utilizar';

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

        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
            'excel' => ['mostrar' => true, 'funcion' => 'exportar()'],
            'atras' => ['mostrar' => true, 'url' => URL.'/contabilidad/herramientas/estado-comprobantes/estructura'],
        ];
        $data['titulo_pagina'] = 'Comprobantes sin utilizar';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Herramientas/EstadoComprobantes/comprobantes_sin_utilizar.js';
        $this->view->getView($this, 'Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinUtilizar/reporte', $data, true);
    }

    /**
     * The active voucher types for the filter.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $this->respond(['status' => true, 'tipos' => (new ComprobantesSinUtilizarCalculator(Database::connection()))->voucherTypes()]);
    }

    /**
     * POST tipocomprobante (a voucher type code, blank for every active type).
     * The gaps come grouped by type, so a long report stays light.
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            $voucherType = ComprobanteReportRequest::voucherType($_POST);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $gaps = (new ComprobantesSinUtilizarCalculator(Database::connection()))->calculate($voucherType);
        $this->respond(['status' => true, 'data' => ['types' => array_map(fn (ComprobantesSinUtilizar $type): array => $type->toArray(), $gaps)]]);
    }

    /**
     * POST the filters of the last Buscar: the Excel of the whole report
     * (see ComprobanteStatusSpreadsheet).
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            $voucherType = ComprobanteReportRequest::voucherType($_POST);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $connection = Database::mysqli();
        $calculator = new ComprobantesSinUtilizarCalculator(Database::connection());
        (new ComprobanteStatusSpreadsheet(
            Issuer::current($connection),
            ComprobanteStatusReport::UnusedNumbers,
            ComprobanteStatusSpreadsheet::filterLabel('', '', $voucherType, $calculator->voucherTypes()),
            ComprobanteStatusSpreadsheet::unusedNumbers($calculator->calculate($voucherType)),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->download();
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
