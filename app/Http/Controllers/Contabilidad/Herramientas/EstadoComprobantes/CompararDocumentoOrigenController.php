<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\CuentaSearch;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenCalculator;
use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenEntry;
use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenRequest;
use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenSpreadsheet;
use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenSource;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Stylebook\Amounts;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Comparación > Comparar
 * ingresos liquidación - recaudo transferencia o ingresos internos,
 * liquidación ingresos - recibos de caja, obligación - egresos, egresos -
 * obligación, nómina - egresos hasta 2025 y nómina - egresos 2026. Replaces
 * cont-comparacion-liquidacion_ingresos.php,
 * cont-comparacion-liquidacion_ingresosb.php,
 * cont-comparacion-liquidacion_egreso.php,
 * cont-comparacion-egreso_liquidacion.php,
 * cont-comparacion-nomina_egreso_Old.php and
 * cont-comparacion-nomina_egreso.php (with its Excel
 * cont-comparacion-nomina_egreso_excel.php), which now forward here; the six
 * screens are one, told apart by the source (ComparacionDocumentoOrigenSource) their
 * route renders and their requests post as `fuente`. The rows come from
 * Modules\Contabilidad\ComparacionDocumentoOrigen, which reproduces the legacy pages.
 * This controller only reads the request and answers.
 */
class CompararDocumentoOrigenController extends Controller
{
    use EstadoComprobantesScreen;

    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/herramientas/estado-comprobantes/menu';

    private const array AMOUNTS = ['debit', 'credit', 'balance_before', 'balance_after', 'amount', 'difference'];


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

    public function liquidacionIngresos(): void
    {
        $this->reporte(ComparacionDocumentoOrigenSource::IncomeSettlement);
    }

    public function liquidacionIngresosRecibos(): void
    {
        $this->reporte(ComparacionDocumentoOrigenSource::IncomeSettlementReceipt);
    }

    public function obligacionEgresos(): void
    {
        $this->reporte(ComparacionDocumentoOrigenSource::PayableDisbursement);
    }

    public function egresosObligacion(): void
    {
        $this->reporte(ComparacionDocumentoOrigenSource::DisbursementPayable);
    }

    public function nominaEgresosHasta2025(): void
    {
        $this->reporte(ComparacionDocumentoOrigenSource::PayrollDisbursementUntil2025);
    }

    public function nominaEgresos(): void
    {
        $this->reporte(ComparacionDocumentoOrigenSource::PayrollDisbursement);
    }

    /**
     * The legacy default dates (January 1 of this year and today, in Bogota)
     * and, with POST cuenta, the account's name.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $today = $this->today();
        $account = trim((string) ($_POST['cuenta'] ?? ''));
        $this->respond([
            'status' => true,
            'fecha' => $today->format('Y').'-01-01',
            'fecha2' => $today->format('Y-m-d'),
            'nombre_cuenta' => $account === '' ? '' : (new LegacyNames(Database::mysqli()))->account($account),
        ]);
    }

    /**
     * POST buscar: the auxiliary accounts whose code starts with it or whose
     * name has it, each under the Mayor accounts above it (CuentaSearch).
     */
    public function getCuentas(): void
    {
        $this->requirePermission(json: true);

        $this->respond(['status' => true, 'data' => (new CuentaSearch(Database::connection()))->searchAuxiliaryWithParents((string) ($_POST['buscar'] ?? ''))]);
    }

    /**
     * POST fuente (a ComparacionDocumentoOrigenSource) and the filters (see
     * ComparacionDocumentoOrigenRequest).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        $source = ComparacionDocumentoOrigenSource::tryFrom((string) ($_POST['fuente'] ?? ''));
        if ($source === null) {
            $this->respond(['status' => false, 'msg' => 'La fuente de la comparación no es válida.']);
        }

        try {
            $criteria = ComparacionDocumentoOrigenRequest::criteria($_POST, $source, $this->today());
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $connection = Database::mysqli();
        $entries = (new ComparacionDocumentoOrigenCalculator(Database::connection(), new LegacyNames($connection)))->calculate($source, $criteria);
        $this->respond([
            'status' => true,
            'account_name' => $criteria->account === '' ? '' : (new LegacyNames($connection))->account($criteria->account),
            'data' => array_map($this->row(...), $entries),
        ]);
    }

    /**
     * POST the filters of the last Comparar, fuente included: the Excel of
     * the whole report (see ComparacionDocumentoOrigenSpreadsheet).
     */
    public function exportar(): void
    {
        $this->requirePermission();

        $source = ComparacionDocumentoOrigenSource::tryFrom((string) ($_POST['fuente'] ?? ''));
        if ($source === null) {
            http_response_code(422);
            echo 'La fuente de la comparación no es válida.';
            die();
        }

        try {
            $criteria = ComparacionDocumentoOrigenRequest::criteria($_POST, $source, $this->today());
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $connection = Database::mysqli();
        (new ComparacionDocumentoOrigenSpreadsheet(
            Issuer::current($connection),
            $source,
            $criteria,
            $criteria->account === '' ? '' : (new LegacyNames($connection))->account($criteria->account),
            (new ComparacionDocumentoOrigenCalculator(Database::connection(), new LegacyNames($connection)))->calculate($source, $criteria),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->download();
    }

    private function reporte(ComparacionDocumentoOrigenSource $source): void
    {
        $this->requirePermission();

        $this->screen($source->title(), $source->routeSegment(), 'comparacion', 'comparar_documento_origen.js', [
            'fuente' => $source->value,
            'vacio' => $source->emptyMessage(),
            'convenciones' => $this->legend($source->statuses()),
            'cruzado' => $source->crossedLabel(),
            'tipos' => array_map(
                static fn (int|string $value, array $group): array => ['value' => (string) $value, 'label' => $group['label']],
                array_keys($source->groups()),
                $source->groups(),
            ),
            'isNomina' => $source->isPayroll(),
            'hasSaldos' => $source->hasBalances(),
        ]);
    }

    /**
     * The movement with its amounts rounded; the ones it does not have stay
     * null, which the screen shows as a dash.
     *
     * @return array<string, mixed>
     */
    private function row(ComparacionDocumentoOrigenEntry $entry): array
    {
        $row = $entry->toArray();

        return Amounts::rounded($row, array_values(array_filter(self::AMOUNTS, static fn (string $key): bool => $row[$key] !== null)));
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
