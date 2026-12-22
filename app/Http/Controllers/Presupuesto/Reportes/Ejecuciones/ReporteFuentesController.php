<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Reportes\Ejecuciones;

use App\Database;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial\ConRedPresupuestal;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Presupuesto\ReporteFuentes\FilaFuente;
use Modules\Presupuesto\ReporteFuentes\ReporteFuentes;
use Modules\Presupuesto\ReporteFuentes\ReporteFuentesPdf;
use Modules\Presupuesto\ReporteFuentes\ReporteFuentesQuery;
use Modules\Presupuesto\ReporteFuentes\ReporteFuentesSpreadsheet;
use Modules\Presupuesto\ReportePac\FiltrosReportePac;
use Modules\Presupuesto\ReportePac\InvalidReportePac;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Presupuesto > Reportes > Reporte por fuente de recursos: el presupuesto de
 * ingresos y de gastos de cada fuente, lo recaudado y lo pagado, en pantalla,
 * PDF y Excel, con sus gráficas. La lógica está en
 * Modules\Presupuesto\ReporteFuentes (ver
 * docs/es/presupuesto/reporte-fuentes.md).
 */
final class ReporteFuentesController extends Controller
{
    use ConRedPresupuestal;

    private const string OPTION = 'ccp-reporteFuentesRecursos';

    private const string BASE_URL = '/presupuesto/reportes/ejecuciones/fuentes';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:ccp-reporteFuentesRecursos');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * GET: la pantalla.
     */
    public function reporte(): void
    {
        $this->requirePermission();
        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL],
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
            'atras' => ['mostrar' => true, 'url' => URL.'/ccp-ejecucionpresupuestal.php'],
        ];
        $data['titulo_pagina'] = ReporteFuentes::TITULO;
        $data['nombre_tipo_pagina'] = 'Reportes';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Reportes/Ejecuciones/reporte_fuentes.js';
        $this->view->getView($this, 'Presupuesto/Reportes/Ejecuciones/reporte-fuentes', $data, true);
    }

    /**
     * POST: las listas de los filtros y las fechas por defecto, del 1 de
     * enero a hoy.
     */
    public function getOpciones(): void
    {
        $this->requirePermission(json: true);
        try {
            $hoy = $this->now()->format('Y-m-d');
            $this->respond([
                'status' => true,
                ...$this->query()->opciones(),
                'fecha_inicial' => substr($hoy, 0, 4).'-01-01',
                'fecha_final' => $hoy,
            ]);
        } catch (Throwable $error) {
            $this->fallo($error, 'No se pudieron leer las listas de los filtros, inténtelo de nuevo.');
        }
    }

    /**
     * POST los filtros (FiltrosReportePac::desde()): las filas con las
     * columnas que no cuadran, los totales y las bases que no se leyeron.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);
        try {
            $reporte = $this->query()->reporte(FiltrosReportePac::desde($_POST));
            $this->respond([
                'status' => true,
                'filas' => array_map(function (FilaFuente $fila): array {
                    $valores = $fila->valores();

                    return [
                        'vigencia' => $fila->vigencia(),
                        'fuente' => $fila->fuente,
                        'nombre' => $fila->nombre,
                        ...$valores,
                        'descuadres' => ReporteFuentes::descuadres($valores),
                    ];
                }, $reporte->filas),
                'totales' => $reporte->totales(),
                'sin_leer' => $reporte->sinLeer,
                'rango' => $reporte->filtros->rango(),
                'filtros' => $reporte->filtros->toQuery(),
            ]);
        } catch (InvalidReportePac $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        } catch (Throwable $error) {
            $this->fallo($error, 'No se pudo leer el reporte, inténtelo de nuevo.');
        }
    }

    /**
     * GET pdf con los filtros en la URL.
     */
    public function pdf(): void
    {
        $this->requirePermission();
        $reporte = $this->reportePedido();
        date_default_timezone_set('America/Bogota');
        (new ReporteFuentesPdf(
            Issuer::current(Database::mysqli()),
            $reporte,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now()->format('d/m/Y H:i'),
        ))->build()->render()->Output($reporte->nombreArchivo('pdf'), 'I');
        die();
    }

    /**
     * GET excel con los filtros en la URL.
     */
    public function excel(): void
    {
        $this->requirePermission();
        $reporte = $this->reportePedido();
        $spreadsheet = (new ReporteFuentesSpreadsheet(Issuer::current(Database::mysqli()), $reporte, $this->now()->format('d/m/Y H:i'), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$reporte->nombreArchivo('xlsx').'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function reportePedido(): ReporteFuentes
    {
        try {
            return $this->query()->reporte(FiltrosReportePac::desde($_GET));
        } catch (InvalidReportePac $error) {
            http_response_code(422);
            die(htmlspecialchars($error->getMessage().' '.implode(' ', array_merge(...array_values($error->errors))), ENT_QUOTES, 'UTF-8'));
        }
    }

    private function query(): ReporteFuentesQuery
    {
        return new ReporteFuentesQuery(Database::connection(), $this->secciones(['in_cuipo_report' => true]));
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    private function fallo(Throwable $error, string $mensaje): never
    {
        error_log(ReporteFuentes::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
        $this->respond(['status' => false, 'msg' => $mensaje]);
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
