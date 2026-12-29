<?php

namespace App\Http\Controllers\Contabilidad\Reportes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\AuxiliarCuentas\AuxiliarCuentasCalculator;
use Modules\Contabilidad\AuxiliarCuentas\AuxiliarCuentasRequest;
use Modules\Contabilidad\AuxiliarCuentas\AuxiliarCuentasResult;
use Modules\Contabilidad\AuxiliarCuentas\AuxiliarCuentasSpreadsheet;
use Modules\Contabilidad\CuentaSearch;
use Modules\Contabilidad\CentroCostoRepository;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Auxiliares > Auxiliar de varias cuentas. Replaces
 * cont-auxiliarcuentas.php, which now forwards here; the numbers come from
 * Modules\Contabilidad\AuxiliarCuentas, which reproduces the legacy screen. This
 * controller only reads the request and answers.
 */
class AuxiliarCuentasController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/reportes/auxiliares/menu';

    private const string URL_PATH = '/contabilidad/reportes/auxiliar-cuentas';

    private const array ENTRY_AMOUNTS = ['balance_before', 'debit', 'credit', 'balance_after'];

    private const array TOTALS = ['total_debits', 'total_credits'];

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
            'excel' => ['mostrar' => true, 'funcion' => 'exportar()'],
            'atras' => ['mostrar' => true, 'url' => URL.'/contabilidad/reportes/auxiliares/menu'],
        ];
        $data['titulo_pagina'] = 'Auxiliar de varias cuentas';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['menu_option'] = self::OPTION;
        $data['js'] = 'Contabilidad/Reportes/auxiliar_cuentas.js';
        $this->view->getView($this, 'Contabilidad/Reportes/AuxiliarCuentas/reporte', $data, true);
    }

    /**
     * The cost centers and, with POST cuenta and cuenta2, the accounts' names.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $connection = Database::mysqli();
        $calculator = new AuxiliarCuentasCalculator(Database::connection(), new LegacyNames($connection));
        $name = fn (string $key): string => ($account = trim((string) ($_POST[$key] ?? ''))) === '' ? '' : $calculator->accountName($account);
        $this->respond([
            'status' => true,
            'centros' => (new CentroCostoRepository(Database::connection()))->active(),
            'nombre_cuenta' => $name('cuenta'),
            'nombre_cuenta2' => $name('cuenta2'),
        ]);
    }

    /**
     * POST the filters (see AuxiliarCuentasRequest).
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
        foreach ($report['accounts'] as &$account) {
            $account['entries'] = array_map(fn (array $entry): array => $this->withFormatted($entry, self::ENTRY_AMOUNTS), $account['entries']);
        }
        unset($account);
        $this->respond(['status' => true, 'data' => $report]);
    }

    /**
     * POST the filters: the Excel of the report (AuxiliarCuentasSpreadsheet),
     * with the columns the legacy screen got from cont-auxiliarcuentaexcel.php
     * and every entry of every account. The legacy screen had no PDF button.
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            $criteria = AuxiliarCuentasRequest::criteria($_POST);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $connection = Database::mysqli();
        $spreadsheet = (new AuxiliarCuentasSpreadsheet(
            Issuer::current($connection),
            $criteria,
            (new AuxiliarCuentasCalculator(Database::connection(), new LegacyNames($connection)))->calculate($criteria),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.AuxiliarCuentasSpreadsheet::FILE_NAME.'"');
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
     * @param  array<string, mixed>  $input
     */
    private function calculate(array $input): AuxiliarCuentasResult
    {
        return (new AuxiliarCuentasCalculator(Database::connection(), new LegacyNames(Database::mysqli())))->calculate(AuxiliarCuentasRequest::criteria($input));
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
