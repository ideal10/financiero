<?php

namespace App\Http\Controllers\Tesoreria\Ingresos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Tesoreria\ConsultaConceptoContable;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use Modules\Tesoreria\RetencionPago\RetencionPagoCatalog;
use Modules\Tesoreria\RubroIngreso\BusquedaRubroIngreso;
use Modules\Tesoreria\VentaBienesServicios\IngresoVenta;
use Modules\Tesoreria\VentaBienesServicios\IngresoVentaCatalog;
use Modules\Tesoreria\VentaBienesServicios\IngresoVentaForm;
use Modules\Tesoreria\VentaBienesServicios\IngresoVentaRecorder;
use Modules\Tesoreria\VentaBienesServicios\IngresoVentaRepository;
use Modules\Tesoreria\VentaBienesServicios\IngresoVentaSpreadsheet;
use Modules\Tesoreria\VentaBienesServicios\InvalidIngresoVenta;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Recursos > Menú de ingresos > Venta de bienes y servicios:
 * buscar, crear y editar los ingresos (`tesoingresos_ventas`) y
 * exportarlos. Reemplaza teso-buscaingresosVentas.php,
 * teso-ingresosVentas.php y teso-editaingresosVentas.php, que se eliminaron.
 * La lógica está en Modules\Tesoreria\VentaBienesServicios.
 */
class IngresosVentaController extends Controller
{
    use ConsultaConceptoContable;

    /** La opción del menú de ingresos, la única que abre la pantalla: las páginas legacy no tenían una propia. */
    private const string OPTION = 'tesoreria/ingresos/menu';

    private const string SEARCH_URL = '/tesoreria/ingresos/bienes-servicios/buscar';

    private const string CREATE_URL = '/tesoreria/ingresos/bienes-servicios/crear';

    private const string EDIT_URL = '/tesoreria/ingresos/bienes-servicios/editar/';

    private const string SCRIPT = 'Tesoreria/Ingresos/ingresos_ventas.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPTION);
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * GET idcta (opcional): el código que se marca al volver de Editar;
     * filtro (opcional): el texto con que empieza la búsqueda.
     */
    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => (bool) checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
            'atras' => ['mostrar' => true, 'url' => URL.'/tesoreria/ingresos/menu'],
        ];
        $data['marcado'] = self::query('idcta');
        $data['filtro'] = self::query('filtro');
        $this->render('buscar', 'Buscar', 3, $data);
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
        ];
        $data['codigo'] = '';
        $data['editable'] = true;
        $this->render('crear', 'Crear', 1, $data);
    }

    /**
     * El ingreso, para editarlo. Quien solo tiene lectura abre la misma
     * página en modo de consulta, sin guardar.
     *
     * @param  string  $codigo  el código del ingreso
     */
    public function editar(string $codigo): void
    {
        $this->requirePermission('r');

        $code = self::code($codigo);
        $canWrite = (bool) checkPermiso('w', self::OPTION);
        $data['botones'] = [
            'nuevo' => ['mostrar' => $canWrite, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => $canWrite, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::EDIT_URL.rawurlencode($code)],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL.'?idcta='.rawurlencode($code)],
        ];
        $data['codigo'] = $code;
        $data['editable'] = $canWrite;
        $this->render('editar', $canWrite ? 'Editar' : 'Consultar', $canWrite ? 4 : 5, $data);
    }

    /**
     * POST: toda la lista, con lo que está mal en cada uno; la pantalla la filtra.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond([
            'status' => true,
            'data' => array_map(
                static fn (IngresoVenta $row): array => $row->toArray(),
                $this->repository()->search(),
            ),
        ]);
    }

    /**
     * Las listas del formulario y el código que tomará Crear.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'conceptos' => $catalog->shared->concepts(),
            'programacion' => $this->programacionContable(['C']),
            'ivas' => $catalog->vatConcepts(),
            'clasificadores' => RetencionPagoCatalog::CLASSIFIERS,
            'siguiente' => $this->repository()->nextCode(),
        ]);
    }

    /**
     * POST texto, los filtros, page y con_filtros: los rubros de
     * ingresos de la vigencia (BusquedaRubroIngreso::buscar()).
     */
    public function getRubros(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, ...$this->rubros()->buscar($_POST)]);
    }

    /**
     * POST codigo: la cuenta digitada, con su clasificador.
     */
    public function getCuenta(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog()->shared;
        $code = self::text('codigo');
        $account = $catalog->incomeAccount($code);
        if ($account === null || ! $account['selectable']) {
            $this->respond(['status' => false, 'msg' => 'La cuenta presupuestal no es una cuenta de ingresos seleccionada de detalle.']);
        }
        $this->respond(['status' => true, 'cuenta' => ['code' => $account['code'], 'name' => $account['name']], 'clasificador' => $catalog->classifierOf($code) ?? '']);
    }

    /**
     * POST codigo: la fuente del rubro elegido.
     */
    public function getFuente(): void
    {
        $this->requirePermission('w', json: true);

        $source = $this->catalog()->shared->source(self::text('codigo'));
        $this->respond($source === null ? ['status' => false, 'msg' => 'La fuente del rubro no existe en el catálogo de fuentes.'] : ['status' => true, 'fuente' => $source]);
    }

    /**
     * POST clasificador, y buscar o codigo para la cuenta digitada.
     */
    public function getClasificadoras(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog()->shared;
        $classifier = self::text('clasificador');
        if (isset($_POST['codigo'])) {
            $account = $catalog->classifierAccount($classifier, self::text('codigo'));
            $this->respond($account === null ? ['status' => false, 'msg' => 'La cuenta clasificadora no existe.'] : ['status' => true, 'cuenta' => $account]);
        }
        $this->respond(['status' => true, 'data' => $catalog->classifierAccounts($classifier, self::text('buscar'))]);
    }

    /**
     * POST codigo: el ingreso como lo carga Editar, y sus vecinos.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $code = self::text('codigo');
        $repository = $this->repository();
        $income = $repository->find($code);
        if ($income === null) {
            $this->respond(['status' => false, 'msg' => "El ingreso {$code} no existe."]);
        }

        $this->respond(['status' => true, 'ingreso' => $this->catalog()->describe($income), 'vecinos' => $repository->neighbors($income->code)]);
    }

    /**
     * POST el formulario (ver IngresoVentaForm::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $form = IngresoVentaForm::fromInput($_POST);
            $code = $this->recorder()->create($form, $this->audit());
        } catch (InvalidIngresoVenta $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Guardado el ingreso {$code}.", 'codigo' => $code]);
    }

    /**
     * POST codigo y el formulario.
     */
    public function actualizar(): void
    {
        $this->requirePermission('w', json: true);
        $code = self::text('codigo');

        try {
            $form = IngresoVentaForm::fromInput($_POST);
            $this->recorder()->update($code, $form, $this->audit());
        } catch (InvalidIngresoVenta $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Actualizado el ingreso {$code}.", 'codigo' => $code]);
    }

    /**
     * POST texto, situacion y anomalia (FiltroListado): lo que se ve en Buscar.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = FiltroListado::fromInput($_POST);
        $spreadsheet = (new IngresoVentaSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.IngresoVentaSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * Quién actúa, desde dónde y cuándo, con la opción de menú de la pantalla.
     */
    private function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = 'Venta de bienes y servicios';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['modulo'] = 'teso';
        $data['cargando'] = true;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Ingresos/BienesServicios/'.$view, $data, true);
    }

    private function recorder(): IngresoVentaRecorder
    {
        return new IngresoVentaRecorder(Database::connection(), $this->repository(), $this->catalog());
    }

    private function rubros(): BusquedaRubroIngreso
    {
        return new BusquedaRubroIngreso(Database::connection(), (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y'));
    }

    private function catalog(): IngresoVentaCatalog
    {
        return new IngresoVentaCatalog(Database::connection());
    }

    private function repository(): IngresoVentaRepository
    {
        return new IngresoVentaRepository(Database::connection(), $this->catalog());
    }

    /**
     * Un código de la URL: hasta cuatro letras o cifras, lo que cabe en la columna.
     */
    private static function code(string $code): string
    {
        return preg_match('/^[A-Za-z0-9]{1,4}$/', $code) === 1 ? $code : '';
    }

    private static function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private static function query(string $key): string
    {
        return is_scalar($_GET[$key] ?? null) ? mb_substr((string) $_GET[$key], 0, 200) : '';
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
