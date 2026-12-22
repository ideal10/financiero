<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Reportes\Ejecuciones;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Presupuesto\ReportePac\FilaPac;
use Modules\Presupuesto\ReportePac\FiltrosReportePac;
use Modules\Presupuesto\ReportePac\InvalidReportePac;
use Modules\Presupuesto\ReportePac\ProyeccionPac;
use Modules\Presupuesto\ReportePac\ReportePac;
use Modules\Presupuesto\ReportePac\ReportePacPdf;
use Modules\Presupuesto\ReportePac\ReportePacQuery;
use Modules\Presupuesto\ReportePac\ReportePacSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Presupuesto > Reportes > Reporte PAC: lo recaudado y lo pagado por fuente y
 * mes, en pantalla, PDF y Excel, con sus gráficas y la proyección del año. La
 * lógica está en Modules\Presupuesto\ReportePac (ver
 * docs/es/presupuesto/reporte-pac.md).
 */
final class ReportePacController extends Controller
{
    private const string OPTION = 'ccp-reportepac';

    private const string BASE_URL = '/presupuesto/reportes/ejecuciones/pac';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:ccp-reportepac');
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
        $data['titulo_pagina'] = ReportePac::TITULO;
        $data['nombre_tipo_pagina'] = 'Reportes';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Reportes/Ejecuciones/reporte_pac.js';
        $this->view->getView($this, 'Presupuesto/Reportes/Ejecuciones/reporte-pac', $data, true);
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
     * POST los filtros (FiltrosReportePac::desde()): las filas de cada
     * sección, los totales, los meses y la proyección.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);
        try {
            $reporte = $this->query()->reporte(FiltrosReportePac::desde($_POST));
            $proyeccion = ProyeccionPac::de($reporte, $this->now());
            $secciones = array_keys(ReportePac::SECCIONES);
            $this->respond([
                'status' => true,
                'filas' => array_map(fn (FilaPac $fila): array => [
                    'fuente' => $fila->fuente,
                    'nombre' => $fila->nombre,
                    ...array_combine($secciones, array_map(fn (string $seccion): array => $reporte->valores($fila, $seccion), $secciones)),
                ], $reporte->filas),
                'meses' => $reporte->porMes(),
                'resumen' => $reporte->resumen(),
                'proyeccion' => ['anio' => $proyeccion->anio, 'meses' => $proyeccion->meses, 'aviso' => $proyeccion->aviso],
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
        (new ReportePacPdf(
            Issuer::current(Database::mysqli()),
            $reporte,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now()->format('d/m/Y H:i'),
        ))->render()->Output($reporte->nombreArchivo('pdf'), 'I');
        die();
    }

    /**
     * GET excel con los filtros en la URL.
     */
    public function excel(): void
    {
        $this->requirePermission();
        $reporte = $this->reportePedido();
        $spreadsheet = (new ReportePacSpreadsheet(Issuer::current(Database::mysqli()), $reporte, $this->now()->format('d/m/Y H:i'), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$reporte->nombreArchivo('xlsx').'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function reportePedido(): ReportePac
    {
        try {
            return $this->query()->reporte(FiltrosReportePac::desde($_GET));
        } catch (InvalidReportePac $error) {
            http_response_code(422);
            die(htmlspecialchars($error->getMessage().' '.implode(' ', array_merge(...array_values($error->errors))), ENT_QUOTES, 'UTF-8'));
        }
    }

    private function query(): ReportePacQuery
    {
        return new ReportePacQuery(Database::connection());
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    private function fallo(Throwable $error, string $mensaje): never
    {
        error_log(ReportePac::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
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
