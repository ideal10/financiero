<?php

namespace App\Http\Controllers\Contabilidad\Reportes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use mysqli;
use Modules\Contabilidad\CuentaSearch;
use Modules\Contabilidad\CentroCostoRepository;
use Modules\Contabilidad\BalancePrueba\BalancePruebaCriteria;
use Modules\Contabilidad\BalancePruebaTerceros\BalancePruebaTercerosCalculator;
use Modules\Contabilidad\BalancePruebaTerceros\BalancePruebaTercerosPdf;
use Modules\Contabilidad\BalancePruebaTerceros\BalancePruebaTercerosRequest;
use Modules\Contabilidad\BalancePruebaTerceros\BalancePruebaTercerosResult;
use Modules\Contabilidad\BalancePruebaTerceros\BalancePruebaTercerosSpreadsheet;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Auxiliares > Balance de prueba por tercero. Replaces
 * cont-balanceportercero.php, which now forwards here; the numbers come from
 * Modules\Contabilidad\BalancePruebaTerceros, which reproduces the legacy
 * screen. This controller only reads the request and answers.
 */
class BalancePruebaTercerosController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/reportes/auxiliares/menu';

    private const string URL_PATH = '/contabilidad/reportes/balance-prueba-terceros';

    private const array AMOUNTS = ['opening_balance', 'debits', 'credits', 'closing_balance'];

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

    public function reporte(): void
    {
        $this->requirePermission();

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'csv' => ['mostrar' => true, 'funcion' => "exportar('csv')"],
            'atras' => ['mostrar' => true, 'url' => URL.'/contabilidad/reportes/auxiliares/menu'],
        ];
        $data['titulo_pagina'] = 'Balance de prueba por tercero';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['menu_option'] = self::OPTION;
        $data['js'] = 'Contabilidad/Reportes/balance_prueba_terceros.js';
        $this->view->getView($this, 'Contabilidad/Reportes/BalancePruebaTerceros/reporte', $data, true);
    }

    /**
     * The options of the filters: the account levels and the entity's own
     * cost centers.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $connection = Database::mysqli();
        $this->respond([
            'status' => true,
            'niveles' => array_keys((new BalancePruebaTercerosCalculator($connection))->levels()),
            'centros' => (new CentroCostoRepository(Database::connection()))->active(ownEntityOnly: true),
        ]);
    }

    /**
     * POST the filters (see BalancePruebaTercerosRequest).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            $result = $this->calculate($_POST);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $report = $result->toArray();
        $this->respond([
            'status' => true,
            'lines' => array_map(fn (array $line): array => [
                ...$this->withFormatted($line, self::AMOUNTS),
                'third_parties' => array_map(fn (array $thirdParty): array => $this->withFormatted($thirdParty, ['debits', 'credits']), $line['third_parties']),
            ], $report['lines']),
            'totals' => $this->withFormatted($report['totals'], self::AMOUNTS),
        ]);
    }

    /**
     * POST the filters and formato (pdf, excel or csv): the report as a file.
     * The CSV keeps the legacy screen's layout.
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            $criteria = BalancePruebaTercerosRequest::criteria($_POST);
            $result = $this->calculate($_POST);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $connection = Database::mysqli();
        match ($_POST['formato'] ?? '') {
            'excel' => $this->excel($result, $criteria, $connection),
            'csv' => $this->csv($result, $criteria->level),
            default => $this->pdf($result, $criteria, $connection),
        };
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function calculate(array $input): BalancePruebaTercerosResult
    {
        return (new BalancePruebaTercerosCalculator(Database::mysqli()))->calculate(BalancePruebaTercerosRequest::criteria($input));
    }

    private function pdf(BalancePruebaTercerosResult $result, BalancePruebaCriteria $criteria, mysqli $connection): never
    {
        $pdf = (new BalancePruebaTercerosPdf(
            Issuer::current($connection),
            $result,
            $criteria,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now(),
        ))->build();
        $pdf->render()->Output(BalancePruebaTercerosPdf::FILE_NAME, 'I');
        die();
    }

    private function excel(BalancePruebaTercerosResult $result, BalancePruebaCriteria $criteria, mysqli $connection): never
    {
        $spreadsheet = (new BalancePruebaTercerosSpreadsheet(Issuer::current($connection), $result, $criteria, $this->now(), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.BalancePruebaTercerosSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * When the file is made, in Bogotá time, as the exports print it.
     */
    private function now(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
    }

    /**
     * The CSV the legacy screen wrote on every query: semicolons, three
     * decimals with a comma, and the rows of BalancePruebaTercerosResult::csvRows().
     */
    private function csv(BalancePruebaTercerosResult $result, int $level): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment;filename=\"balanceprueba-nivel{$level}.csv\"");
        $amount = fn (float $value): string => number_format($value, 3, ',', '');
        echo "CODIGO;CUENTA;SALDO ANTERIOR;DEBITO;CREDITO;SALDO FINAL\r\n";
        foreach ($result->csvRows() as $line) {
            echo implode(';', [$line->accountCode, $line->accountName, $amount($line->openingBalance), $amount($line->debits), $amount($line->credits), $amount($line->closingBalance)])."\r\n";
        }
        die();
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
