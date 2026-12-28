<?php

namespace App\Http\Controllers\Contabilidad\Reportes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\LibroDiario\LibroDiarioCalculator;
use Modules\Contabilidad\LibroDiario\LibroDiarioCriteria;
use Modules\Contabilidad\LibroDiario\LibroDiarioCsv;
use Modules\Contabilidad\LibroDiario\LibroDiarioPdf;
use Modules\Contabilidad\LibroDiario\LibroDiarioRequest;
use Modules\Contabilidad\LibroDiario\LibroDiarioSpreadsheet;
use Modules\Contabilidad\MesRepository;
use Modules\Contabilidad\VigenciaDesbloqueadaRepository;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Reportes > Libros oficiales > Libro diario. Replaces
 * cont-librodiario.php, which now forwards here; the lines come from
 * Modules\Contabilidad\LibroDiario, which reproduces the legacy screen. This
 * controller only reads the request and answers.
 */
class LibroDiarioController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/reportes/libros-oficiales/menu';

    private const string URL_PATH = '/contabilidad/reportes/libro-diario';

    private const array ENTRY_AMOUNTS = ['debit', 'credit', 'debits_before', 'credits_before'];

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
        $data['titulo_pagina'] = 'Libro diario';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['menu_option'] = self::OPTION;
        $data['js'] = 'Contabilidad/Reportes/libro_diario.js';
        $this->view->getView($this, 'Contabilidad/Reportes/LibroDiario/reporte', $data, true);
    }

    /**
     * The options of the filters: the months, the unlocked years and the
     * orders.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $connection = Database::mysqli();
        $this->respond([
            'status' => true,
            'meses' => (new MesRepository(Database::connection()))->active(),
            'anios' => (new VigenciaDesbloqueadaRepository(Database::connection()))->unlocked(),
            'ordenes' => (new LibroDiarioCalculator(Database::connection(), new LegacyNames($connection)))->orders(),
        ]);
    }

    /**
     * POST the filters (see LibroDiarioRequest).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            $criteria = LibroDiarioRequest::criteria($_POST);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $report = (new LibroDiarioCalculator(Database::connection(), new LegacyNames(Database::mysqli())))->calculate($criteria)->toArray();
        $report['entries'] = array_map(fn (array $entry): array => $this->withFormatted($entry, self::ENTRY_AMOUNTS), $report['entries']);
        $report = $this->withFormatted($report, ['total_debits', 'total_credits']);
        $this->respond(['status' => true, 'data' => $report]);
    }

    /**
     * POST the filters and formato (pdf, excel or csv): the report as a file.
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            $criteria = LibroDiarioRequest::criteria($_POST);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }
        $connection = Database::mysqli();
        $calculator = new LibroDiarioCalculator(Database::connection(), new LegacyNames($connection));
        $result = $calculator->calculate($criteria);
        $format = (string) ($_POST['formato'] ?? '');

        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment;filename="'.LibroDiarioCsv::FILE_NAME.'"');
            echo (new LibroDiarioCsv($result))->build();
            die();
        }

        $monthName = $this->monthName($criteria->month);
        $orderName = $this->orderName($calculator, $criteria);
        $now = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');

        if ($format === 'pdf') {
            $pdf = (new LibroDiarioPdf(
                Issuer::current($connection),
                $result,
                $criteria,
                $monthName,
                $orderName,
                Branding::logoPath(),
                (string) ($_SESSION['nickusu'] ?? ''),
                (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                $now,
            ))->build();
            $pdf->render()->Output(LibroDiarioPdf::FILE_NAME, 'I');
            die();
        }

        $spreadsheet = (new LibroDiarioSpreadsheet(Issuer::current($connection), $result, $criteria, $monthName, $orderName, $now, Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.LibroDiarioSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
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
     * The order's name as the ORDENA_LIBROS domain has it.
     */
    private function orderName(LibroDiarioCalculator $calculator, LibroDiarioCriteria $criteria): string
    {
        foreach ($calculator->orders() as $order) {
            if ((int) $order['code'] === $criteria->order->value) {
                return $order['name'];
            }
        }

        return '';
    }

    /**
     * Adds "{key}_formato" with each amount as the legacy screen showed it
     * (number_format: two decimals, comma thousands).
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
