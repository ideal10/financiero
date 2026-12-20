<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria;
use Modules\Contabilidad\ComparacionTesoreria\ComparacionTesoreriaCalculator;
use Modules\Contabilidad\ComparacionTesoreria\ComparacionTesoreriaEntry;
use Modules\Contabilidad\ComparacionTesoreria\ComparacionTesoreriaSpreadsheet;
use Modules\Contabilidad\ComparacionTesoreria\ComparacionTesoreriaSource;
use Modules\Contabilidad\ComprobanteReportRequest;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Comparación > Comparar
 * traslados bancarios, pagos recaudos terceros and pagos otros egresos -
 * contabilidad. Replaces cont-comparartrasladosbancos.php,
 * cont-compararrecaudoterceros.php and cont-compararotrosegresos.php, which
 * now forward here; the three screens are one, told apart by the source
 * (ComparacionTesoreriaSource) their route renders and their requests post as
 * `fuente`. The rows come from Modules\Contabilidad\ComparacionTesoreria,
 * which reproduces the legacy endpoint. This controller only reads the
 * request and answers.
 */
class CompararTesoreriaContabilidadController extends Controller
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

    public function trasladosBancarios(): void
    {
        $this->reporte(ComparacionTesoreriaSource::BankTransfer);
    }

    public function recaudoTerceros(): void
    {
        $this->reporte(ComparacionTesoreriaSource::ThirdPartyPayment);
    }

    public function otrosEgresos(): void
    {
        $this->reporte(ComparacionTesoreriaSource::OtherDisbursement);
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
     * POST fuente (a ComparacionTesoreriaSource), fecha and fecha2 (Y-m-d; blank
     * takes the legacy default).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        $source = ComparacionTesoreriaSource::tryFrom((string) ($_POST['fuente'] ?? ''));
        if ($source === null) {
            $this->respond(['status' => false, 'msg' => 'La fuente de la comparación no es válida.']);
        }

        try {
            [$dateFrom, $dateTo] = $this->dateRange();
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $entries = (new ComparacionTesoreriaCalculator(Database::connection()))->calculate($source, new ComparacionBancoEgresoCriteria($dateFrom, $dateTo));
        $this->respond(['status' => true, 'data' => array_map(fn (ComparacionTesoreriaEntry $entry): array => $entry->toArray(), $entries)]);
    }

    /**
     * POST the filters of the last Comparar, fuente included: the Excel of
     * the whole report (see ComparacionTesoreriaSpreadsheet).
     */
    public function exportar(): void
    {
        $this->requirePermission();

        $source = ComparacionTesoreriaSource::tryFrom((string) ($_POST['fuente'] ?? ''));
        if ($source === null) {
            http_response_code(422);
            echo 'La fuente de la comparación no es válida.';
            die();
        }

        try {
            [$dateFrom, $dateTo] = $this->dateRange();
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $connection = Database::mysqli();
        (new ComparacionTesoreriaSpreadsheet(
            Issuer::current($connection),
            $source,
            $dateFrom,
            $dateTo,
            (new ComparacionTesoreriaCalculator(Database::connection()))->calculate($source, new ComparacionBancoEgresoCriteria($dateFrom, $dateTo)),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->download();
    }

    private function reporte(ComparacionTesoreriaSource $source): void
    {
        $this->requirePermission();

        $url = URL.self::URL_PATH.$source->routeSegment();
        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => $url],
            'excel' => ['mostrar' => true, 'funcion' => 'exportar()'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $url],
            'atras' => ['mostrar' => true, 'url' => URL.self::URL_PATH.'comparacion'],
        ];
        $data['titulo_pagina'] = $source->title();
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Herramientas/EstadoComprobantes/comparar_tesoreria_contabilidad.js';
        $data['fuente'] = $source;
        $data['url_reporte'] = $url;
        $this->view->getView($this, 'Contabilidad/Herramientas/EstadoComprobantes/CompararTesoreriaContabilidad/reporte', $data, true);
    }

    /**
     * The posted period. The legacy screen refused a first date after the last
     * one with a warning instead of listing nothing.
     *
     * @return array{0: string, 1: string}
     *
     * @throws InvalidArgumentException when a date is not valid or the period is inverted
     */
    private function dateRange(): array
    {
        [$dateFrom, $dateTo] = ComprobanteReportRequest::dateRange($_POST, $this->today());
        if ($dateFrom > $dateTo) {
            throw new InvalidArgumentException('La Fecha Inicial no puede ser mayor a la Fecha Final');
        }

        return [$dateFrom, $dateTo];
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
