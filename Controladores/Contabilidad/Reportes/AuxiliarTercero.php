<?php

use App\Accounting\CostCenterRepository;
use App\Accounting\ThirdPartyMovements\ThirdPartyMovementsCalculator;
use App\Accounting\ThirdPartyMovements\ThirdPartyMovementsRequest;
use App\Accounting\ThirdPartyMovements\ThirdPartyMovementsResult;
use App\Accounting\ThirdPartyMovements\ThirdPartyMovementsSpreadsheet;
use App\Accounting\ThirdPartySearch;
use App\Accounting\UserFiscalYear;
use App\Database;
use App\Pdf\Issuer;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Auxiliares > Auxiliar por tercero. Replaces
 * cont-auxiliartercero.php, which now forwards here; the numbers come from
 * App\Accounting\ThirdPartyMovements, which reproduces the legacy screen.
 * This controller only reads the request and answers.
 */
class AuxiliarTercero extends Controllers
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'cont-auxiliarescontabilidad';

    private const string URL_PATH = '/contabilidad/reportes/auxiliar-tercero';

    private const array ENTRY_AMOUNTS = ['balance_before', 'debit', 'credit', 'balance_after'];

    private const array TOTALS = ['opening_balance', 'total_debits', 'total_credits', 'closing_balance'];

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
            'nuevo' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'atras' => ['mostrar' => true, 'url' => URL.'/contabilidad/reportes/auxiliares/menu'],
        ];
        $data['titulo_pagina'] = 'Auxiliar por tercero';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Reportes/auxiliar_tercero.js';
        $this->view->getView($this, 'Contabilidad/Reportes/AuxiliarTercero/reporte', $data, true);
    }

    /**
     * The cost centers and, with POST tercero, its name.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $connection = Database::mysqli();
        $thirdParty = trim((string) ($_POST['tercero'] ?? ''));
        $this->respond([
            'status' => true,
            'centros' => (new CostCenterRepository($connection))->active(),
            'nombre_tercero' => $thirdParty === '' ? '' : (new ThirdPartyMovementsCalculator($connection))->thirdPartyName($thirdParty),
        ]);
    }

    /**
     * POST the filters (see ThirdPartyMovementsRequest).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            $result = $this->calculate($_POST);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $report = $this->withFormatted($result->toArray(), self::TOTALS);
        $report['entries'] = array_map(fn (array $entry): array => $this->withFormatted($entry, self::ENTRY_AMOUNTS), $report['entries']);
        $report['exported_totals'] = $result->exportedTotals();
        $this->respond(['status' => true, 'data' => $report]);
    }

    /**
     * POST the filters to get the Excel. The PDF is pdfauxiliarcuentacon.php,
     * which every auxiliary screen posts to.
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            $result = $this->calculate($_POST);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $period = trim((string) ($_POST['fecha'] ?? '')).' - '.trim((string) ($_POST['fecha2'] ?? ''));
        $spreadsheet = (new ThirdPartyMovementsSpreadsheet(Issuer::current(Database::mysqli()), $result, $period))->build();
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="'.ThirdPartyMovementsSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xls')->save('php://output');
        die();
    }

    /**
     * POST buscar: the active third parties whose document or name has it.
     */
    public function getTerceros(): void
    {
        $this->requirePermission(json: true);

        $this->respond(['status' => true, 'data' => (new ThirdPartySearch(Database::mysqli()))->search((string) ($_POST['buscar'] ?? ''))]);
    }

    /**
     * The opening balance starts on the signed-in user's fiscal year, as the
     * legacy screen's `vigencia_usuarios()` did.
     *
     * @param  array<string, mixed>  $input
     */
    private function calculate(array $input): ThirdPartyMovementsResult
    {
        $connection = Database::mysqli();
        $fiscalYear = (new UserFiscalYear($connection))->of((string) ($_SESSION['cedulausu'] ?? ''));

        return (new ThirdPartyMovementsCalculator($connection))->calculate(ThirdPartyMovementsRequest::criteria($input, $fiscalYear));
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
