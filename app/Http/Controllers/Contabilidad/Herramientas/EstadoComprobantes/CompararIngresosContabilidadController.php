<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria;
use Modules\Contabilidad\ComparacionIngresos\ComparacionIngresosCalculator;
use Modules\Contabilidad\ComparacionIngresos\ComparacionIngresosEntry;
use Modules\Contabilidad\ComparacionIngresos\ComparacionIngresosSpreadsheet;
use Modules\Contabilidad\ComparacionIngresos\ComparacionIngresosSource;
use Modules\Contabilidad\ComprobanteReportRequest;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Comparación > Comparar
 * ingresos internos, recaudo por clasificar, recaudo por transferencias, otros
 * recaudos, retenciones ICA, liquidación ingresos internos and liquidación
 * recaudo transferencia - contabilidad. Replaces
 * cont-comparacion-ingresosInternos-contabilidad.php,
 * cont-comparacion-ingresosClasificar-contabilidad.php,
 * cont-comparacion-ingresosTransferencias-contabilidad.php,
 * cont-comparacion-otrosRecaudos-contabilidad.php,
 * cont-comparacion-retencionica-contabilidad.php,
 * cont-comparacion-liquidacionIngresosInternos.php and
 * cont-comparacion-liquidacionRecaudoTransferencia.php, which now forward
 * here; the seven screens are one, told apart by the source
 * (ComparacionIngresosSource) their route renders and their requests post as
 * `fuente`. The rows come from Modules\Contabilidad\ComparacionIngresos, which
 * reproduces the legacy pages.
 * This controller only reads the request and answers.
 */
class CompararIngresosContabilidadController extends Controller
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

    public function ingresosInternos(): void
    {
        $this->reporte(ComparacionIngresosSource::InternalIncome);
    }

    public function recaudoPorClasificar(): void
    {
        $this->reporte(ComparacionIngresosSource::UnclassifiedCollection);
    }

    public function recaudoTransferencias(): void
    {
        $this->reporte(ComparacionIngresosSource::TransferCollection);
    }

    public function otrosRecaudos(): void
    {
        $this->reporte(ComparacionIngresosSource::OtherCollection);
    }

    public function retencionesIca(): void
    {
        $this->reporte(ComparacionIngresosSource::IcaWithholding);
    }

    public function liquidacionIngresosInternos(): void
    {
        $this->reporte(ComparacionIngresosSource::InternalIncomeLiquidation);
    }

    public function liquidacionRecaudoTransferencia(): void
    {
        $this->reporte(ComparacionIngresosSource::TransferCollectionLiquidation);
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
     * POST fuente (an ComparacionIngresosSource), fecha and fecha2 (Y-m-d; blank
     * takes the legacy default).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        $source = ComparacionIngresosSource::tryFrom((string) ($_POST['fuente'] ?? ''));
        if ($source === null) {
            $this->respond(['status' => false, 'msg' => 'La fuente de la comparación no es válida.']);
        }

        try {
            [$dateFrom, $dateTo] = $this->dateRange();
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $entries = (new ComparacionIngresosCalculator(Database::connection()))->calculate($source, new ComparacionBancoEgresoCriteria($dateFrom, $dateTo));
        $this->respond(['status' => true, 'data' => array_map(fn (ComparacionIngresosEntry $entry): array => $entry->toArray(), $entries)]);
    }

    /**
     * POST the filters of the last Comparar, fuente included: the Excel of
     * the whole report (see ComparacionIngresosSpreadsheet).
     */
    public function exportar(): void
    {
        $this->requirePermission();

        $source = ComparacionIngresosSource::tryFrom((string) ($_POST['fuente'] ?? ''));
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
        (new ComparacionIngresosSpreadsheet(
            Issuer::current($connection),
            $source,
            $dateFrom,
            $dateTo,
            (new ComparacionIngresosCalculator(Database::connection()))->calculate($source, new ComparacionBancoEgresoCriteria($dateFrom, $dateTo)),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->download();
    }

    private function reporte(ComparacionIngresosSource $source): void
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
        $data['js'] = 'Contabilidad/Herramientas/EstadoComprobantes/comparar_ingresos_contabilidad.js';
        $data['fuente'] = $source;
        $data['url_reporte'] = $url;
        $this->view->getView($this, 'Contabilidad/Herramientas/EstadoComprobantes/CompararIngresosContabilidad/reporte', $data, true);
    }

    /**
     * The posted period. The legacy screens refused a first date after the
     * last one with a warning instead of listing nothing.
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
