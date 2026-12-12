<?php

use App\Accounting\VoucherIntegrityChecks\VoucherIntegrityChecksCalculator;
use App\Accounting\VoucherReportRequest;
use App\Database;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Cuentas no existentes en el catálogo. Replaces cont-cuentasnoexistentes.php, which now forwards here; the
 * rows come from App\Accounting\VoucherIntegrityChecks, which reproduces the
 * legacy screen. This controller only reads the request and answers.
 */
class CuentasNoExistentes extends Controllers
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'cont-estadocomprobantes';

    private const string URL_PATH = '/contabilidad/herramientas/estado-comprobantes/cuentas-no-existentes';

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
     * POST fecha and fecha2 (see VoucherReportRequest::dateRange()).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            [$dateFrom, $dateTo] = VoucherReportRequest::dateRange($_POST, new DateTimeImmutable('today', new DateTimeZone('America/Bogota')));
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $result = (new VoucherIntegrityChecksCalculator(Database::mysqli()))->unknownAccounts($dateFrom, $dateTo);
        $this->respond(['status' => true, 'data' => $result->toArray()]);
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
