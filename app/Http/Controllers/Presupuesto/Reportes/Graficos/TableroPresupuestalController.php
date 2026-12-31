<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Reportes\Graficos;

use App\Database;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial\ConRedPresupuestal;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Presupuesto\Tablero\FiltrosTablero;
use Modules\Presupuesto\Tablero\InvalidTablero;
use Modules\Presupuesto\Tablero\Tablero;
use Modules\Presupuesto\Tablero\TableroQuery;
use Throwable;

/**
 * Presupuesto > Reportes > Graficos: el tablero presupuestal, con las gráficas
 * y las tablas de ingresos y de gastos. La lógica está en Modules\Presupuesto\Tablero (ver
 * docs/es/presupuesto/tablero-presupuestal.md).
 */
final class TableroPresupuestalController extends Controller
{
    use ConRedPresupuestal;

    private const string OPTION = 'presupuesto/reportes/graficos/tablero';

    /** Los reportes que abre una gráfica y la opción que da su permiso. */
    private const array REPORTES = [
        'rp' => 'presupuesto/reportes/otros/consolidado-rp',
        'cdp' => 'presupuesto/reportes/otros/consolidado-cdp',
        'fuentes' => 'ccp-reporteFuentesRecursos',
        'gastos' => 'presupuesto/reportes/ejecuciones/gastos',
    ];

    /** Los documentos que se abren desde Cuentas por pagar y las opciones que dan su permiso. */
    private const array DOCUMENTOS = [
        'obligacion' => ['tesoreria/pagos/obligaciones/crear', 'tesoreria/pagos/obligaciones/buscar'],
        'nomina' => ['gestion-humana/procesos/nomina/menu'],
    ];

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPTION);
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * GET: la pantalla. `?pestana=` elige la que abre.
     */
    public function tablero(): void
    {
        $this->requirePermission();
        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPTION],
            'atras' => ['mostrar' => true, 'url' => URL.'/ccp-ejecucionpresupuestal.php'],
        ];
        $data['titulo_pagina'] = Tablero::TITULO;
        $data['nombre_tipo_pagina'] = 'Reportes';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Reportes/Graficos/tablero.js';
        $this->view->getView($this, 'Presupuesto/Reportes/Graficos/tablero', $data, true);
    }

    /**
     * POST: las listas de los filtros, las fechas por defecto (del 1 de enero
     * a hoy) y los reportes y documentos que el usuario puede abrir.
     */
    public function getOpciones(): void
    {
        $this->requirePermission(json: true);
        try {
            $hoy = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');
            $this->respond([
                'status' => true,
                ...$this->query()->opciones(),
                'fecha_inicial' => substr($hoy, 0, 4).'-01-01',
                'fecha_final' => $hoy,
                'reportes' => array_keys(array_filter(self::REPORTES, static fn (string $opcion): bool => (bool) checkPermiso('r', $opcion))),
                'documentos' => array_keys(array_filter(self::DOCUMENTOS, static fn (array $opciones): bool => array_any($opciones, static fn (string $opcion): bool => isset($_SESSION['opciones_permisos'][$opcion]) && (bool) checkPermiso('r', $opcion)))),
            ]);
        } catch (Throwable $error) {
            $this->fallo($error, 'No se pudieron leer las listas de los filtros, inténtelo de nuevo.');
        }
    }

    /**
     * POST los filtros (FiltrosTablero::desde()): los datos de todas las
     * gráficas menos las que comparan años.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);
        $this->responder(fn (FiltrosTablero $filtros): array => $this->query()->tablero($filtros)->toArray());
    }

    /**
     * POST los filtros: los años que se comparan. Va aparte porque lee cuatro
     * años y solo se necesita en dos pestañas.
     */
    public function getHistorico(): void
    {
        $this->requirePermission(json: true);
        $this->responder(fn (FiltrosTablero $filtros): array => ['anios' => $this->query()->historico($filtros), 'corte' => $filtros->corte()]);
    }

    /**
     * @param  callable(FiltrosTablero): array<string, mixed>  $leer
     */
    private function responder(callable $leer): never
    {
        try {
            $this->respond(['status' => true, ...$leer(FiltrosTablero::desde($_POST))]);
        } catch (InvalidTablero $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        } catch (Throwable $error) {
            $this->fallo($error, 'No se pudo leer el tablero, inténtelo de nuevo.');
        }
    }

    private function query(): TableroQuery
    {
        return new TableroQuery(Database::connection(), $this->secciones(['in_cuipo_report' => true]));
    }

    private function fallo(Throwable $error, string $mensaje): never
    {
        error_log(Tablero::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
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
