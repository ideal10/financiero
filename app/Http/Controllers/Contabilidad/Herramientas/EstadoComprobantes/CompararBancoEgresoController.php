<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCalculator;
use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria;
use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoEntry;
use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoStatus;
use Modules\Contabilidad\ComprobanteReportRequest;
use App\Database;
use App\Stylebook\Amounts;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Comparación >
 * Comparar valor banco - egreso neto. Replaces cont-comparabancoegreso.php,
 * which now forwards here; the rows come from
 * Modules\Contabilidad\ComparacionBancoEgreso, which reproduces the legacy screen.
 * This controller only reads the request and answers.
 */
class CompararBancoEgresoController extends Controller
{
    use EstadoComprobantesScreen;

    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/herramientas/estado-comprobantes/menu';

    private const array AMOUNTS = ['treasury_amount', 'accounting_amount', 'difference'];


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

        $this->screen('Comparar valor banco - egreso neto', 'comparar-banco-egreso', 'comparacion', 'comparar_banco_egreso.js', [
            'controlador' => 'CompararBancoEgreso',
            'vacio' => 'No hay egresos en el periodo.',
            'convenciones' => $this->legend([ComparacionBancoEgresoStatus::Reversed, ComparacionBancoEgresoStatus::Difference, ComparacionBancoEgresoStatus::WithoutFunds, ComparacionBancoEgresoStatus::Annulled]),
        ], hasExcel: false);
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

        $entries = (new ComparacionBancoEgresoCalculator(Database::connection()))->calculate(new ComparacionBancoEgresoCriteria($dateFrom, $dateTo));
        $this->respond(['status' => true, 'data' => array_map(static fn (ComparacionBancoEgresoEntry $entry): array => Amounts::rounded($entry->toArray(), self::AMOUNTS), $entries)]);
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
