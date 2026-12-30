<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria;
use Modules\Contabilidad\ComparacionNomina\ComparacionNominaCalculator;
use Modules\Contabilidad\ComparacionNomina\ComparacionNominaEntry;
use Modules\Contabilidad\ComparacionNomina\ComparacionNominaSpreadsheet;
use Modules\Contabilidad\ComparacionNomina\ComparacionNominaSource;
use Modules\Contabilidad\ComprobanteReportRequest;
use Modules\Contabilidad\LegacyNames;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Stylebook\Amounts;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Comparación > Comparar
 * liquidación de nómina (hasta 2025 and 2026) and egreso de nómina 2026 -
 * contabilidad. Replaces cont-comparacion-liquidacionNomina.php,
 * cont-comparacion-liquidacionNomina2026.php and
 * cont-comparacion-egresoNomina2026.php, which now forward here; the three
 * screens are one, told apart by the source (ComparacionNominaSource) their route
 * renders and their requests post as `fuente`. The rows come from
 * Modules\Contabilidad\ComparacionNomina, which reproduces the legacy pages.
 * This controller only reads the request and answers.
 */
class CompararNominaContabilidadController extends Controller
{
    use EstadoComprobantesScreen;

    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/herramientas/estado-comprobantes/menu';

    private const array AMOUNTS = ['payroll_amount', 'voucher_amount', 'difference'];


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

    public function liquidacionNomina(): void
    {
        $this->reporte(ComparacionNominaSource::PayrollSettlement);
    }

    public function liquidacionNomina2026(): void
    {
        $this->reporte(ComparacionNominaSource::PayrollSettlement2026);
    }

    public function egresoNomina2026(): void
    {
        $this->reporte(ComparacionNominaSource::PayrollDisbursement2026);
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
     * POST fuente (a ComparacionNominaSource), fecha and fecha2 (Y-m-d; blank
     * takes the legacy default) and, in the 2026 sources, estado (1 Todos,
     * 2 Con diferencias).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        $source = ComparacionNominaSource::tryFrom((string) ($_POST['fuente'] ?? ''));
        if ($source === null) {
            $this->respond(['status' => false, 'msg' => 'La fuente de la comparación no es válida.']);
        }

        try {
            [$dateFrom, $dateTo] = $this->dateRange();
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $entries = (new ComparacionNominaCalculator(Database::connection(), new LegacyNames(Database::mysqli())))->calculate($source, new ComparacionBancoEgresoCriteria($dateFrom, $dateTo), $this->onlyDifferences());
        $this->respond(['status' => true, 'data' => array_map(static fn (ComparacionNominaEntry $entry): array => Amounts::rounded($entry->toArray(), self::AMOUNTS), $entries)]);
    }

    /**
     * POST the filters of the last Comparar, fuente and estado included: the
     * Excel of the whole report (see ComparacionNominaSpreadsheet).
     */
    public function exportar(): void
    {
        $this->requirePermission();

        $source = ComparacionNominaSource::tryFrom((string) ($_POST['fuente'] ?? ''));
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
        (new ComparacionNominaSpreadsheet(
            Issuer::current($connection),
            $source,
            $dateFrom,
            $dateTo,
            (new ComparacionNominaCalculator(Database::connection(), new LegacyNames($connection)))->calculate($source, new ComparacionBancoEgresoCriteria($dateFrom, $dateTo), $this->onlyDifferences()),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->download();
    }

    private function reporte(ComparacionNominaSource $source): void
    {
        $this->requirePermission();

        $this->screen($source->title(), $source->routeSegment(), 'comparacion', 'comparar_nomina_contabilidad.js', [
            'fuente' => $source->value,
            'vacio' => $source->emptyMessage(),
            'convenciones' => $this->legend($source->statuses()),
            'columnas' => ['id' => $source->idLabel(), 'valor' => $source->amountLabel()],
            'hasStateFilter' => $source->hasStateFilter(),
        ]);
    }

    /**
     * The Estado filter: only the documents with a difference, which the
     * calculator applies to the sources that have it. As the legacy pages
     * did, any value other than 1 (compared loosely) means Con diferencias.
     */
    private function onlyDifferences(): bool
    {
        return ! ((string) ($_POST['estado'] ?? '1') == '1');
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
