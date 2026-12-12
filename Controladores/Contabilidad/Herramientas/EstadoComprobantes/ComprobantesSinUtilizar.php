<?php

use App\Accounting\VoucherNumberGaps\VoucherNumberGaps;
use App\Accounting\VoucherNumberGaps\VoucherNumberGapsCalculator;
use App\Accounting\VoucherReportRequest;
use App\Database;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Comprobantes sin utilizar. Replaces cont-compsinutilizar.php, which now
 * forwards here; the gaps come from App\Accounting\VoucherNumberGaps, which
 * reproduces the legacy screen. This controller only reads the request and
 * answers.
 */
class ComprobantesSinUtilizar extends Controllers
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'cont-estadocomprobantes';

    private const string URL_PATH = '/contabilidad/herramientas/estado-comprobantes/comprobantes-sin-utilizar';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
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

        $this->respond(['status' => true, 'tipos' => (new VoucherNumberGapsCalculator(Database::mysqli()))->voucherTypes()]);
    }

    /**
     * POST tipocomprobante (a voucher type code, blank for every active type).
     * The gaps come grouped by type, so a long report stays light.
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            $voucherType = VoucherReportRequest::voucherType($_POST);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $gaps = (new VoucherNumberGapsCalculator(Database::mysqli()))->calculate($voucherType);
        $this->respond(['status' => true, 'data' => ['types' => array_map(fn (VoucherNumberGaps $type): array => $type->toArray(), $gaps)]]);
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
