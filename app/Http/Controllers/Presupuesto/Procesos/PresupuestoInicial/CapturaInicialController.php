<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Connection;
use Modules\Presupuesto\PresupuestoInicial\CapturaInicialQuery;
use Modules\Presupuesto\PresupuestoInicial\CapturaInicialRecorder;
use Modules\Presupuesto\LiquidacionPresupuesto\CierrePresupuestoInicial;
use Modules\Presupuesto\PresupuestoInicial\FiltroCapturaInicial;
use Modules\Presupuesto\PresupuestoInicial\InvalidCapturaInicial;
use Modules\Presupuesto\PresupuestoInicial\ReportePresupuestoInicial;
use Modules\Presupuesto\PresupuestoInicial\ReportePresupuestoInicialPdf;
use Modules\Presupuesto\PresupuestoInicial\ReportePresupuestoInicialSpreadsheet;
use Modules\Presupuesto\PresupuestoInicial\ValorInicial;
use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Presupuesto > Captura de presupuesto inicial > Inicial de ingresos / de
 * gastos de funcionamiento y servicio de la deuda: el valor inicial de cada
 * cuenta por fuente, dependencia, vigencia, vigencia del gasto y situación
 * de fondos, y el reporte en PDF y Excel. Las dos pantallas solo cambian de
 * catálogo (catalogo()); ingresos además guarda los atributos CUIPO.
 * Reemplaza IngresosInicialController, GastosInicialController y sus
 * modelos; la lógica está en Modules\Presupuesto\PresupuestoInicial (ver
 * docs/es/presupuesto/presupuesto-inicial-captura.md).
 */
abstract class CapturaInicialController extends Controller
{
    /** La opción del menú (Captura de presupuesto inicial), que lleva los permisos. */
    protected const string OPTION = 'ccp-capturapresupuestoinicial';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:ccp-capturapresupuestoinicial');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    abstract protected function catalogo(): CatalogoPresupuestal;

    /**
     * GET buscar: la pantalla.
     */
    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.$this->baseUrl().'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
            'atras' => ['mostrar' => true, 'url' => URL.PresupuestoInicialController::URL_MENU],
        ];
        $data['titulo_pagina'] = 'Captura inicial del presupuesto de '.$this->catalogo()->nombre();
        $data['nombre_tipo_pagina'] = 'Buscar';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Procesos/PresupuestoInicial/presupuesto_inicial_captura.js';
        $data['catalogo'] = $this->catalogo()->value;
        $this->view->getView($this, 'Presupuesto/Procesos/PresupuestoInicial/Captura/buscar', $data, true);
    }

    /**
     * POST: las listas de la pantalla y si el usuario puede guardar.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond([
            'status' => true,
            ...$this->query()->datosIniciales(),
            ...($this->catalogo() === CatalogoPresupuestal::Ingresos ? $this->query()->listasAtributos() : []),
            'vigencia_actual' => $this->now('Y'),
            'puede_editar' => (bool) checkPermiso('w', self::OPTION),
        ]);
    }

    /**
     * POST el filtro: las cuentas de la dependencia con su valor y el total.
     */
    public function getCuentas(): void
    {
        $this->requirePermission('r', json: true);
        $filtro = $this->filtro();

        $this->respond([
            'status' => true, 'cuentas' => $this->query()->cuentas($filtro), 'total' => $this->query()->total($filtro),
            'finalizado' => (new CierrePresupuestoInicial($this->db()))->aviso($filtro->vigencia),
        ]);
    }

    /**
     * POST el filtro y cuenta: el valor de la cuenta en cada fuente.
     */
    public function getFuentes(): void
    {
        $this->requirePermission('r', json: true);
        $filtro = $this->filtro();
        $cuenta = $this->texto('cuenta', 45);

        $this->respond(['status' => true, 'fuentes' => $this->query()->fuentes($filtro, $cuenta)]);
    }

    /**
     * POST el filtro, cuenta, fuente, valor (y en ingresos los atributos):
     * guarda el valor inicial.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);
        try {
            $this->recorder()->guardar(
                ValorInicial::fromInput($_POST, $this->catalogo() === CatalogoPresupuestal::Ingresos),
                $this->auditContext(),
                $this->nombre(),
            );
        } catch (InvalidCapturaInicial $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        } catch (Throwable $error) {
            error_log($this->nombre().': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $this->respond(['status' => false, 'msg' => 'Ha ocurrido un error, inténtelo de nuevo.']);
        }

        $this->respond(['status' => true, 'msg' => 'Valor inicial guardado.']);
    }

    /**
     * GET pdf?vigencia=&vigencia_gasto=: lo capturado de todas las dependencias.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');
        $reporte = $this->reporte();

        date_default_timezone_set('America/Bogota');
        (new ReportePresupuestoInicialPdf(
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
     * GET excel?vigencia=&vigencia_gasto=: lo mismo que el PDF.
     */
    public function excel(): void
    {
        $this->requirePermission('r');
        $reporte = $this->reporte();
        $spreadsheet = (new ReportePresupuestoInicialSpreadsheet(
            Issuer::current(Database::mysqli()),
            $reporte,
            $this->now('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$reporte->nombreArchivo('xlsx').'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function reporte(): ReportePresupuestoInicial
    {
        $vigencia = mb_substr(trim((string) ($_GET['vigencia'] ?? '')), 0, 4);
        $vigenciaGasto = mb_substr(trim((string) ($_GET['vigencia_gasto'] ?? '1')), 0, 50);
        if (preg_match('/^\d{4}$/', $vigencia) !== 1) {
            http_response_code(422);
            die('Seleccione la vigencia.');
        }

        return $this->query()->reporte($vigencia, $vigenciaGasto);
    }

    /** El `auditoria.nombre_funcion`: el nombre de la pantalla. */
    private function nombre(): string
    {
        return 'Inicial de '.$this->catalogo()->nombre();
    }

    private function baseUrl(): string
    {
        return '/presupuesto/procesos/captura-presupuesto-inicial-'.$this->catalogo()->value.'/';
    }

    private function filtro(): FiltroCapturaInicial
    {
        try {
            return FiltroCapturaInicial::fromInput($_POST);
        } catch (InvalidCapturaInicial $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        }
    }

    protected function texto(string $clave, int $largo): string
    {
        $valor = $_POST[$clave] ?? '';

        return is_scalar($valor) ? mb_substr(trim((string) $valor), 0, $largo) : '';
    }

    protected function query(): CapturaInicialQuery
    {
        return new CapturaInicialQuery($this->db(), $this->catalogo());
    }

    private function recorder(): CapturaInicialRecorder
    {
        return new CapturaInicialRecorder($this->db(), $this->query());
    }

    private function auditContext(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            $this->now('Y-m-d H:i:s'),
        );
    }

    private function now(string $format): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($format);
    }

    private function db(): Connection
    {
        return Database::connection();
    }

    protected function requirePermission(string $permission, bool $json = false): void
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
    protected function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }
}
