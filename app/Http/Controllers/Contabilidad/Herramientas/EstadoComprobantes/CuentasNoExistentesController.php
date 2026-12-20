<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\IntegridadComprobantes\IntegridadComprobantesCalculator;
use Modules\Contabilidad\ComprobanteReportRequest;
use Modules\Contabilidad\EstadoComprobantes\ComprobanteStatusReport;
use Modules\Contabilidad\EstadoComprobantes\ComprobanteStatusSpreadsheet;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Cuentas no existentes en el catálogo. Replaces cont-cuentasnoexistentes.php, which now forwards here; the
 * rows come from Modules\Contabilidad\IntegridadComprobantes, which reproduces the
 * legacy screen. This controller only reads the request and answers.
 */
class CuentasNoExistentesController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/herramientas/estado-comprobantes/menu';

    private const string URL_PATH = '/contabilidad/herramientas/estado-comprobantes/cuentas-no-existentes';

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
        $data['titulo_pagina'] = 'Cuentas no existentes en el catálogo';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Herramientas/EstadoComprobantes/cuentas_no_existentes.js';
        $this->view->getView($this, 'Contabilidad/Herramientas/EstadoComprobantes/CuentasNoExistentes/reporte', $data, true);
    }

    /**
     * The legacy default dates: January 1 of this year and today, in Bogota.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $today = new DateTimeImmutable('today', new DateTimeZone('America/Bogota'));
        $this->respond(['status' => true, 'fecha' => $today->format('Y').'-01-01', 'fecha2' => $today->format('Y-m-d')]);
    }

    /**
     * POST fecha and fecha2 (see ComprobanteReportRequest::dateRange()).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            [$dateFrom, $dateTo] = ComprobanteReportRequest::dateRange($_POST, new DateTimeImmutable('today', new DateTimeZone('America/Bogota')));
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $result = (new IntegridadComprobantesCalculator(Database::connection()))->unknownAccounts($dateFrom, $dateTo);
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
            [$dateFrom, $dateTo] = ComprobanteReportRequest::dateRange($_POST, new DateTimeImmutable('today', new DateTimeZone('America/Bogota')));
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $connection = Database::mysqli();
        $calculator = new IntegridadComprobantesCalculator(Database::connection());
        (new ComprobanteStatusSpreadsheet(
            Issuer::current($connection),
            ComprobanteStatusReport::UnknownAccounts,
            ComprobanteStatusSpreadsheet::filterLabel($dateFrom, $dateTo, null),
            $calculator->unknownAccounts($dateFrom, $dateTo)->toArray(),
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
