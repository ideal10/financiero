<?php

namespace App\Http\Controllers\Contabilidad\Reportes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaCalculator;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaCriteria;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaPdf;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaRequest;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaResult;
use Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaSpreadsheet;
use Modules\Contabilidad\CuentaSearch;
use Modules\Contabilidad\CentroCostoRepository;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Auxiliares > Auxiliar por cuenta. Replaces
 * cont-auxiliarcuenta.php, which now forwards here keeping its link contract
 * (`?cod=&fec=&fec1=`); the numbers come from Modules\Contabilidad\AuxiliarCuenta,
 * which reproduces the legacy screen. This controller only reads the request
 * and answers.
 */
class AuxiliarCuentaController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/reportes/auxiliares/menu';

    private const string URL_PATH = '/contabilidad/reportes/auxiliar-cuenta';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:contabilidad/reportes/auxiliares/menu');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * Legacy pages (balances, conciliación) still open the report with the
     * links of the deleted cont-auxiliarcuenta.php (?cod=&fec=dd/mm/yyyy&fec1=):
     * they are sent on with the filters this screen reads.
     */
    public function reporte(): void
    {
        $this->requirePermission();

        if (isset($_GET['cod']) || isset($_GET['fec']) || isset($_GET['fec1'])) {
            $filters = AuxiliarCuentaRequest::fromLegacyLink($_GET);
            header('Location: '.URL.self::URL_PATH.($filters === [] ? '' : '?'.http_build_query($filters)));
            die();
        }

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'otros_botones' => [[
                'titulo' => 'Exportar Excel Ant',
                'evento' => '@click',
                'funcion' => "exportar('excel_detallado')",
                'icono' => '',
            ]],
            'atras' => ['mostrar' => true, 'url' => URL.'/contabilidad/reportes/auxiliares/menu'],
        ];
        $data['titulo_pagina'] = 'Auxiliar por cuenta';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['menu_option'] = self::OPTION;
        $data['js'] = 'Contabilidad/Reportes/auxiliar_cuenta.js';
        $this->view->getView($this, 'Contabilidad/Reportes/AuxiliarCuenta/reporte', $data, true);
    }

    /**
     * The cost centers and, with POST cuenta, the account's name.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $connection = Database::mysqli();
        $account = trim((string) ($_POST['cuenta'] ?? ''));
        $this->respond([
            'status' => true,
            'centros' => (new CentroCostoRepository(Database::connection()))->active(),
            'nombre_cuenta' => $account === '' ? '' : (new AuxiliarCuentaCalculator(Database::connection(), new LegacyNames($connection)))->accountName($account),
        ]);
    }

    /**
     * POST the filters (see AuxiliarCuentaRequest).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            $ledger = $this->calculate($_POST);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $report = $ledger->toArray();
        $report['entries'] = array_map(fn (array $entry): array => $this->withFormatted($entry, ['balance_before', 'debit', 'credit', 'balance_after']), $report['entries']);
        $this->respond([
            'status' => true,
            ...$this->withFormatted($report, ['opening_balance', 'total_debits', 'total_credits', 'closing_balance']),
        ]);
    }

    /**
     * POST the filters and formato (excel or excel_detallado): the Excel of
     * the ledger, recalculated with the filters of the last Generar.
     */
    public function exportar(): void
    {
        $this->requirePermission();

        [$criteria, $ledger] = $this->exportedLedger();
        $connection = Database::mysqli();
        $spreadsheet = new AuxiliarCuentaSpreadsheet(
            Issuer::current($connection),
            $criteria,
            $ledger,
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        );
        $detailed = (string) ($_POST['formato'] ?? '') === 'excel_detallado';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.($detailed ? AuxiliarCuentaSpreadsheet::DETAILED_FILE_NAME : AuxiliarCuentaSpreadsheet::FILE_NAME).'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($detailed ? $spreadsheet->buildDetailed() : $spreadsheet->build(), 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST the filters: the PDF of the ledger (AuxiliarCuentaPdf), which
     * replaces the legacy pdfauxiliarcuentacon.php for this screen.
     */
    public function pdf(): void
    {
        $this->requirePermission();

        [$criteria, $ledger] = $this->exportedLedger();
        $pdf = (new AuxiliarCuentaPdf(
            Issuer::current(Database::mysqli()),
            $criteria,
            $ledger,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
        ))->build();
        $pdf->render()->Output(AuxiliarCuentaPdf::FILE_NAME, 'I');
        die();
    }

    /**
     * The criteria and the ledger of the posted filters, or a 422 with the
     * message when they are wrong.
     *
     * @return array{AuxiliarCuentaCriteria, AuxiliarCuentaResult}
     */
    private function exportedLedger(): array
    {
        try {
            $criteria = AuxiliarCuentaRequest::criteria($_POST);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        return [$criteria, (new AuxiliarCuentaCalculator(Database::connection(), new LegacyNames(Database::mysqli())))->calculate($criteria)];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function calculate(array $input): AuxiliarCuentaResult
    {
        return (new AuxiliarCuentaCalculator(Database::connection(), new LegacyNames(Database::mysqli())))->calculate(AuxiliarCuentaRequest::criteria($input));
    }

    /**
     * POST buscar: the auxiliary accounts whose code starts with it or whose name
     * has it, each under the Mayor accounts above it (CuentaSearch).
     */
    public function getCuentas(): void
    {
        $this->requirePermission(json: true);

        $this->respond(['status' => true, 'data' => (new CuentaSearch(Database::connection()))->searchAuxiliaryWithParents((string) ($_POST['buscar'] ?? ''))]);
    }

    /**
     * Adds "{key}_formato" with each amount as the legacy screen showed it
     * (number_format: two decimals, comma thousands), so the half cents round
     * as PHP rounds them.
     *
     * @param  array<string, mixed>  $row
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    private function withFormatted(array $row, array $keys): array
    {
        foreach ($keys as $key) {
            $row["{$key}_formato"] = number_format((float) $row[$key], 2);
        }

        return $row;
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
