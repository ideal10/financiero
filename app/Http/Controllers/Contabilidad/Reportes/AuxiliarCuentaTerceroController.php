<?php

namespace App\Http\Controllers\Contabilidad\Reportes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\CuentaSearch;
use Modules\Contabilidad\CentroCostoRepository;
use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroCalculator;
use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroPdf;
use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroRequest;
use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroResult;
use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroSpreadsheet;
use Modules\Contabilidad\TerceroSearch;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Auxiliares > Auxiliar por cuenta y tercero. Replaces
 * cont-auxiliarcuentatercero.php, which now forwards here keeping its link
 * contract (`?cod=&fec=&fec1=`); the numbers come from
 * Modules\Contabilidad\AuxiliarCuentaTercero, which reproduces the legacy screen. This
 * controller only reads the request and answers.
 */
class AuxiliarCuentaTerceroController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/reportes/auxiliares/menu';

    private const string URL_PATH = '/contabilidad/reportes/auxiliar-cuenta-tercero';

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
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'csv' => ['mostrar' => true, 'funcion' => "exportar('csv')"],
            'atras' => ['mostrar' => true, 'url' => URL.'/contabilidad/reportes/auxiliares/menu'],
        ];
        $data['titulo_pagina'] = 'Auxiliar por cuenta y tercero';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['menu_option'] = self::OPTION;
        $data['js'] = 'Contabilidad/Reportes/auxiliar_cuenta_tercero.js';
        $this->view->getView($this, 'Contabilidad/Reportes/AuxiliarCuentaTercero/reporte', $data, true);
    }

    /**
     * The cost centers and, with POST cuenta, cuenta2 and tercero, their names.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $connection = Database::mysqli();
        $calculator = new AuxiliarCuentaTerceroCalculator($connection);
        $name = fn (string $key, callable $lookup): string => ($value = trim((string) ($_POST[$key] ?? ''))) === '' ? '' : $lookup($value);
        $this->respond([
            'status' => true,
            'centros' => (new CentroCostoRepository(Database::connection()))->active(),
            'nombre_cuenta' => $name('cuenta', $calculator->accountName(...)),
            'nombre_cuenta2' => $name('cuenta2', $calculator->accountName(...)),
            'nombre_tercero' => $name('tercero', $calculator->thirdPartyName(...)),
        ]);
    }

    /**
     * POST the filters (see AuxiliarCuentaTerceroRequest).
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
        $totals = [
            'opening_balance' => $report['total_opening_balance'],
            'debits' => $report['total_debits'],
            'credits' => $report['total_credits'],
            'closing_balance' => $report['total_closing_balance'],
        ];
        $this->respond([
            'status' => true,
            'lines' => array_map(fn (array $line): array => $this->withFormatted($line, self::AMOUNTS), $report['lines']),
            'totals' => $this->withFormatted($totals, self::AMOUNTS),
        ]);
    }

    /**
     * POST the filters and formato (excel, pdf or csv): the report recomputed
     * with the filters of the last Generar.
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            $criteria = AuxiliarCuentaTerceroRequest::criteria($_POST);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }
        $connection = Database::mysqli();
        $result = (new AuxiliarCuentaTerceroCalculator($connection))->calculate($criteria);
        $format = (string) ($_POST['formato'] ?? '');

        if ($format === 'csv') {
            $this->csv($result);
        }

        $now = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');

        if ($format === 'pdf') {
            $pdf = (new AuxiliarCuentaTerceroPdf(
                Issuer::current($connection),
                $criteria,
                $result,
                Branding::logoPath(),
                (string) ($_SESSION['nickusu'] ?? ''),
                (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                $now,
            ))->build();
            $pdf->render()->Output(AuxiliarCuentaTerceroPdf::FILE_NAME, 'I');
            die();
        }

        $spreadsheet = (new AuxiliarCuentaTerceroSpreadsheet(Issuer::current($connection), $criteria, $result, $now, Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.AuxiliarCuentaTerceroSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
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
     * POST buscar: the active third parties whose document or name has it.
     */
    public function getTerceros(): void
    {
        $this->requirePermission(json: true);

        $this->respond(['status' => true, 'data' => (new TerceroSearch(Database::connection()))->search((string) ($_POST['buscar'] ?? ''))]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function calculate(array $input): AuxiliarCuentaTerceroResult
    {
        return (new AuxiliarCuentaTerceroCalculator(Database::mysqli()))->calculate(AuxiliarCuentaTerceroRequest::criteria($input));
    }

    /**
     * The CSV the legacy screen wrote on every query, headings included:
     * semicolons, two decimals with a comma.
     */
    private function csv(AuxiliarCuentaTerceroResult $result): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment;filename="cuentatercero.csv"');
        $amount = fn (float $value): string => number_format($value, 2, ',', '');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['CUENTA', 'CONCEPTO', 'TERCERO', 'CREDITO', 'SALDO INICIAL', 'DEBITOS', 'CREDITOS', 'SALDO'], ';', escape: '\\');
        foreach ($result->lines as $line) {
            fputcsv($output, [
                $line->account, $line->accountName, $line->thirdParty, $line->thirdPartyName,
                $amount($line->openingBalance), $amount($line->debits), $amount($line->credits), $amount($line->closingBalance),
            ], ';', escape: '\\');
        }
        fclose($output);
        die();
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
