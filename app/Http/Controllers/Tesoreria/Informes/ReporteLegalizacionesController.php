<?php

namespace App\Http\Controllers\Tesoreria\Informes;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Tesoreria\ReporteLegalizaciones\Comision;
use Modules\Tesoreria\ReporteLegalizaciones\ReporteLegalizacionesQuery;
use Modules\Tesoreria\ReporteLegalizaciones\ReporteLegalizacionesSearch;
use Modules\Tesoreria\ReporteLegalizaciones\ReporteLegalizacionesSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Informes > Reporte de legalizaciones: las obligaciones de comisión con
 * lo legalizado, lo devuelto y el saldo. La lógica está en
 * Modules\Tesoreria\ReporteLegalizaciones. Guía:
 * docs/es/tesoreria/reporte-legalizaciones.md.
 */
class ReporteLegalizacionesController extends Controller
{
    /** La opción del menú, que da el permiso. */
    private const string OPTION = 'tesoreria/informes/reporte-legalizaciones/reporte';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/informes/reporte-legalizaciones/reporte');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function reporte(): void
    {
        $this->requirePermission();

        $this->view->getView($this, 'Tesoreria/Informes/ReporteLegalizaciones/reporte', [
            'botones' => [
                'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPTION],
                'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
            ],
            'titulo_pagina' => 'Legalizaciones de comisión',
            'nombre_tipo_pagina' => 'Reporte',
            'tipo_pagina' => 3,
            'modulo' => 'teso',
            'vue' => true,
            'cargando' => true,
            'js' => 'Tesoreria/Informes/reporte_legalizaciones.js',
        ], true);
    }

    /**
     * POST los filtros (ver ReporteLegalizacionesSearch::fromInput()): una página y
     * los totales de todas.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission(json: true);

        $search = ReporteLegalizacionesSearch::fromInput($_POST);
        $query = $this->query();
        $totals = $query->totals($search);
        $this->respond([
            'status' => true,
            'data' => array_map(static fn (Comision $commission): array => $commission->toArray(), $query->rows($search)),
            'total' => $totals['count'],
            'totales' => $totals,
            'estados' => $query->statusTotals($search),
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($totals['count'] / $search->perPage)),
        ]);
    }

    /**
     * POST los filtros de la última búsqueda: todas las encontradas, en Excel.
     */
    public function excel(): void
    {
        $this->requirePermission();

        $search = ReporteLegalizacionesSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $spreadsheet = (new ReporteLegalizacionesSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->query()->rows($search),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.ReporteLegalizacionesSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function query(): ReporteLegalizacionesQuery
    {
        return new ReporteLegalizacionesQuery(Database::connection());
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
