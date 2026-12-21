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
use Modules\Presupuesto\EjecucionGastosDependencia\EjecucionDependencia;
use Modules\Presupuesto\EjecucionGastosDependencia\EjecucionDependenciaPdf;
use Modules\Presupuesto\EjecucionGastosDependencia\EjecucionDependenciaQuery;
use Modules\Presupuesto\EjecucionGastosDependencia\EjecucionDependenciaSpreadsheet;
use Modules\Presupuesto\EjecucionGastosDependencia\FiltrosDependencia;
use Modules\Presupuesto\EjecucionGastosDependencia\GraficasEjecucion;
use Modules\Presupuesto\EjecucionGastosDependencia\InvalidEjecucionDependencia;
use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\PeriodoPrediccion;
use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\PrediccionesEjecucion;
use Modules\Presupuesto\EjecucionGastosDependencia\RegistrosEjecucionQuery;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Presupuesto > Reportes > Ejecución de gastos - por dependencia: la
 * ejecución de cada base de la red y cada dependencia activa en un rango
 * de fechas, con sus gráficas descriptivas, de inversión por sector y
 * predictivas, el Excel general y detallado y el PDF. Reemplaza
 * EjecucionGastosPttoController (ver docs/es/presupuesto/ejecucion-gastos-dependencia.md).
 *
 * La legacy corría con la opción del menú de la ejecución de ingresos
 * (`menu:presupuesto/reportes/ejecuciones/ingresos`) aunque pedía el permiso
 * de la de gastos; ahora usa la suya para las dos cosas.
 */
final class EjecucionGastosDependenciaController extends Controller
{
    use ConRedPresupuestal;

    private const string OPTION = 'presupuesto/reportes/ejecuciones/gastos';

    private const string BASE_URL = '/presupuesto/reportes/ejecuciones/gastos';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:presupuesto/reportes/ejecuciones/gastos');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * GET gastos: la pantalla.
     */
    public function reporte(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'abrirExcel()'],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
            'atras' => ['mostrar' => true, 'url' => URL.'/ccp-ejecucionpresupuestal.php'],
        ];
        $data['titulo_pagina'] = EjecucionDependencia::TITULO;
        $data['nombre_tipo_pagina'] = 'Reportes';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Reportes/Ejecuciones/ejecucion_gastos_dependencia.js';
        $this->view->getView($this, 'Presupuesto/Reportes/Ejecuciones/ejecucion-gastos-dependencia', $data, true);
    }

    /**
     * POST: las listas de los filtros y las fechas por defecto (del 1 de
     * enero de la vigencia a hoy, o al 31 de diciembre si hoy no está en la
     * vigencia), como la ejecución general.
     */
    public function getOpciones(): void
    {
        $this->requirePermission('r', json: true);
        try {
            $query = $this->query();
            $opciones = $query->opciones();
            $hoy = $this->now('Y-m-d');
            $vigencia = in_array(substr($hoy, 0, 4), $opciones['vigencias'], true) ? substr($hoy, 0, 4) : ($opciones['vigencias'][0] ?? substr($hoy, 0, 4));
            $fechaFinal = $hoy >= $vigencia.'-01-01' && $hoy <= $vigencia.'-12-31' ? $hoy : $vigencia.'-12-31';
            $this->respond([
                'status' => true,
                ...$opciones,
                'vigencia' => $vigencia,
                'fecha_inicial' => $vigencia.'-01-01',
                'fecha_final' => $fechaFinal,
                'fuentes' => $query->fuentes($vigencia),
            ]);
        } catch (Throwable $error) {
            $this->fallo($error, 'No se pudieron leer las listas de los filtros, inténtelo de nuevo.');
        }
    }

    /**
     * POST vigencia: las fuentes con gastos en la vigencia.
     */
    public function getFuentes(): void
    {
        $this->requirePermission('r', json: true);
        $vigencia = is_scalar($_POST['vigencia'] ?? null) ? trim((string) $_POST['vigencia']) : '';
        if (preg_match('/^\d{4}$/', $vigencia) !== 1) {
            $this->respond(['status' => false, 'msg' => 'La vigencia no es válida.']);
        }
        try {
            $this->respond(['status' => true, 'fuentes' => $this->query()->fuentes($vigencia)]);
        } catch (Throwable $error) {
            $this->fallo($error, 'No se pudieron leer las fuentes, inténtelo de nuevo.');
        }
    }

    /**
     * POST con los filtros (ver FiltrosDependencia::desde()): las bases,
     * sus dependencias con sus filas y totales, los sectores y los totales
     * generales.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        try {
            $ejecucion = $this->query()->ejecucion(FiltrosDependencia::desde($_POST));
            $this->respond(['status' => true, ...$ejecucion->toArray()]);
        } catch (InvalidEjecucionDependencia $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        } catch (Throwable $error) {
            $this->fallo($error, 'No se pudo leer la ejecución, inténtelo de nuevo.');
        }
    }

    /**
     * POST con los filtros: el resumen de las gráficas descriptivas y las
     * predictivas, aparte de la tabla para que esta salga primero.
     */
    public function getGraficas(): void
    {
        $this->requirePermission('r', json: true);
        try {
            $filtros = FiltrosDependencia::desde($_POST);
            $leido = (new RegistrosEjecucionQuery(Database::connection(), $this->bases()))->leer($filtros);
            $graficas = GraficasEjecucion::construir($leido['registros'], $filtros->fechaInicial, $filtros->fechaFinal);
            $periodo = PeriodoPrediccion::para($filtros->fechaFinal, new DateTimeImmutable('now', new DateTimeZone('America/Bogota')));
            $this->respond([
                'status' => true,
                'gastos' => $graficas['gastos'],
                'fuentes' => $graficas['fuentes'],
                'mensual' => $graficas['mensual'],
                'predicciones' => PrediccionesEjecucion::construir($leido['registros'], $leido['recaudos'], $graficas, $periodo),
                'sin_leer' => $leido['sin_leer'],
            ]);
        } catch (InvalidEjecucionDependencia $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        } catch (Throwable $error) {
            $this->fallo($error, 'No se pudieron armar las gráficas, inténtelo de nuevo.');
        }
    }

    /**
     * GET pdf con los filtros en la URL.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');
        $ejecucion = $this->ejecucionPedida();

        date_default_timezone_set('America/Bogota');
        (new EjecucionDependenciaPdf(
            Issuer::current(Database::mysqli()),
            $ejecucion,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now('d/m/Y H:i'),
        ))->build()->render()->Output($ejecucion->nombreArchivo('pdf'), 'I');
        die();
    }

    /**
     * GET excel?tipo=general|detallado con los filtros en la URL.
     */
    public function excel(): void
    {
        $this->requirePermission('r');
        $tipo = ($_GET['tipo'] ?? '') === EjecucionDependenciaSpreadsheet::DETALLADO ? EjecucionDependenciaSpreadsheet::DETALLADO : EjecucionDependenciaSpreadsheet::GENERAL;
        $ejecucion = $this->ejecucionPedida();
        $spreadsheet = (new EjecucionDependenciaSpreadsheet(
            Issuer::current(Database::mysqli()),
            $ejecucion,
            $tipo,
            $this->now('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$ejecucion->nombreArchivo('xlsx', $tipo).'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function ejecucionPedida(): EjecucionDependencia
    {
        try {
            return $this->query()->ejecucion(FiltrosDependencia::desde($_GET));
        } catch (InvalidEjecucionDependencia $error) {
            http_response_code(422);
            die(htmlspecialchars($error->getMessage().' '.implode(' ', array_merge(...array_values($error->errors))), ENT_QUOTES, 'UTF-8'));
        }
    }

    private function query(): EjecucionDependenciaQuery
    {
        return new EjecucionDependenciaQuery(Database::connection(), $this->bases());
    }

    /**
     * @return list<SeccionRed>
     */
    private function bases(): array
    {
        return $this->secciones(['in_cuipo_report' => true]);
    }

    private function fallo(Throwable $error, string $mensaje): never
    {
        error_log(EjecucionDependencia::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
        $this->respond(['status' => false, 'msg' => $mensaje]);
    }

    private function now(string $format): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($format);
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, self::OPTION)) {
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
