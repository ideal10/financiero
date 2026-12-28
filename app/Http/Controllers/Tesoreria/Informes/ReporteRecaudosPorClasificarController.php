<?php

namespace App\Http\Controllers\Tesoreria\Informes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use App\Database;
use App\Pdf\Issuer;
use Modules\Contabilidad\LegacyNames;
use App\Storage\Branding;
use Modules\Tesoreria\RecaudoPorClasificar\IdentificacionReport;
use Modules\Tesoreria\RecaudoPorClasificar\IdentificacionReportFilters;
use Modules\Tesoreria\RecaudoPorClasificar\IdentificacionReportSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Informes > Reporte de recaudos por clasificar. Replaces
 * teso-reporteidentificados.php and teso-reporteidentificadosexcel.php; the
 * query and the status text live in
 * Modules\Tesoreria\RecaudoPorClasificar\IdentificacionReport, which reproduces
 * the legacy report. This controller only reads the request and answers.
 */
class ReporteRecaudosPorClasificarController extends Controller
{
    /**
     * The menu option the report hangs from: the legacy report page was not an
     * option of its own, it was a link of Informes de Tesorería
     * (InformesTesoreriaController).
     */
    private const string OPTION = 'tesoreria/informes/tesoreria';

    private const string REPORT_URL = '/tesoreria/informes/recaudos-por-clasificar';

    private const string REPORTS_MENU_URL = '/tesoreria/informes/tesoreria';

    private const string TITLE = 'Recaudos por clasificar';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/informes/tesoreria');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function reporte(): void
    {
        $this->requirePermission();

        $data['botones'] = [
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::REPORT_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::REPORTS_MENU_URL],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'teso';
        $data['vue'] = true;
        $data['js'] = 'Tesoreria/Informes/reporte_recaudos_por_clasificar.js';
        $this->view->getView($this, 'Tesoreria/Informes/ReporteRecaudosPorClasificar/reporte', $data, true);
    }

    /**
     * POST fecha_inicial, fecha_final, estado: the collections found, with
     * their status text and the total of their values.
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        $rows = (new IdentificacionReport(Database::connection(), new LegacyNames(Database::mysqli())))->rows(IdentificacionReportFilters::fromInput($_POST));

        $this->respond([
            'status' => true,
            'data' => array_map(fn ($row): array => $row->toArray(), $rows),
            'total' => IdentificacionReport::total($rows),
        ]);
    }

    /**
     * POST fecha_inicial, fecha_final, estado: every collection the report
     * filters find, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission();

        $connection = Database::mysqli();
        $filters = IdentificacionReportFilters::fromInput($_POST);
        $spreadsheet = (new IdentificacionReportSpreadsheet(
            Issuer::current($connection),
            $filters,
            (new IdentificacionReport(Database::connection(), new LegacyNames($connection)))->rows($filters),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.IdentificacionReportSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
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
