<?php

namespace App\Http\Controllers\Tesoreria\Ingresos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\VigenciaUsuario;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredial;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialCatalog;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialForm;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialRecorder;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialRepository;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialSearch;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialSpreadsheet;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\InvalidIngresoPredial;
use Modules\Tesoreria\RetencionPago\RetencionPagoCatalog;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Recursos > Menú de ingresos > Predial: buscar, crear and editar
 * the property tax income codes, switch their state and export them.
 * Replaces teso-buscaingresosPredial.php, teso-ingresosPredial.php and
 * teso-editaingresosPredial.php, which were deleted. The logic lives in
 * Modules\Tesoreria\ImpuestoPredial\Ingresos.
 */
class IngresosPredialController extends Controller
{
    /**
     * The menu option the screen hangs from: the income menu, the only one
     * that opens it (the legacy page had no option of its own).
     */
    private const string OPTION = 'tesoreria/ingresos/menu';

    private const string SEARCH_URL = '/tesoreria/ingresos/predial/buscar';

    private const string CREATE_URL = '/tesoreria/ingresos/predial/crear';

    private const string EDIT_URL = '/tesoreria/ingresos/predial/editar/';

    private const string SCRIPT = 'Tesoreria/Ingresos/ingresos_predial.js';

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
        $this->render('crear', 'Crear', 1, $data);
    }

    /**
     * @param  string  $codigo  the income code
     */
    public function editar(string $codigo): void
    {
        $this->requirePermission('w');

        $code = self::code($codigo);
        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::EDIT_URL.rawurlencode($code)],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL.'?idcta='.rawurlencode($code)],
        ];
        $data['codigo'] = $code;
        $this->render('editar', 'Editar', 4, $data);
    }

    /**
     * POST texto: the codes that match.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond([
            'status' => true,
            'data' => array_map(
                static fn (IngresoPredial $row): array => $row->toArray(),
                $this->repository()->search(IngresoPredialSearch::fromInput($_POST)),
            ),
            'puede_escribir' => (bool) checkPermiso('w', self::OPTION),
        ]);
    }

    /**
     * POST codigo, estado (S or N).
     */
    public function cambiarEstado(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['codigo' => 'required|string|max:4', 'estado' => 'required|in:S,N']);

        try {
            (new IngresoPredialRecorder(Database::mysqli()))->setStatus((string) $input['codigo'], (string) $input['estado'], $this->audit());
        } catch (InvalidIngresoPredial $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Estado actualizado.']);
    }

    /**
     * The concepts and classifiers the form chooses from, the user's fiscal
     * year the lines are saved under and the code Crear will likely take.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond([
            'status' => true,
            'conceptos' => $this->catalog()->concepts(),
            'clasificadores' => RetencionPagoCatalog::CLASSIFIERS,
            'vigencia' => $this->fiscalYear(),
            'siguiente' => $this->repository()->nextCode(),
        ]);
    }

    /**
     * POST buscar: the selected income accounts containing it.
     */
    public function getCuentas(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->catalog()->incomeAccounts(self::text('buscar'))]);
    }

    /**
     * POST codigo: the income account typed, with its classifier.
     */
    public function getCuenta(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        $code = self::text('codigo');
        $name = $catalog->accountName($code);
        if ($name === null) {
            $this->respond(['status' => false, 'msg' => 'La cuenta presupuestal no existe.']);
        }
        $this->respond(['status' => true, 'cuenta' => ['code' => $code, 'name' => $name], 'clasificador' => $catalog->classifierOf($code) ?? '']);
    }

    /**
     * POST buscar, or codigo for the source typed.
     */
    public function getFuentes(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        if (isset($_POST['codigo'])) {
            $source = $catalog->source(self::text('codigo'));
            $this->respond($source === null ? ['status' => false, 'msg' => 'La fuente no existe.'] : ['status' => true, 'fuente' => $source]);
        }
        $this->respond(['status' => true, 'data' => $catalog->sources(self::text('buscar'))]);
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
     * POST codigo: the code as Editar loads it, its neighbors and the user's fiscal year.
     */
    public function getDatos(): void
    {
        $this->requirePermission('w', json: true);

        $code = self::text('codigo');
        $repository = $this->repository();
        $income = $repository->find($code);
        if ($income === null) {
            $this->respond(['status' => false, 'msg' => "El ingreso {$code} no existe.", 'vecinos' => $repository->neighbors($code)]);
        }

        $this->respond(['status' => true, 'ingreso' => $income->toArray(), 'vecinos' => $repository->neighbors($income->code)]);
    }

    /**
     * POST nombre, lineas (see IngresoPredialForm::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $form = IngresoPredialForm::fromInput($_POST);
            $this->catalog()->validate($form);
            $code = (new IngresoPredialRecorder(Database::mysqli()))->create($form, $this->fiscalYear(), $this->audit());
        } catch (InvalidIngresoPredial $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Guardado el ingreso {$code}.", 'codigo' => $code]);
    }

    /**
     * POST codigo and the form.
     */
    public function actualizar(): void
    {
        $this->requirePermission('w', json: true);
        $code = self::text('codigo');

        try {
            $form = IngresoPredialForm::fromInput($_POST);
            $this->catalog()->validate($form);
            (new IngresoPredialRecorder(Database::mysqli()))->update($code, $form, $this->fiscalYear(), $this->audit());
        } catch (InvalidIngresoPredial $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Actualizado el ingreso {$code}.", 'codigo' => $code]);
    }

    /**
     * POST texto, the filter of the last search: the codes found, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = IngresoPredialSearch::fromInput($_POST);
        $spreadsheet = (new IngresoPredialSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.IngresoPredialSpreadsheet::FILE_NAME.'"');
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
        $data['titulo_pagina'] = 'Ingresos predial';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['modulo'] = 'teso';
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Ingresos/Predial/'.$view, $data, true);
    }

    /**
     * The signed-in user's fiscal year, as the legacy `vigencia_usuarios()` read it.
     */
    private function fiscalYear(): string
    {
        return (new VigenciaUsuario(Database::mysqli()))->of((string) ($_SESSION['cedulausu'] ?? ''));
    }

    private function catalog(): IngresoPredialCatalog
    {
        return new IngresoPredialCatalog(Database::connection());
    }

    private function repository(): IngresoPredialRepository
    {
        return new IngresoPredialRepository(Database::connection(), $this->catalog());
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
