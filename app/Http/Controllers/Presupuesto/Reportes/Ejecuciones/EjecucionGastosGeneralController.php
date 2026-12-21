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
use Modules\Presupuesto\EjecucionGastos\EjecucionGastos;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosPdf;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosSpreadsheet;
use Modules\Presupuesto\EjecucionGastos\FiltrosEjecucion;
use Modules\Presupuesto\EjecucionGastos\InvalidEjecucionGastos;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Presupuesto > Reportes > Ejecución de gastos - general: la ejecución
 * presupuestal de gastos de un rango de fechas, de las bases de la red que
 * entran al reporte CUIPO, con PDF y Excel. Reemplaza
 * ccp-ejecucionpresupuestal-vue.php, que ahora redirige aquí y sigue siendo
 * la opción del menú con sus permisos (ver docs/es/presupuesto/ejecucion-gastos-general.md).
 */
final class EjecucionGastosGeneralController extends Controller
{
    use ConRedPresupuestal;

    private const string OPTION = 'ccp-ejecucionpresupuestal-vue';

    private const string BASE_URL = '/presupuesto/reportes/ejecuciones/gastos-general';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:ccp-ejecucionpresupuestal-vue');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * GET gastos-general: la pantalla. La legacy no pedía permiso; ahora
     * pide `r`.
     */
    public function reporte(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL],
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
            'atras' => ['mostrar' => true, 'url' => URL.'/ccp-ejecucionpresupuestal.php'],
        ];
        $data['titulo_pagina'] = EjecucionGastos::TITULO;
        $data['nombre_tipo_pagina'] = 'Reportes';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Reportes/Ejecuciones/ejecucion_gastos_general.js';
        $this->view->getView($this, 'Presupuesto/Reportes/Ejecuciones/ejecucion-gastos-general', $data, true);
    }

    /**
     * POST: las listas de los filtros y las fechas por defecto (del 1 de
     * enero de la vigencia a hoy, o al 31 de diciembre si hoy no está en la
     * vigencia; la legacy dejaba la fecha final en hoy aunque quedara antes
     * de la inicial). La vigencia es la actual si no está bloqueada; si no, la más
     * reciente sin bloquear.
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
     * POST con los filtros (ver FiltrosEjecucion::desde()): las filas y los
     * totales.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        try {
            $ejecucion = $this->query()->ejecucion(FiltrosEjecucion::desde($_POST));
            $this->respond([
                'status' => true,
                'filas' => array_map(fn ($fila): array => $fila->toArray(), $ejecucion->filas()),
                'totales' => array_map(fn (array $total): array => ['nombre' => $total['nombre'], 'valores' => $total['valores']->completos()], $ejecucion->totales()),
                'sin_leer' => $ejecucion->sinLeer,
            ]);
        } catch (InvalidEjecucionGastos $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        } catch (Throwable $error) {
            $this->fallo($error, 'No se pudo leer la ejecución, inténtelo de nuevo.');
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
        (new EjecucionGastosPdf(
            Issuer::current(Database::mysqli()),
            $ejecucion,
            $this->nombresFiltros(),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now('d/m/Y H:i'),
        ))->build()->render()->Output($ejecucion->nombreArchivo('pdf'), 'I');
        die();
    }

    /**
     * GET excel con los filtros en la URL.
     */
    public function excel(): void
    {
        $this->requirePermission('r');
        $ejecucion = $this->ejecucionPedida();
        $spreadsheet = (new EjecucionGastosSpreadsheet(
            Issuer::current(Database::mysqli()),
            $ejecucion,
            $this->now('d/m/Y H:i'),
            $this->nombresFiltros(),
            Branding::logoPath(),
        ))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$ejecucion->nombreArchivo('xlsx').'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function ejecucionPedida(): EjecucionGastos
    {
        try {
            return $this->query()->ejecucion(FiltrosEjecucion::desde($_GET));
        } catch (InvalidEjecucionGastos $error) {
            http_response_code(422);
            die(htmlspecialchars($error->getMessage().' '.implode(' ', array_merge(...array_values($error->errors))), ENT_QUOTES, 'UTF-8'));
        }
    }

    /**
     * Los textos de los filtros elegidos, que la pantalla manda con la URL
     * del PDF y del Excel (`nombre_unidad`, `nombre_seccion`…).
     *
     * @return array<string, string>
     */
    private function nombresFiltros(): array
    {
        $nombres = [];
        foreach (['unidad', 'seccion', 'vigencia_gasto', 'tipo_gasto', 'clasificador'] as $campo) {
            $valor = $_GET['nombre_'.$campo] ?? '';
            if (is_scalar($valor) && trim((string) $valor) !== '') {
                $nombres[$campo] = mb_substr(trim((string) $valor), 0, 120);
            }
        }

        return $nombres;
    }

    private function query(): EjecucionGastosQuery
    {
        return new EjecucionGastosQuery(Database::connection(), $this->secciones(['in_cuipo_report' => true]));
    }

    private function fallo(Throwable $error, string $mensaje): never
    {
        error_log(EjecucionGastos::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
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
