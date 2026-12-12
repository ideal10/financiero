<?php

use App\Accounting\AccountSearch;
use App\Accounting\CostCenterRepository;
use App\Accounting\TrialBalance\TrialBalanceCalculator;
use App\Accounting\TrialBalance\TrialBalancePdf;
use App\Accounting\TrialBalance\TrialBalanceReport;
use App\Accounting\TrialBalance\TrialBalanceRequest;
use App\Accounting\TrialBalance\TrialBalanceResult;
use App\Accounting\TrialBalance\TrialBalanceSource;
use App\Accounting\TrialBalance\TrialBalanceSpreadsheet;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Reportes > Balance de prueba NICSP. Replaces
 * cont-balancepruebanicsp.php; the numbers come from
 * App\Accounting\TrialBalance, which reproduces the legacy screen. This
 * controller only reads the request and answers.
 */
class BalancePrueba extends Controllers
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'cont-balancepruebanicsp';

    private const string URL_PATH = '/contabilidad/reportes/balance-prueba';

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
            'csv' => ['mostrar' => true, 'funcion' => "exportar('csv')"],
        ];
        $data['titulo_pagina'] = 'Balance de prueba';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Reportes/balance_prueba.js';
        $this->view->getView($this, 'Contabilidad/Reportes/BalancePrueba/reporte', $data, true);
    }

    /**
     * The options of the filters: the account levels, the entity's cost
     * centers and the external entities.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $connection = Database::mysqli();
        $this->respond([
            'status' => true,
            'niveles' => array_keys((new TrialBalanceCalculator($connection))->levels()),
            'centros' => (new CostCenterRepository($connection))->active(ownEntityOnly: true),
            'externos' => TrialBalanceSource::externalEntities(),
        ]);
    }

    /**
     * POST the filters (see TrialBalanceRequest).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            $result = $this->calculate(TrialBalanceRequest::fromInput($_POST));
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $amounts = ['opening_balance', 'debits', 'credits', 'closing_balance'];
        $report = $result->toArray();
        $this->respond([
            'status' => true,
            'lines' => array_map(fn (array $line): array => $this->withFormatted($line, $amounts), $report['lines']),
            'totals' => $this->withFormatted($report['totals'], $amounts),
        ]);
    }

    /**
     * POST the filters and formato (pdf, excel or csv): the report as a file.
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            $request = TrialBalanceRequest::fromInput($_POST);
            $result = $this->calculate($request);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $connection = Database::mysqli();
        $criteria = $request->criteria;
        $costCenter = $request->externalCode !== '' ? (new CostCenterRepository($connection))->activeName($request->externalCode) ?? '' : '';
        $report = TrialBalanceReport::fromResult(
            $result,
            $criteria->accountFrom,
            $criteria->accountTo,
            date('d/m/Y', (int) strtotime($criteria->dateFrom)),
            date('d/m/Y', (int) strtotime($criteria->dateTo)),
            $costCenter,
        );

        match ($_POST['formato'] ?? '') {
            'excel' => $this->excel($report, $connection),
            'csv' => $this->csv($result, $criteria->level),
            default => $this->pdf($report, $connection),
        };
    }

    private function calculate(TrialBalanceRequest $request): TrialBalanceResult
    {
        $source = TrialBalanceSource::resolve($request->source, $request->externalCode);

        return (new TrialBalanceCalculator(Database::mysqli()))->calculate($request->criteria, $source->ledgers, $source->aggregate);
    }

    private function pdf(TrialBalanceReport $report, mysqli $connection): never
    {
        date_default_timezone_set('America/Bogota');
        $pdf = new TrialBalancePdf(
            Issuer::current($connection),
            $report,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            date('d/m/Y H:i'),
        );
        $pdf->render()->Output('balance_de_prueba.pdf', 'I');
        die();
    }

    private function excel(TrialBalanceReport $report, mysqli $connection): never
    {
        date_default_timezone_set('America/Bogota');
        $spreadsheet = (new TrialBalanceSpreadsheet(Issuer::current($connection), $report, date('d/m/Y H:i'), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.TrialBalanceSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * The CSV the legacy screen wrote on every query: semicolons, three
     * decimals with a comma.
     */
    private function csv(TrialBalanceResult $result, int $level): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment;filename=\"balanceprueba-nivel{$level}.csv\"");
        $amount = fn (float $value): string => number_format($value, 3, ',', '');
        echo "CODIGO;CUENTA;SALDO ANTERIOR;DEBITO;CREDITO;SALDO FINAL\r\n";
        foreach ($result->lines as $line) {
            echo implode(';', [$line->accountCode, $line->accountName, $amount($line->openingBalance), $amount($line->debits), $amount($line->credits), $amount($line->closingBalance)])."\r\n";
        }
        die();
    }

    /**
     * POST buscar: the auxiliary accounts whose code starts with it or whose name
     * has it, each under the Mayor accounts above it (AccountSearch).
     */
    public function getCuentas(): void
    {
        $this->requirePermission(json: true);

        $this->respond(['status' => true, 'data' => (new AccountSearch(Database::mysqli()))->searchAuxiliaryWithParents((string) ($_POST['buscar'] ?? ''))]);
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
