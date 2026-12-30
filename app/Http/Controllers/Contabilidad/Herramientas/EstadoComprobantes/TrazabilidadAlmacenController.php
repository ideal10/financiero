<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\ComprobanteReportRequest;
use Modules\Contabilidad\TrazabilidadAlmacen\TrazaRadicado;
use Modules\Contabilidad\TrazabilidadAlmacen\TrazaRadicadoCalculator;
use Modules\Contabilidad\TrazabilidadAlmacen\TrazaRadicadoSpreadsheet;
use Modules\Contabilidad\TrazabilidadAlmacen\TrazaEntradaAlmacen;
use Modules\Contabilidad\TrazabilidadAlmacen\TrazaEntradaAlmacenCalculator;
use Modules\Contabilidad\TrazabilidadAlmacen\TrazaEntradaAlmacenSpreadsheet;
use Modules\Contabilidad\TrazabilidadAlmacen\TrazabilidadAlmacenCriteria;
use Modules\Contabilidad\TrazabilidadAlmacen\TrazabilidadAlmacenReport;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Stylebook\Amounts;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Trazabilidad >
 * Trazabilidad documentos radicados stock de almacén and Trazabilidad
 * entradas almacén. Replaces cont-trazabilidadRadicados.php and
 * cont-trazabilidadEntradasAlmacen.php (with their endpoint
 * vue/cont-trazabilidadRadicados.php), which now forward here; the two
 * screens share the filters and the view, told apart by the report
 * (TrazabilidadAlmacenReport) their route renders and their requests post
 * as `reporte`. The rows come from Modules\Contabilidad\TrazabilidadAlmacen,
 * which reproduces the legacy endpoint. This controller only reads the
 * request and answers.
 */
class TrazabilidadAlmacenController extends Controller
{
    use EstadoComprobantesScreen;

    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/herramientas/estado-comprobantes/menu';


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

    public function radicados(): void
    {
        $this->reporte(TrazabilidadAlmacenReport::StockPurchases);
    }

    public function entradas(): void
    {
        $this->reporte(TrazabilidadAlmacenReport::WarehouseEntries);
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
     * POST reporte (a TrazabilidadAlmacenReport), fecha and fecha2 (Y-m-d;
     * blank takes the legacy default).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        $report = TrazabilidadAlmacenReport::tryFrom((string) ($_POST['reporte'] ?? ''));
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
            'data' => array_map($this->row(...), $this->traces($report, $criteria)),
        ]);
    }

    /**
     * POST the filters of the last Buscar, reporte included: the Excel of the
     * whole report (see TrazaRadicadoSpreadsheet and
     * TrazaEntradaAlmacenSpreadsheet).
     */
    public function exportar(): void
    {
        $this->requirePermission();

        $report = TrazabilidadAlmacenReport::tryFrom((string) ($_POST['reporte'] ?? ''));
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
        $traces = $this->traces($report, $criteria);
        $generatedAt = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
        $spreadsheet = $report === TrazabilidadAlmacenReport::StockPurchases
            ? new TrazaRadicadoSpreadsheet(Issuer::current($connection), $criteria, $traces, $generatedAt, Branding::logoPath())
            : new TrazaEntradaAlmacenSpreadsheet(Issuer::current($connection), $criteria, $traces, $generatedAt, Branding::logoPath());
        $spreadsheet->download();
    }

    /**
     * @return list<TrazaRadicado>|list<TrazaEntradaAlmacen>
     */
    private function traces(TrazabilidadAlmacenReport $report, TrazabilidadAlmacenCriteria $criteria): array
    {
        return $report === TrazabilidadAlmacenReport::StockPurchases
            ? (new TrazaRadicadoCalculator(Database::connection()))->calculate($criteria)
            : (new TrazaEntradaAlmacenCalculator(Database::connection()))->calculate($criteria);
    }

    private function reporte(TrazabilidadAlmacenReport $report): void
    {
        $this->requirePermission();

        $this->screen('Ver '.$report->title(), $report->routeSegment(), 'trazabilidad', 'trazabilidad_almacen.js', [
            'reporte' => $report->value,
            'vacio' => $report->emptyMessage(),
        ]);
    }

    /**
     * The posted period. The legacy pages listed nothing for an inverted
     * one; the new screen says why, as the other redesigned ones do.
     *
     * @throws InvalidArgumentException when a date is not valid or the period is inverted
     */
    private function criteria(): TrazabilidadAlmacenCriteria
    {
        [$dateFrom, $dateTo] = ComprobanteReportRequest::dateRange($_POST, $this->today());
        if ($dateFrom > $dateTo) {
            throw new InvalidArgumentException('La Fecha Inicial no puede ser mayor a la Fecha Final');
        }

        return new TrazabilidadAlmacenCriteria($dateFrom, $dateTo);
    }

    /**
     * The traced document with its amounts, and the ones of its documents, rounded.
     *
     * @return array<string, mixed>
     */
    private function row(TrazaRadicado|TrazaEntradaAlmacen $trace): array
    {
        if ($trace instanceof TrazaEntradaAlmacen) {
            return Amounts::rounded($trace->toArray(), ['amount']);
        }
        $row = Amounts::rounded($trace->toArray(), ['amount', 'payment_orders_total', 'warehouse_entries_total']);
        foreach (['payment_orders', 'warehouse_entries'] as $key) {
            $row[$key] = array_map(static fn (array $document): array => Amounts::rounded($document, ['amount']), $row[$key]);
        }

        return $row;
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
