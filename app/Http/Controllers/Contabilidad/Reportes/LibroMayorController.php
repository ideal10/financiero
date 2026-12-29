<?php

namespace App\Http\Controllers\Contabilidad\Reportes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\BalancePrueba\BalancePruebaCalculator;
use Modules\Contabilidad\CentroCostoRepository;
use Modules\Contabilidad\LibroMayor\LibroMayorCalculator;
use Modules\Contabilidad\LibroMayor\LibroMayorCriteria;
use Modules\Contabilidad\LibroMayor\LibroMayorCsv;
use Modules\Contabilidad\LibroMayor\LibroMayorPdf;
use Modules\Contabilidad\LibroMayor\LibroMayorRequest;
use Modules\Contabilidad\LibroMayor\LibroMayorResult;
use Modules\Contabilidad\LibroMayor\LibroMayorSpreadsheet;
use Modules\Contabilidad\MesRepository;
use Modules\Contabilidad\VigenciaDesbloqueadaRepository;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Reportes > Libros oficiales > Libro mayor y balances.
 * Replaces cont-mayorybalance.php, which now forwards here; the numbers
 * come from Modules\Contabilidad\LibroMayor, which reproduces the legacy
 * screen. This controller only reads the request and answers.
 */
class LibroMayorController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/reportes/libros-oficiales/menu';

    private const string URL_PATH = '/contabilidad/reportes/libro-mayor';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:contabilidad/reportes/libros-oficiales/menu');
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
            'atras' => ['mostrar' => true, 'url' => URL.'/contabilidad/reportes/libros-oficiales/menu'],
        ];
        $data['titulo_pagina'] = 'Libro mayor y balances';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['menu_option'] = self::OPTION;
        $data['js'] = 'Contabilidad/Reportes/libro_mayor.js';
        $this->view->getView($this, 'Contabilidad/Reportes/LibroMayor/reporte', $data, true);
    }

    /**
     * The options of the filters: the account levels, the months, the
     * unlocked years and the active cost centers.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $connection = Database::mysqli();
        $this->respond([
            'status' => true,
            'niveles' => array_keys((new LibroMayorCalculator(Database::connection(), new BalancePruebaCalculator($connection)))->levels()),
            'meses' => (new MesRepository(Database::connection()))->active(),
            'anios' => (new VigenciaDesbloqueadaRepository(Database::connection()))->unlocked(),
            'centros' => (new CentroCostoRepository(Database::connection()))->active(),
        ]);
    }

    /**
     * POST the filters (see LibroMayorRequest).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            $result = $this->calculate(LibroMayorRequest::criteria($_POST));
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $report = $result->toArray();
        $this->respond([
            'status' => true,
            'lines' => array_map(fn (array $line): array => $this->withFormatted($line), $report['lines']),
            'totals' => $this->withFormatted($report['totals']),
        ]);
    }

    /**
     * POST the filters and formato (pdf, excel or csv): the report as a file.
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            $criteria = LibroMayorRequest::criteria($_POST);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }
        $connection = Database::mysqli();
        $result = $this->calculate($criteria);
        $format = (string) ($_POST['formato'] ?? '');

        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment;filename="'.LibroMayorCsv::fileName($criteria->level).'"');
            echo (new LibroMayorCsv($result))->build();
            die();
        }

        $monthName = $this->monthName($criteria->month);
        $costCenterName = $criteria->costCenterFilter() !== '' ? (new CentroCostoRepository(Database::connection()))->activeName($criteria->costCenter) ?? '' : '';
        $now = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');

        if ($format === 'pdf') {
            $pdf = (new LibroMayorPdf(
                Issuer::current($connection),
                $result,
                $criteria,
                $monthName,
                $costCenterName,
                Branding::logoPath(),
                (string) ($_SESSION['nickusu'] ?? ''),
                (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                $now,
            ))->build();
            $pdf->render()->Output(LibroMayorPdf::FILE_NAME, 'I');
            die();
        }

        $spreadsheet = (new LibroMayorSpreadsheet(Issuer::current($connection), $result, $criteria, $monthName, $costCenterName, $now, Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.LibroMayorSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function calculate(LibroMayorCriteria $criteria): LibroMayorResult
    {
        return (new LibroMayorCalculator(Database::connection(), new BalancePruebaCalculator(Database::mysqli())))->calculate($criteria);
    }

    /**
     * The month's name as the `meses` table has it, blank when it has none.
     */
    private function monthName(int $month): string
    {
        foreach ((new MesRepository(Database::connection()))->active() as $row) {
            if ($row['number'] === $month) {
                return $row['name'];
            }
        }

        return '';
    }

    /**
     * Adds "{key}_formato" with each amount as the legacy screen showed it
     * (number_format: two decimals, comma thousands).
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function withFormatted(array $row): array
    {
        foreach (LibroMayorResult::AMOUNTS as $key) {
            $row["{$key}_formato"] = number_format((float) $row[$key], 2);
        }

        return $row;
    }

    private function requirePermission(bool $json = false): void
    {
        if (checkPermiso('r', self::OPTION)) {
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
