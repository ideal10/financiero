<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\ComprobantesDescuadrados\ComprobantesDescuadradosCalculator;
use Modules\Contabilidad\ComprobantesDescuadrados\ComprobantesDescuadradosRequest;
use Modules\Contabilidad\ComprobantesDescuadradosCentroCosto\ComprobantesDescuadradosCentroCostoCalculator;
use Modules\Contabilidad\EstadoComprobantes\ComprobanteStatusReport;
use Modules\Contabilidad\EstadoComprobantes\ComprobanteStatusSpreadsheet;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Stylebook\Amounts;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Comprobantes descuadrados por centros de costo. Replaces
 * cont-compdescuadradoscc.php, which now forwards here; the rows come from
 * Modules\Contabilidad\ComprobantesDescuadradosCentroCosto, which reproduces the legacy
 * screen. The filters are those of Comprobantes descuadrados
 * (Modules\Contabilidad\ComprobantesDescuadrados). This controller only reads the request
 * and answers.
 */
class ComprobantesDescuadradosCentroCostoController extends Controller
{
    use EstadoComprobantesScreen;

    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/herramientas/estado-comprobantes/menu';

    private const array ENTRY_AMOUNTS = ['debit', 'credit'];

    private const array TOTALS = ['total_debits', 'total_credits'];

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

        $this->screen('Ver Comprobantes Descuadrados por Centro de Costo', 'comprobantes-descuadrados-centro-costo', 'estructura', 'comprobantes_descuadrados_centro_costo.js');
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
            'tipos' => (new ComprobantesDescuadradosCalculator(Database::connection()))->voucherTypes(),
            'fecha' => $today->format('Y').'-01-01',
            'fecha2' => $today->format('Y-m-d'),
        ]);
    }

    /**
     * POST the filters (see ComprobantesDescuadradosRequest).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            $today = new DateTimeImmutable('today', new DateTimeZone('America/Bogota'));
            $criteria = ComprobantesDescuadradosRequest::criteria($_POST, $today);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $result = (new ComprobantesDescuadradosCentroCostoCalculator(Database::connection()))->calculate($criteria);
        $report = Amounts::rounded($result->toArray(), self::TOTALS);
        $report['entries'] = array_map(static fn (array $entry): array => Amounts::rounded($entry, self::ENTRY_AMOUNTS), $report['entries']);
        $this->respond(['status' => true, 'data' => $report]);
    }

    /**
     * POST the filters of the last Buscar: the Excel of the whole report
     * (see ComprobanteStatusSpreadsheet).
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            $criteria = ComprobantesDescuadradosRequest::criteria($_POST, new DateTimeImmutable('today', new DateTimeZone('America/Bogota')));
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $connection = Database::mysqli();
        $calculator = new ComprobantesDescuadradosCentroCostoCalculator(Database::connection());
        (new ComprobanteStatusSpreadsheet(
            Issuer::current($connection),
            ComprobanteStatusReport::UnbalancedByCostCenter,
            ComprobanteStatusSpreadsheet::filterLabel($criteria->dateFrom, $criteria->dateTo, $criteria->voucherType, (new ComprobantesDescuadradosCalculator(Database::connection()))->voucherTypes()),
            $calculator->calculate($criteria)->toArray(),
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
