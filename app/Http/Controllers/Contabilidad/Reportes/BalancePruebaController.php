<?php

namespace App\Http\Controllers\Contabilidad\Reportes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use mysqli;
use Modules\Contabilidad\CuentaSearch;
use Modules\Contabilidad\CentroCostoRepository;
use Modules\Contabilidad\BalancePrueba\BalancePruebaCalculator;
use Modules\Contabilidad\BalancePrueba\BalancePruebaPdf;
use Modules\Contabilidad\BalancePrueba\BalancePruebaReport;
use Modules\Contabilidad\BalancePrueba\BalancePruebaRequest;
use Modules\Contabilidad\BalancePrueba\BalancePruebaResult;
use Modules\Contabilidad\BalancePrueba\BalancePruebaSource;
use Modules\Contabilidad\BalancePrueba\BalancePruebaSpreadsheet;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Reportes > Balance de prueba NICSP. Replaces
 * cont-balancepruebanicsp.php; the numbers come from
 * Modules\Contabilidad\BalancePrueba, which reproduces the legacy screen. This
 * controller only reads the request and answers.
 */
class BalancePruebaController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/reportes/balance-prueba';

    private const string URL_PATH = '/contabilidad/reportes/balance-prueba';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:contabilidad/reportes/balance-prueba');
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
        ];
        $data['titulo_pagina'] = 'Balance de prueba';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['cargando'] = true;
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
            'niveles' => array_keys((new BalancePruebaCalculator($connection))->levels()),
            'centros' => (new CentroCostoRepository(Database::connection()))->active(ownEntityOnly: true),
            'externos' => BalancePruebaSource::externalEntities(),
        ]);
    }

    /**
     * POST the filters (see BalancePruebaRequest).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            $result = $this->calculate(BalancePruebaRequest::fromInput($_POST));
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
     * POST the filters and formato (pdf or excel): the report as a file.
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            $request = BalancePruebaRequest::fromInput($_POST);
            $result = $this->calculate($request);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $connection = Database::mysqli();
        $criteria = $request->criteria;
        $costCenter = $request->externalCode !== '' ? (new CentroCostoRepository(Database::connection()))->activeName($request->externalCode) ?? '' : '';
        $report = BalancePruebaReport::fromResult(
            $result,
            $criteria->accountFrom,
            $criteria->accountTo,
            date('d/m/Y', (int) strtotime($criteria->dateFrom)),
            date('d/m/Y', (int) strtotime($criteria->dateTo)),
            $costCenter,
        );

        match ($_POST['formato'] ?? '') {
            'excel' => $this->excel($report, $connection),
            default => $this->pdf($report, $connection),
        };
    }

    private function calculate(BalancePruebaRequest $request): BalancePruebaResult
    {
        $source = BalancePruebaSource::resolve($request->source, $request->externalCode);

        return (new BalancePruebaCalculator(Database::mysqli()))->calculate($request->criteria, $source->ledgers, $source->aggregate);
    }

    private function pdf(BalancePruebaReport $report, mysqli $connection): never
    {
        $pdf = (new BalancePruebaPdf(
            Issuer::current($connection),
            $report,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now(),
        ))->build();
        $pdf->render()->Output(BalancePruebaPdf::FILE_NAME, 'I');
        die();
    }

    private function excel(BalancePruebaReport $report, mysqli $connection): never
    {
        $spreadsheet = (new BalancePruebaSpreadsheet(Issuer::current($connection), $report, $this->now(), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.BalancePruebaSpreadsheet::FILE_NAME.'"');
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
