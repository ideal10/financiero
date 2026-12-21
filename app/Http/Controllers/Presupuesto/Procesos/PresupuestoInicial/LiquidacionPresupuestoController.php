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
use Modules\Presupuesto\LiquidacionPresupuesto\CierrePresupuestoInicial;
use Modules\Presupuesto\LiquidacionPresupuesto\CierrePresupuestoInicialRecorder;
use Modules\Presupuesto\PresupuestoInicial\InvalidCapturaInicial;
use Modules\Presupuesto\LiquidacionPresupuesto\LiquidacionPresupuesto;
use Modules\Presupuesto\LiquidacionPresupuesto\LiquidacionPresupuestoPdf;
use Modules\Presupuesto\LiquidacionPresupuesto\LiquidacionPresupuestoQuery;
use Modules\Presupuesto\LiquidacionPresupuesto\LiquidacionPresupuestoSpreadsheet;
use Modules\Presupuesto\PresupuestoInicial\ResumenPresupuestoInicialQuery;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Presupuesto > Captura de presupuesto inicial > Liquidación del presupuesto
 * inicial: el presupuesto total de ingresos y gastos de la vigencia por
 * dependencia, con PDF y Excel, y su finalización amarrada al acto
 * administrativo que lo liquida. Reemplaza los informes de captura
 * cpp-informeCapturaIngresos.php y ccp-informeCapturaGastos.php, que ahora
 * redirigen aquí (ver docs/es/presupuesto/liquidacion-presupuesto-inicial.md).
 */
final class LiquidacionPresupuestoController extends Controller
{
    use ConRedPresupuestal;

    private const string OPTION = 'ccp-capturapresupuestoinicial';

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
     * GET ver: la pantalla.
     * Las legacy no pedían permiso; ahora pide `r`.
     */
    public function ver(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/presupuesto/procesos/presupuesto-inicial/liquidacion/ver'],
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
            'atras' => ['mostrar' => true, 'url' => URL.PresupuestoInicialController::URL_MENU],
        ];
        $data['titulo_pagina'] = LiquidacionPresupuesto::TITULO;
        $data['nombre_tipo_pagina'] = 'Procesos';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Procesos/PresupuestoInicial/presupuesto_inicial_liquidacion.js';
        $this->view->getView($this, 'Presupuesto/Procesos/PresupuestoInicial/Liquidacion/ver', $data, true);
    }

    /**
     * POST vigencia (vacía: la actual si no está bloqueada, si no la más
     * reciente sin bloquear): la liquidación, el cuadre, los actos que la
     * pueden liquidar, si está finalizada y si el usuario puede finalizar.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        try {
            $secciones = $this->secciones();
            $query = new LiquidacionPresupuestoQuery(Database::connection(), $secciones);
            $vigencias = $query->vigencias();
            $pedida = trim((string) ($_POST['vigencia'] ?? ''));
            $vigencia = in_array($pedida, $vigencias, true) ? $pedida : (in_array(date('Y'), $vigencias, true) ? date('Y') : ($vigencias[0] ?? date('Y')));
            $liquidacion = $query->liquidacion($vigencia);
            $resumen = (new ResumenPresupuestoInicialQuery(Database::connection(), $secciones))->resumen($vigencia);
            $cierre = new CierrePresupuestoInicial(Database::connection());
            $this->respond([
                'status' => true,
                'vigencias' => $vigencias,
                'vigencia' => $vigencia,
                'bases' => $liquidacion->bases,
                'red' => $liquidacion->red,
                'dependencias' => $liquidacion->dependencias(),
                'totales' => $liquidacion->totales(),
                'fuentes_descuadradas' => $resumen['fuentes_descuadradas'],
                'sin_leer' => $liquidacion->sinLeer,
                'actos' => $query->actos($vigencia),
                'cierre' => $cierre->de($vigencia),
                'hay_tabla_cierre' => $cierre->hayTabla(),
                'puede_finalizar' => checkPermiso('w', self::OPTION),
            ]);
        } catch (Throwable $error) {
            error_log(LiquidacionPresupuesto::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $this->respond(['status' => false, 'msg' => 'No se pudo leer el presupuesto inicial, inténtelo de nuevo.']);
        }
    }

    /**
     * POST vigencia, acto: finaliza el presupuesto inicial con el acto.
     */
    public function finalizar(): void
    {
        $this->requirePermission('w', json: true);
        $this->escribir(fn (CierrePresupuestoInicialRecorder $recorder) => $recorder->finalizar(
            $this->texto('vigencia', 4),
            (int) $this->texto('acto', 10),
            $this->auditContext(),
            LiquidacionPresupuesto::TITULO,
        ), 'Presupuesto inicial finalizado.');
    }

    /**
     * POST vigencia, motivo: quita el finalizado.
     */
    public function reabrir(): void
    {
        $this->requirePermission('w', json: true);
        $this->escribir(fn (CierrePresupuestoInicialRecorder $recorder) => $recorder->reabrir(
            $this->texto('vigencia', 4),
            $this->texto('motivo', 1000),
            $this->auditContext(),
            LiquidacionPresupuesto::TITULO,
        ), 'Se quitó el finalizado: las capturas de la vigencia se pueden cambiar.');
    }

    /**
     * GET pdf?vigencia=: la liquidación.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');
        [$liquidacion, $estado] = $this->reporte();

        date_default_timezone_set('America/Bogota');
        (new LiquidacionPresupuestoPdf(
            Issuer::current(Database::mysqli()),
            $liquidacion,
            $estado,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now('d/m/Y H:i'),
        ))->build()->render()->Output($liquidacion->nombreArchivo('pdf'), 'I');
        die();
    }

    /**
     * GET excel?vigencia=: lo mismo que el PDF.
     */
    public function excel(): void
    {
        $this->requirePermission('r');
        [$liquidacion, $estado] = $this->reporte();
        $spreadsheet = (new LiquidacionPresupuestoSpreadsheet(
            Issuer::current(Database::mysqli()),
            $liquidacion,
            $estado,
            $this->now('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$liquidacion->nombreArchivo('xlsx').'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * @param  callable(CierrePresupuestoInicialRecorder): void  $accion
     */
    private function escribir(callable $accion, string $mensaje): void
    {
        try {
            $accion(new CierrePresupuestoInicialRecorder(Database::connection(), $this->secciones()));
        } catch (InvalidCapturaInicial $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        } catch (Throwable $error) {
            error_log(LiquidacionPresupuesto::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $this->respond(['status' => false, 'msg' => 'Ha ocurrido un error, inténtelo de nuevo.']);
        }

        $this->respond(['status' => true, 'msg' => $mensaje]);
    }

    /**
     * La liquidación de `?vigencia=` (una sin bloquear) y su estado.
     *
     * @return array{0: LiquidacionPresupuesto, 1: string}
     */
    private function reporte(): array
    {
        $query = new LiquidacionPresupuestoQuery(Database::connection(), $this->secciones());
        $vigencia = trim((string) (is_scalar($_GET['vigencia'] ?? null) ? $_GET['vigencia'] : ''));
        if (! in_array($vigencia, $query->vigencias(), true)) {
            http_response_code(422);
            die('Seleccione una vigencia sin bloquear.');
        }
        $cierre = (new CierrePresupuestoInicial(Database::connection()))->de($vigencia);

        return [$query->liquidacion($vigencia), $cierre === null ? 'Sin finalizar' : 'Finalizado con el acto '.$cierre['acto']];
    }

    private function texto(string $clave, int $largo): string
    {
        $valor = $_POST[$clave] ?? '';

        return is_scalar($valor) ? mb_substr(trim((string) $valor), 0, $largo) : '';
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
