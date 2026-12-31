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
use Modules\Presupuesto\LiquidacionPresupuesto\CierrePresupuestoInicial;
use Modules\Presupuesto\PresupuestoInicial\FiltroInversionInicial;
use Modules\Presupuesto\PresupuestoInicial\InvalidCapturaInicial;
use Modules\Presupuesto\PresupuestoInicial\InversionInicialQuery;
use Modules\Presupuesto\PresupuestoInicial\InversionInicialRecorder;
use Modules\Presupuesto\PresupuestoInicial\ReporteInversionInicial;
use Modules\Presupuesto\PresupuestoInicial\ReporteInversionInicialPdf;
use Modules\Presupuesto\PresupuestoInicial\ReporteInversionInicialSpreadsheet;
use Modules\Presupuesto\PresupuestoInicial\ValorInversion;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Presupuesto > Captura de presupuesto inicial > Inicial de inversión: el
 * valor inicial de cada rubro de inversión (proyecto, indicador, meta y
 * fuente del plan de desarrollo) por situación de fondos, con sus atributos
 * CUIPO, y el reporte en PDF y Excel. Reemplaza InversionInicialController
 * e InversionInicialModel; la lógica está en
 * Modules\Presupuesto\PresupuestoInicial (ver
 * docs/es/presupuesto/presupuesto-inicial-inversion.md).
 */
final class InversionInicialController extends Controller
{
    /** La opción del menú (Captura de presupuesto inicial), que lleva los permisos. */
    private const string OPTION = 'ccp-capturapresupuestoinicial';

    private const string BASE_URL = '/presupuesto/procesos/captura-presupuesto-inicial-inversion/';

    private const string NOMBRE = 'Inicial de inversión';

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

    /**
     * GET buscar: la pantalla.
     */
    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
            'atras' => ['mostrar' => true, 'url' => URL.PresupuestoInicialController::URL_MENU],
        ];
        $data['titulo_pagina'] = ReporteInversionInicial::TITULO;
        $data['nombre_tipo_pagina'] = 'Buscar';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Procesos/PresupuestoInicial/presupuesto_inicial_inversion.js';
        $this->view->getView($this, 'Presupuesto/Procesos/PresupuestoInicial/Inversion/buscar', $data, true);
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
            'vigencia_actual' => $this->now('Y'),
            'puede_editar' => (bool) checkPermiso('w', self::OPTION),
        ]);
    }

    /**
     * POST pdt, vigencia, seccion, dependencia: los rubros del plan con su
     * valor de planeación y de presupuesto.
     */
    public function getRubros(): void
    {
        $this->requirePermission('r', json: true);
        try {
            $filtro = FiltroInversionInicial::fromInput($_POST);
        } catch (InvalidCapturaInicial $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        }

        $this->respond(['status' => true, 'rubros' => $this->query()->rubros($filtro), 'finalizado' => (new CierrePresupuestoInicial($this->db()))->aviso($filtro->vigencia)]);
    }

    /**
     * POST vigencia, bpin, indicador, meta, fuente, medio_pago, sector: lo
     * guardado del rubro en esa situación de fondos y las listas sectoriales
     * del sector.
     */
    public function getPresupuesto(): void
    {
        $this->requirePermission('r', json: true);
        $query = $this->query();
        $rubro = [$this->texto('vigencia', 4), $this->texto('bpin', 50), $this->texto('indicador', 11), $this->texto('meta', 20), $this->texto('fuente', 20), $this->texto('medio_pago', 3)];
        $guardadas = $query->vigenciasGuardadas(...$rubro);
        $vigenciaGasto = $this->texto('vigencia_gasto', 5);
        if ($vigenciaGasto === '') {
            $vigenciaGasto = $guardadas[0]['codigo'] ?? '1';
        }

        $this->respond([
            'status' => true,
            'presupuesto' => $query->presupuesto(...[...$rubro, $vigenciaGasto]),
            'vigencias_guardadas' => $guardadas,
            ...$query->listasSectoriales($this->texto('sector', 5)),
        ]);
    }

    /**
     * POST el rubro, la situación de fondos, el valor y los atributos: guarda
     * el valor inicial.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);
        try {
            $this->recorder()->guardar(ValorInversion::fromInput($_POST), $this->auditContext(), self::NOMBRE);
        } catch (InvalidCapturaInicial $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        } catch (Throwable $error) {
            error_log(self::NOMBRE.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $this->respond(['status' => false, 'msg' => 'Ha ocurrido un error, inténtelo de nuevo.']);
        }

        $this->respond(['status' => true, 'msg' => 'Valor inicial guardado.']);
    }

    /**
     * GET pdf?pdt=&vigencia=&seccion=&dependencia=: el presupuesto de inversión del plan.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');
        $reporte = $this->reporte();

        date_default_timezone_set('America/Bogota');
        (new ReporteInversionInicialPdf(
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
     * GET excel?pdt=&vigencia=&seccion=&dependencia=: lo mismo que el PDF.
     */
    public function excel(): void
    {
        $this->requirePermission('r');
        $reporte = $this->reporte();
        $spreadsheet = (new ReporteInversionInicialSpreadsheet(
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

    private function reporte(): ReporteInversionInicial
    {
        try {
            $filtro = FiltroInversionInicial::fromInput($_GET);
        } catch (InvalidCapturaInicial $error) {
            http_response_code(422);
            die(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
        }

        return $this->query()->reporte($filtro);
    }

    private function texto(string $clave, int $largo): string
    {
        $valor = $_POST[$clave] ?? '';

        return is_scalar($valor) ? mb_substr(trim((string) $valor), 0, $largo) : '';
    }

    private function query(): InversionInicialQuery
    {
        return new InversionInicialQuery($this->db());
    }

    private function recorder(): InversionInicialRecorder
    {
        return new InversionInicialRecorder($this->db(), $this->query());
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
