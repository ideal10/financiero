<?php

namespace App\Http\Controllers\Contabilidad\Reportes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\CuentaSearch;
use Modules\Contabilidad\CentroCostoRepository;
use Modules\Contabilidad\AuxiliarTerceroCuenta\AuxiliarTerceroCuentaCalculator;
use Modules\Contabilidad\AuxiliarTerceroCuenta\AuxiliarTerceroCuentaRequest;
use Modules\Contabilidad\AuxiliarTerceroCuenta\AuxiliarTerceroCuentaResult;
use Modules\Contabilidad\AuxiliarTerceroCuenta\AuxiliarTerceroCuentaSpreadsheet;
use Modules\Contabilidad\TerceroSearch;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Auxiliares > Auxiliar por tercero y cuenta. Replaces
 * cont-auxiliartercerocuenta.php, which now forwards here keeping its link
 * contract (`?cuenta=&tercero=&fini=&ffin=`); the numbers come from
 * Modules\Contabilidad\AuxiliarTerceroCuenta, which reproduces the legacy screen. This
 * controller only reads the request and answers.
 */
class AuxiliarTerceroCuentaController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/reportes/auxiliares/menu';

    private const string URL_PATH = '/contabilidad/reportes/auxiliar-tercero-cuenta';

    private const array ENTRY_AMOUNTS = ['balance_before', 'debit', 'credit', 'balance_after'];

    private const array TOTALS = ['opening_balance', 'total_debits', 'total_credits', 'closing_balance'];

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
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'csv' => ['mostrar' => true, 'funcion' => "exportar('csv')"],
            'atras' => ['mostrar' => true, 'url' => URL.'/contabilidad/reportes/auxiliares/menu'],
        ];
        $data['titulo_pagina'] = 'Auxiliar por tercero y cuenta';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['menu_option'] = self::OPTION;
        $data['js'] = 'Contabilidad/Reportes/auxiliar_tercero_cuenta.js';
        $this->view->getView($this, 'Contabilidad/Reportes/AuxiliarTerceroCuenta/reporte', $data, true);
    }

    /**
     * The cost centers and, with POST tercero, cuenta and cuenta2, their names.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $connection = Database::mysqli();
        $calculator = new AuxiliarTerceroCuentaCalculator(Database::connection(), new LegacyNames($connection));
        $name = fn (string $key, callable $lookup): string => ($value = trim((string) ($_POST[$key] ?? ''))) === '' ? '' : $lookup($value);
        $this->respond([
            'status' => true,
            'centros' => (new CentroCostoRepository(Database::connection()))->active(),
            'nombre_tercero' => $name('tercero', $calculator->thirdPartyName(...)),
            'nombre_cuenta' => $name('cuenta', $calculator->accountName(...)),
            'nombre_cuenta2' => $name('cuenta2', $calculator->accountName(...)),
        ]);
    }

    /**
     * POST the filters (see AuxiliarTerceroCuentaRequest).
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
        $this->respond(['status' => true, 'data' => $report]);
    }

    /**
     * POST the filters and formato (excel or csv). The legacy screen had no
     * PDF button.
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            $criteria = AuxiliarTerceroCuentaRequest::criteria($_POST);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }
        $connection = Database::mysqli();
        $result = (new AuxiliarTerceroCuentaCalculator(Database::connection(), new LegacyNames($connection)))->calculate($criteria);

        if (($_POST['formato'] ?? '') === 'csv') {
            $this->csv($result);
        }

        $spreadsheet = (new AuxiliarTerceroCuentaSpreadsheet(
            Issuer::current($connection),
            $criteria,
            $result,
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.AuxiliarTerceroCuentaSpreadsheet::FILE_NAME.'"');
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
    private function calculate(array $input): AuxiliarTerceroCuentaResult
    {
        return (new AuxiliarTerceroCuentaCalculator(Database::connection(), new LegacyNames(Database::mysqli())))->calculate(AuxiliarTerceroCuentaRequest::criteria($input));
    }

    /**
     * The CSV the legacy screen wrote on every query, headings included:
     * semicolons, two decimals with a comma. As there, the TERCERO column
     * holds the third party's name and SALDO ANT holds the new balance.
     */
    private function csv(AuxiliarTerceroCuentaResult $result): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment;filename="tercerocuenta.csv"');
        $amount = fn (float $value): string => number_format($value, 2, ',', '');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['FECHA', 'TIPO COMP', 'No COMP', 'CC', 'CUENTA', 'NOM CUENTA', 'TERCERO', 'DETALLE', 'SALDO ANT', 'DEBITO', 'CREDITO', 'SALDO'], ';', escape: '\\');
        foreach ($result->entries as $entry) {
            fputcsv($output, [
                $entry->date, $entry->voucherTypeName, $entry->voucherNumber, $entry->costCenter, $entry->account, $entry->accountName,
                $entry->thirdPartyName, $entry->detail, $amount($entry->balanceAfter), $amount($entry->debit), $amount($entry->credit), $amount($entry->balanceAfter),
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
