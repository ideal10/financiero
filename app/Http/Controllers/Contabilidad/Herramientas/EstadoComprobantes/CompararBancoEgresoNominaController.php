<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria;
use Modules\Contabilidad\ComparacionBancoEgresoNomina\ComparacionBancoEgresoNominaCalculator;
use Modules\Contabilidad\ComparacionBancoEgresoNomina\ComparacionBancoEgresoNominaEntry;
use Modules\Contabilidad\ComparacionBancoEgresoNomina\ComparacionBancoEgresoNominaSpreadsheet;
use Modules\Contabilidad\ComprobanteReportRequest;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Comparación >
 * Comparar valor banco - egreso nómina neto. Replaces
 * cont-comparabancoegresonomina.php, which now forwards here; the rows come
 * from Modules\Contabilidad\ComparacionBancoEgresoNomina, which reproduces the
 * legacy screen. This controller only reads the request and answers.
 */
class CompararBancoEgresoNominaController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/herramientas/estado-comprobantes/menu';

    private const string URL_PATH = '/contabilidad/herramientas/estado-comprobantes/comparar-banco-egreso-nomina';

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
            'nuevo' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
            'excel' => ['mostrar' => true, 'funcion' => 'exportar()'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
            'atras' => ['mostrar' => true, 'url' => URL.'/contabilidad/herramientas/estado-comprobantes/comparacion'],
        ];
        $data['titulo_pagina'] = 'Comparar valor banco - egreso nómina neto';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Herramientas/EstadoComprobantes/comparar_banco_egreso_nomina.js';
        $this->view->getView($this, 'Contabilidad/Herramientas/EstadoComprobantes/CompararBancoEgresoNomina/reporte', $data, true);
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
     * POST fecha and fecha2 (Y-m-d; blank takes the legacy default).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            [$dateFrom, $dateTo] = ComprobanteReportRequest::dateRange($_POST, $this->today());
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $entries = (new ComparacionBancoEgresoNominaCalculator(Database::connection()))->calculate(new ComparacionBancoEgresoCriteria($dateFrom, $dateTo));
        $this->respond(['status' => true, 'data' => array_map(fn (ComparacionBancoEgresoNominaEntry $entry): array => $entry->toArray(), $entries)]);
    }

    /**
     * POST the filters of the last Comparar: the Excel of the whole report
     * (see ComparacionBancoEgresoNominaSpreadsheet).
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
        (new ComparacionBancoEgresoNominaSpreadsheet(
            Issuer::current($connection),
            $dateFrom,
            $dateTo,
            (new ComparacionBancoEgresoNominaCalculator(Database::connection()))->calculate(new ComparacionBancoEgresoCriteria($dateFrom, $dateTo)),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->download();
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
