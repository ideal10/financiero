<?php

namespace App\Http\Controllers\Contabilidad\Reportes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoCalculator;
use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoCriteria;
use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoCsv;
use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoPdf;
use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoRequest;
use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoResult;
use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoSpreadsheet;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Auxiliares > Movimientos por periodo. Replaces
 * cont-auxiliarmovimientos.php, which now forwards here; the lines come from
 * Modules\Contabilidad\MovimientosPeriodo, which reproduces the legacy screen. This
 * controller only reads the request and answers.
 */
class MovimientosPeriodoController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/reportes/auxiliares/menu';

    private const string URL_PATH = '/contabilidad/reportes/movimientos-periodo';

    private const array ENTRY_AMOUNTS = ['debit', 'credit'];

    private const array TOTALS = ['total_debits', 'total_credits'];

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:contabilidad/reportes/estados-financieros/menu');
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
        $data['titulo_pagina'] = 'Movimientos por periodo';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['menu_option'] = self::OPTION;
        $data['js'] = 'Contabilidad/Reportes/movimientos_periodo.js';
        $this->view->getView($this, 'Contabilidad/Reportes/MovimientosPeriodo/reporte', $data, true);
    }

    /**
     * The active voucher types for the filter.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $this->respond(['status' => true, 'tipos' => (new MovimientosPeriodoCalculator(Database::connection(), new LegacyNames(Database::mysqli())))->voucherTypes()]);
    }

    /**
     * POST the filters (see MovimientosPeriodoRequest).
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
     * POST the filters and formato (excel, csv or pdf).
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            $criteria = MovimientosPeriodoRequest::criteria($_POST);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }
        $connection = Database::mysqli();
        $calculator = new MovimientosPeriodoCalculator(Database::connection(), new LegacyNames($connection));
        $result = $calculator->calculate($criteria);
        $format = (string) ($_POST['formato'] ?? '');

        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment;filename="'.MovimientosPeriodoCsv::FILE_NAME.'"');
            echo (new MovimientosPeriodoCsv($result))->build();
            die();
        }

        $voucherTypeName = $this->voucherTypeName($calculator, $criteria);
        $now = new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));

        if ($format === 'pdf') {
            $pdf = (new MovimientosPeriodoPdf(
                Issuer::current($connection),
                $result,
                $criteria,
                $voucherTypeName,
                Branding::logoPath(),
                (string) ($_SESSION['nickusu'] ?? ''),
                (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                $now->format('d/m/Y H:i'),
            ))->build();
            $pdf->render()->Output(MovimientosPeriodoPdf::FILE_NAME, 'I');
            die();
        }

        $spreadsheet = (new MovimientosPeriodoSpreadsheet(
            Issuer::current($connection),
            $result,
            $criteria,
            $voucherTypeName,
            $now->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.MovimientosPeriodoSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * The name of the filtered voucher type, compared as a number as the
     * report does; blank when the report covers every type.
     */
    private function voucherTypeName(MovimientosPeriodoCalculator $calculator, MovimientosPeriodoCriteria $criteria): string
    {
        if ($criteria->voucherType === '') {
            return '';
        }
        foreach ($calculator->voucherTypes() as $type) {
            if ((int) $type['code'] === (int) $criteria->voucherType) {
                return $type['name'];
            }
        }

        return '';
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function calculate(array $input): MovimientosPeriodoResult
    {
        return (new MovimientosPeriodoCalculator(Database::connection(), new LegacyNames(Database::mysqli())))->calculate(MovimientosPeriodoRequest::criteria($input));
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
