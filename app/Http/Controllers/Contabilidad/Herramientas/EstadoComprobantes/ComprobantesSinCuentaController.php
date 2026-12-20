<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\InconsistenciasDetalle\InconsistenciasDetalleCalculator;
use Modules\Contabilidad\ComprobanteReportRequest;
use Modules\Contabilidad\EstadoComprobantes\ComprobanteStatusReport;
use Modules\Contabilidad\EstadoComprobantes\ComprobanteStatusSpreadsheet;
use Modules\Contabilidad\LegacyNames;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Comprobantes sin cuenta contable. Replaces cont-compsincuenta.php, which now forwards here; the rows
 * come from Modules\Contabilidad\InconsistenciasDetalle, which reproduces the legacy
 * screen. This controller only reads the request and answers.
 */
class ComprobantesSinCuentaController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/herramientas/estado-comprobantes/menu';

    private const string URL_PATH = '/contabilidad/herramientas/estado-comprobantes/comprobantes-sin-cuenta';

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
        $data['titulo_pagina'] = 'Comprobantes sin cuenta contable';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Herramientas/EstadoComprobantes/comprobantes_sin_cuenta.js';
        $this->view->getView($this, 'Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinCuenta/reporte', $data, true);
    }

    /**
     * The active voucher types for the filter and the legacy default dates:
     * January 1 of this year and today, in Bogota.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $today = new DateTimeImmutable('today', new DateTimeZone('America/Bogota'));
        $this->respond([
            'status' => true,
            'tipos' => (new InconsistenciasDetalleCalculator(Database::connection(), new LegacyNames(Database::mysqli())))->voucherTypes(),
            'fecha' => $today->format('Y').'-01-01',
            'fecha2' => $today->format('Y-m-d'),
        ]);
    }

    /**
     * POST the filters (see ComprobanteReportRequest).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            $criteria = ComprobanteReportRequest::criteria($_POST, new DateTimeImmutable('today', new DateTimeZone('America/Bogota')));
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $result = (new InconsistenciasDetalleCalculator(Database::connection(), new LegacyNames(Database::mysqli())))->withoutAccount($criteria);
        $this->respond(['status' => true, 'data' => $result->toArray()]);
    }

    /**
     * POST the filters of the last Buscar: the Excel of the whole report
     * (see ComprobanteStatusSpreadsheet).
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            $criteria = ComprobanteReportRequest::criteria($_POST, new DateTimeImmutable('today', new DateTimeZone('America/Bogota')));
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $connection = Database::mysqli();
        $calculator = new InconsistenciasDetalleCalculator(Database::connection(), new LegacyNames($connection));
        (new ComprobanteStatusSpreadsheet(
            Issuer::current($connection),
            ComprobanteStatusReport::WithoutAccount,
            ComprobanteStatusSpreadsheet::filterLabel($criteria->dateFrom, $criteria->dateTo, $criteria->voucherType, $calculator->voucherTypes()),
            $calculator->withoutAccount($criteria)->toArray(),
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
