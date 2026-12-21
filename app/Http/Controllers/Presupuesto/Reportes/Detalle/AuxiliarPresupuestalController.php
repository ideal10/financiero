<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Reportes\Detalle;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Connection;
use Modules\Presupuesto\AuxiliarPresupuestal\AuxiliarGastosQuery;
use Modules\Presupuesto\AuxiliarPresupuestal\AuxiliarIngresosQuery;
use Modules\Presupuesto\AuxiliarPresupuestal\AuxiliarPresupuestal;
use Modules\Presupuesto\AuxiliarPresupuestal\AuxiliarPresupuestalPdf;
use Modules\Presupuesto\AuxiliarPresupuestal\AuxiliarPresupuestalSpreadsheet;
use Modules\Presupuesto\AuxiliarPresupuestal\FiltrosAuxiliar;
use Modules\Presupuesto\AuxiliarPresupuestal\InvalidAuxiliar;
use Modules\Presupuesto\AuxiliarPresupuestal\RubroAuxiliar;
use Modules\Presupuesto\AuxiliarPresupuestal\TercerosAuxiliar;
use Modules\Presupuesto\Modificaciones\BusquedaRubroQuery;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\FiltrosRubro;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Presupuesto > Reportes > Detalle rubro presupuestal > Auxiliar por cuenta
 * de gastos / de ingresos: los documentos que mueven un rubro entre dos
 * fechas, con sus totales, en PDF y Excel. Las dos pantallas solo cambian
 * de clase de rubro (clases()). Reemplaza AuxiliarController, sus modelos y
 * su vista; la lógica está en Modules\Presupuesto\AuxiliarPresupuestal (ver
 * docs/es/presupuesto/auxiliar-presupuestal.md). Las URL de la pantalla y sus parámetros
 * (`fecha_inicial`, `fecha_final`, `rubro`, `tipo`) siguen siendo las que
 * abren los reportes de ejecución.
 */
abstract class AuxiliarPresupuestalController extends Controller
{
    private ?CatalogoRubros $catalogo = null;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * La opción del menú, que lleva los permisos y es también la URL de la
     * pantalla. Cada pantalla declara además `menu:<opción>` en su
     * constructor (escrito, para que RoutingTest lo lea).
     */
    abstract protected function opcion(): string;

    /**
     * Las clases de rubro de la pantalla (RubroAuxiliar::GASTO, INVERSION o
     * INGRESO).
     *
     * @return list<string>
     */
    abstract protected function clases(): array;

    /**
     * GET: la pantalla. Con `rubro` y `tipo` en la URL (los enlaces de los
     * reportes de ejecución) genera el auxiliar de ese rubro al abrir.
     */
    public function reporte(): void
    {
        $this->requirePermission('r');
        $titulo = in_array(RubroAuxiliar::INGRESO, $this->clases(), true) ? AuxiliarPresupuestal::TITULO_INGRESOS : AuxiliarPresupuestal::TITULO_GASTOS;

        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.$this->opcion()],
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
        ];
        $data['titulo_pagina'] = $titulo;
        $data['nombre_tipo_pagina'] = 'Reportes';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Reportes/Detalle/auxiliar_presupuestal.js';
        $data['url_auxiliar'] = $this->opcion();
        $data['clases'] = $this->clases();
        $this->view->getView($this, 'Presupuesto/Reportes/Detalle/auxiliar-presupuestal', $data, true);
    }

    /**
     * POST: las fechas por defecto (del 1 de enero a hoy), el formato del
     * código de cada clase de rubro y, si llegan `rubro` y `tipo` del enlace,
     * ese rubro con sus nombres y las fechas del enlace.
     */
    public function getOpciones(): void
    {
        $this->requirePermission('r', json: true);
        $hoy = $this->now('Y-m-d');
        $respuesta = [
            'status' => true,
            'fecha_inicial' => substr($hoy, 0, 4).'-01-01',
            'fecha_final' => $hoy,
            'formatos' => $this->catalogo()->formatos(),
            'rubro' => null,
        ];
        $texto = static fn (string $clave): string => is_scalar($_POST[$clave] ?? null) ? trim((string) $_POST[$clave]) : '';
        $rubro = RubroAuxiliar::desdeEnlace($texto('rubro'), $texto('tipo'));
        if ($rubro !== null && in_array($rubro->clase, $this->clases(), true)) {
            $respuesta['rubro'] = $this->describir($rubro);
            foreach (['fecha_inicial', 'fecha_final'] as $campo) {
                $fecha = FiltrosAuxiliar::fecha($texto($campo));
                if ($fecha !== null) {
                    $respuesta[$campo] = $fecha;
                }
            }
        }
        $this->respond($respuesta);
    }

    /**
     * POST clase, texto, tipo_gasto, los filtros (FiltrosRubro::fromInput()),
     * vigencia, page y per_page: una página de rubros de la base propia, con
     * el buscador de la modificación presupuestal. Con con_filtros=1 manda
     * también las opciones de los filtros.
     */
    public function getRubros(): void
    {
        $this->requirePermission('r', json: true);
        $clase = (string) ($_POST['clase'] ?? '');
        if (! in_array($clase, $this->clases(), true)) {
            $this->respond(['status' => false, 'msg' => 'Clase de rubro no válida.']);
        }
        $vigencia = (string) ($_POST['vigencia'] ?? '');
        if (preg_match('/^\d{4}$/', $vigencia) !== 1) {
            $vigencia = $this->now('Y');
        }
        try {
            $db = $this->db();
            $query = new BusquedaRubroQuery(new SeccionRed('', '', fn (): Connection => $db), $this->catalogo(), $vigencia);
            $resultado = $query->buscar(
                $clase,
                mb_substr(trim((string) ($_POST['texto'] ?? '')), 0, 100),
                (string) ($_POST['tipo_gasto'] ?? ''),
                '',
                (int) ($_POST['page'] ?? 1),
                min(100, max(1, (int) ($_POST['per_page'] ?? 25))),
                FiltrosRubro::fromInput($_POST),
            );
            $filtros = ($_POST['con_filtros'] ?? '') === '1' ? $query->opcionesFiltro($clase) : null;
        } catch (InvalidModificacion $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage()]);
        } catch (Throwable $error) {
            $this->fallo($error, 'No se pudieron buscar los rubros, inténtelo de nuevo.');
        }
        $filas = array_map(fn (array $fila): array => ['clase' => $clase] + $fila, $resultado['filas']);

        $this->respond(['status' => true, 'data' => $filas, 'total' => $resultado['total'], 'paginas' => $resultado['paginas'], 'filtros' => $filtros]);
    }

    /**
     * POST las fechas y el rubro (FiltrosAuxiliar::desde()): las filas, el
     * resumen y el rubro con sus nombres.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        try {
            $auxiliar = $this->auxiliar(FiltrosAuxiliar::desde($_POST));
        } catch (InvalidAuxiliar $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        } catch (Throwable $error) {
            $this->fallo($error, 'No se pudo leer el auxiliar, inténtelo de nuevo.');
        }
        $this->respond([
            'status' => true,
            'filas' => array_map(fn ($fila): array => $fila->toArray(), $auxiliar->filas),
            'resumen' => $auxiliar->resumen,
            'rubro' => $auxiliar->nombreRubro(),
        ]);
    }

    /**
     * GET pdf con los filtros en la URL.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');
        $auxiliar = $this->auxiliarPedido();

        date_default_timezone_set('America/Bogota');
        (new AuxiliarPresupuestalPdf(
            Issuer::current(Database::mysqli()),
            $auxiliar,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now('d/m/Y H:i'),
        ))->build()->render()->Output($auxiliar->nombreArchivo('pdf'), 'I');
        die();
    }

    /**
     * GET excel con los filtros en la URL.
     */
    public function excel(): void
    {
        $this->requirePermission('r');
        $auxiliar = $this->auxiliarPedido();
        $spreadsheet = (new AuxiliarPresupuestalSpreadsheet(
            Issuer::current(Database::mysqli()),
            $auxiliar,
            $this->now('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$auxiliar->nombreArchivo('xlsx').'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function auxiliarPedido(): AuxiliarPresupuestal
    {
        try {
            return $this->auxiliar(FiltrosAuxiliar::desde($_GET));
        } catch (InvalidAuxiliar $error) {
            http_response_code(422);
            die(htmlspecialchars($error->getMessage().' '.implode(' ', array_merge(...array_values($error->errors))), ENT_QUOTES, 'UTF-8'));
        }
    }

    /**
     * @throws InvalidAuxiliar si el rubro no es de esta pantalla
     */
    private function auxiliar(FiltrosAuxiliar $filtros): AuxiliarPresupuestal
    {
        if (! in_array($filtros->rubro->clase, $this->clases(), true)) {
            throw new InvalidAuxiliar('Revise los filtros.', ['rubro' => ['Seleccione el rubro.']]);
        }
        $db = $this->db();
        $terceros = new TercerosAuxiliar($db);
        $descripcion = $this->catalogo()->describir($filtros->rubro->linea())->nombres;

        return $filtros->rubro->esIngreso()
            ? (new AuxiliarIngresosQuery($db, $terceros))->auxiliar($filtros, $descripcion)
            : (new AuxiliarGastosQuery($db, $terceros))->auxiliar($filtros, $descripcion);
    }

    /**
     * El rubro como lo usa la pantalla: sus partes, el código según la
     * parametrización y sus nombres.
     *
     * @return array<string, mixed>
     */
    private function describir(RubroAuxiliar $rubro): array
    {
        return [...$this->catalogo()->describir($rubro->linea())->nombres, ...$rubro->toArray()];
    }

    private function catalogo(): CatalogoRubros
    {
        return $this->catalogo ??= new CatalogoRubros($this->db());
    }

    private function db(): Connection
    {
        return Database::connection();
    }

    private function fallo(Throwable $error, string $mensaje): never
    {
        error_log('Auxiliar presupuestal: '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
        $this->respond(['status' => false, 'msg' => $mensaje]);
    }

    private function now(string $format): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($format);
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, $this->opcion())) {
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
