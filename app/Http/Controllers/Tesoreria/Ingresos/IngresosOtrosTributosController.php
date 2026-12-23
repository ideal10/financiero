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
use Modules\Tesoreria\OtrosTributos\Ingreso;
use Modules\Tesoreria\OtrosTributos\IngresoCatalog;
use Modules\Tesoreria\OtrosTributos\IngresoForm;
use Modules\Tesoreria\OtrosTributos\IngresoParametrizacionCheck;
use Modules\Tesoreria\OtrosTributos\IngresoRecorder;
use Modules\Tesoreria\OtrosTributos\IngresoRepository;
use Modules\Tesoreria\OtrosTributos\IngresoSpreadsheet;
use Modules\Tesoreria\OtrosTributos\InvalidIngreso;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use Modules\Tesoreria\RetencionPago\RetencionPagoCatalog;
use Modules\Tesoreria\RubroIngreso\BusquedaRubroIngreso;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Recursos > Menú de ingresos > Recaudo Impuestos: buscar, crear
 * and editar the income codes of "otros tributos" (`tesoingresos`) and export
 * them. Replaces teso-ingresosOtrosTributosBuscar.php,
 * teso-ingresosOtrosTributosCrear.php and teso-ingresosOtrosTributosEditar.php,
 * which were deleted. The logic lives in Modules\Tesoreria\OtrosTributos.
 */
class IngresosOtrosTributosController extends Controller
{
    use ConsultaConceptoContable;

    /**
     * The menu option the screen hangs from: the income menu, the only one
     * that opens it (the legacy pages had no option of their own).
     */
    private const string OPTION = 'tesoreria/ingresos/menu';

    private const string SEARCH_URL = '/tesoreria/ingresos/otros-tributos/buscar';

    private const string CREATE_URL = '/tesoreria/ingresos/otros-tributos/crear';

    private const string EDIT_URL = '/tesoreria/ingresos/otros-tributos/editar/';

    private const string SCRIPT = 'Tesoreria/Ingresos/ingresos_otros_tributos.js';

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
     * GET idcta (optional): the code to mark, as the edit page sends it back;
     * filtro (optional): the text to search with.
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
     * @param  string  $codigo  the income code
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
                static fn (Ingreso $row): array => $row->toArray(),
                $this->repository()->search(),
            ),
        ]);
    }

    /**
     * The concepts, sections and classifiers the form chooses from and the
     * code Crear will likely take.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'conceptos' => $catalog->concepts(),
            'programacion' => $this->programacionContable(['C']),
            'secciones' => $catalog->sections(),
            'clasificadores' => RetencionPagoCatalog::CLASSIFIERS,
            'destinos' => Ingreso::DESTINATIONS,
            'tipos_ingreso' => IngresoForm::INCOME_TYPES,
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
     * POST codigo: the income account typed, with its classifier.
     */
    public function getCuenta(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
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

        $source = $this->catalog()->source(self::text('codigo'));
        $this->respond($source === null ? ['status' => false, 'msg' => 'La fuente del rubro no existe en el catálogo de fuentes.'] : ['status' => true, 'fuente' => $source]);
    }

    /**
     * POST clasificador, buscar, or codigo for the account typed.
     */
    public function getClasificadoras(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        $classifier = self::text('clasificador');
        if (isset($_POST['codigo'])) {
            $account = $catalog->classifierAccount($classifier, self::text('codigo'));
            $this->respond($account === null ? ['status' => false, 'msg' => 'La cuenta clasificadora no existe.'] : ['status' => true, 'cuenta' => $account]);
        }
        $this->respond(['status' => true, 'data' => $catalog->classifierAccounts($classifier, self::text('buscar'))]);
    }

    /**
     * POST codigo: the code as Editar loads it and its neighbors.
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

        $this->respond(['status' => true, 'ingreso' => $income->toArray(), 'vecinos' => $repository->neighbors($income->code), 'advertencias' => $this->parametrizacion($income->code)]);
    }

    /**
     * POST the form (see IngresoForm::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $form = IngresoForm::fromInput($_POST);
            $this->catalog()->validate($form);
            $code = (new IngresoRecorder(Database::mysqli()))->create($form, $this->audit());
        } catch (InvalidIngreso $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Guardado el ingreso {$code}.", 'codigo' => $code, 'advertencias' => $this->parametrizacion($code)]);
    }

    /**
     * POST codigo and the form.
     */
    public function actualizar(): void
    {
        $this->requirePermission('w', json: true);
        $code = self::text('codigo');

        try {
            $form = IngresoForm::fromInput($_POST);
            $this->catalog()->validate($form);
            (new IngresoRecorder(Database::mysqli()))->update($code, $form, $this->audit());
        } catch (InvalidIngreso $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Actualizado el ingreso {$code}.", 'codigo' => $code, 'advertencias' => $this->parametrizacion($code)]);
    }

    /**
     * POST texto, situacion y anomalia (FiltroListado): lo que se ve en Buscar.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = FiltroListado::fromInput($_POST);
        $spreadsheet = (new IngresoSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.IngresoSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * Who acts, from where and when, under this screen's menu option.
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
        $data['titulo_pagina'] = 'Ingresos otros tributos';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['modulo'] = 'teso';
        $data['cargando'] = true;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Ingresos/OtrosTributos/'.$view, $data, true);
    }

    /**
     * What is still wrong with the code just saved (it is saved all the same):
     * the processes refuse to post with it until it is fixed.
     *
     * @return list<string>
     */
    private function parametrizacion(string $code): array
    {
        return (IngresoParametrizacionCheck::forConnection(Database::connection())->diagnose([$code])[$code] ?? null)?->messages() ?? [];
    }

    private function rubros(): BusquedaRubroIngreso
    {
        return new BusquedaRubroIngreso(Database::connection(), (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y'));
    }

    private function catalog(): IngresoCatalog
    {
        return new IngresoCatalog(Database::connection());
    }

    private function repository(): IngresoRepository
    {
        return new IngresoRepository(Database::connection(), $this->catalog());
    }

    /**
     * A code from the URL: up to four letters or digits, as the column holds.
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
