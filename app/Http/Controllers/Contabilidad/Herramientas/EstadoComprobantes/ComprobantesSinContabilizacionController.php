<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\ComprobantesSinContabilizacion\ComprobantesSinContabilizacionCalculator;
use Modules\Contabilidad\ComprobantesSinContabilizacion\ComprobantesSinContabilizacionEntry;
use Modules\Contabilidad\ComprobantesSinContabilizacion\ComprobantesSinContabilizacionRequest;
use Modules\Contabilidad\EstadoComprobantes\ComprobanteStatusReport;
use Modules\Contabilidad\EstadoComprobantes\ComprobanteStatusSpreadsheet;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\TenantNetwork;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Comprobantes sin contabilización. Replaces
 * cont-comprobantessincontabilizacion.php, which now forwards here; the rows
 * come from Modules\Contabilidad\ComprobantesSinContabilizacion, which reproduces the legacy
 * screen. This controller only reads the request and answers.
 */
class ComprobantesSinContabilizacionController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/herramientas/estado-comprobantes/menu';

    private const string URL_PATH = '/contabilidad/herramientas/estado-comprobantes/comprobantes-sin-contabilizacion';

    /**
     * The legacy page left out every receipt and every voucher numbered 916
     * when the tenant's network included this database.
     */
    private const string RECEIPT_916_DATABASE = 'u657666394_alcaldiarosa';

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
        $data['titulo_pagina'] = 'Comprobantes sin contabilización';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Herramientas/EstadoComprobantes/comprobantes_sin_contabilizacion.js';
        $this->view->getView($this, 'Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinContabilizacion/reporte', $data, true);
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
            'tipos' => (new ComprobantesSinContabilizacionCalculator(Database::connection()))->voucherTypes(),
            'fecha' => $today->format('Y').'-01-01',
            'fecha2' => $today->format('Y-m-d'),
        ]);
    }

    /**
     * POST the filters (see ComprobantesSinContabilizacionRequest).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            $today = new DateTimeImmutable('today', new DateTimeZone('America/Bogota'));
            $excludesReceipt916 = TenantNetwork::members(['database' => self::RECEIPT_916_DATABASE]) !== [];
            $criteria = ComprobantesSinContabilizacionRequest::criteria($_POST, $excludesReceipt916, $today);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $entries = (new ComprobantesSinContabilizacionCalculator(Database::connection()))->calculate($criteria);
        $this->respond(['status' => true, 'data' => array_map(fn (ComprobantesSinContabilizacionEntry $entry): array => $entry->toArray(), $entries)]);
    }

    /**
     * POST the filters of the last Buscar: the Excel of the whole report
     * (see ComprobanteStatusSpreadsheet).
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            $excludesReceipt916 = TenantNetwork::members(['database' => self::RECEIPT_916_DATABASE]) !== [];
            $criteria = ComprobantesSinContabilizacionRequest::criteria($_POST, $excludesReceipt916, new DateTimeImmutable('today', new DateTimeZone('America/Bogota')));
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $connection = Database::mysqli();
        $calculator = new ComprobantesSinContabilizacionCalculator(Database::connection());
        (new ComprobanteStatusSpreadsheet(
            Issuer::current($connection),
            ComprobanteStatusReport::Unposted,
            ComprobanteStatusSpreadsheet::filterLabel($criteria->dateFrom, $criteria->dateTo, $criteria->voucherType, $calculator->voucherTypes(), $criteria->zeroVouchers ? ['Comprobantes en cero'] : []),
            ['entries' => array_map(fn (ComprobantesSinContabilizacionEntry $entry): array => $entry->toArray(), $calculator->calculate($criteria))],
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
