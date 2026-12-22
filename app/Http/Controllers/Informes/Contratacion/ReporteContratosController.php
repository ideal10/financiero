<?php

declare(strict_types=1);

namespace App\Http\Controllers\Informes\Contratacion;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contratacion\ReporteContratos\ContratoReportado;
use Modules\Contratacion\ReporteContratos\FiltrosReporteContratos;
use Modules\Contratacion\ReporteContratos\InvalidReporteContratos;
use Modules\Contratacion\ReporteContratos\ReporteContratos;
use Modules\Contratacion\ReporteContratos\ReporteContratosPdf;
use Modules\Contratacion\ReporteContratos\ReporteContratosQuery;
use Modules\Contratacion\ReporteContratos\ReporteContratosSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Informes > Contratacion > Reporte Contratos: cada contrato con
 * sus adiciones, su ejecución, su estado y lo que conviene revisar. Reemplaza
 * ccpet-reporteContratos.php, que ahora redirige aquí (ver
 * docs/es/informes/reporte-contratos.md).
 */
final class ReporteContratosController extends Controller
{
    private const string OPTION = 'informes/contratacion/contratos';

    private const string BASE_URL = '/informes/contratacion/contratos';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:informes/contratacion/contratos');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * GET: la pantalla. La legacy no pedía permiso; ahora pide `r`.
     */
    public function reporte(): void
    {
        $this->requirePermission();
        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/principal/modulo/informes'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL],
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
        ];
        $data['titulo_pagina'] = ReporteContratos::TITULO;
        $data['nombre_tipo_pagina'] = 'Reportes';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'INFORMES';
        $data['cargando'] = true;
        $data['vue'] = true;
        $data['js'] = 'Informes/Contratacion/reporte_contratos.js';
        $this->view->getView($this, 'Informes/Contratacion/reporte-contratos', $data, true);
    }

    /**
     * POST: las listas de los filtros y las fechas por defecto, del 1 de
     * enero a hoy.
     */
    public function getOpciones(): void
    {
        $this->requirePermission(json: true);
        try {
            $hoy = $this->now('Y-m-d');
            $this->respond([
                'status' => true,
                'listas' => $this->query()->opciones(),
                'clases' => FiltrosReporteContratos::CLASES,
                'cifras' => ReporteContratos::CIFRAS,
                'fecha_inicial' => substr($hoy, 0, 4).'-01-01',
                'fecha_final' => $hoy,
            ]);
        } catch (Throwable $error) {
            $this->fallo($error, 'No se pudieron leer las listas de los filtros, inténtelo de nuevo.');
        }
    }

    /**
     * POST los filtros (FiltrosReporteContratos::desde()): los contratos, los
     * totales, los contratistas, los conteos y las gráficas.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);
        try {
            $reporte = $this->query()->reporte(FiltrosReporteContratos::desde($_POST));
            $this->respond([
                'status' => true,
                'contratos' => array_map(static fn (ContratoReportado $contrato): array => $contrato->toArray(), $reporte->contratos),
                'totales' => $reporte->totales(),
                'contratistas' => $reporte->contratistas(),
                'conteos' => $reporte->conteos(),
                'graficas' => $reporte->graficas(),
                'rango' => $reporte->filtros->rango(),
                'filtros' => $reporte->filtros->toQuery(),
            ]);
        } catch (InvalidReporteContratos $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        } catch (Throwable $error) {
            $this->fallo($error, 'No se pudo leer el reporte, inténtelo de nuevo.');
        }
    }

    /**
     * POST rps[] ("vigencia|número") y fecha_final: las órdenes de pago y los
     * egresos de un contrato.
     */
    public function getMovimientos(): void
    {
        $this->requirePermission(json: true);
        try {
            $rps = array_values(array_filter((array) ($_POST['rps'] ?? []), is_string(...)));
            $corte = is_string($_POST['fecha_final'] ?? null) ? $_POST['fecha_final'] : '';
            $this->respond(['status' => true, 'movimientos' => $this->query()->movimientos($rps, $corte)]);
        } catch (Throwable $error) {
            $this->fallo($error, 'No se pudieron leer los pagos, inténtelo de nuevo.');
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
        (new ReporteContratosPdf(
            Issuer::current(Database::mysqli()),
            $reporte,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now('d/m/Y H:i'),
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
        $spreadsheet = (new ReporteContratosSpreadsheet(Issuer::current(Database::mysqli()), $reporte, $this->now('d/m/Y H:i'), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$reporte->nombreArchivo('xlsx').'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function reportePedido(): ReporteContratos
    {
        try {
            return $this->query()->reporte(FiltrosReporteContratos::desde($_GET));
        } catch (InvalidReporteContratos $error) {
            http_response_code(422);
            die(htmlspecialchars($error->getMessage().' '.implode(' ', array_merge(...array_values($error->errors))), ENT_QUOTES, 'UTF-8'));
        }
    }

    private function query(): ReporteContratosQuery
    {
        return new ReporteContratosQuery(Database::connection());
    }

    private function now(string $format): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($format);
    }

    private function fallo(Throwable $error, string $mensaje): never
    {
        error_log(ReporteContratos::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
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
