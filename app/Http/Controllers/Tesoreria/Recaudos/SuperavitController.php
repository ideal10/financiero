<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Tesoreria\Superavit\AdicionIngreso;
use Modules\Tesoreria\Superavit\InvalidSuperavit;
use Modules\Tesoreria\Superavit\Superavit;
use Modules\Tesoreria\Superavit\SuperavitAnnulment;
use Modules\Tesoreria\Superavit\SuperavitCatalog;
use Modules\Tesoreria\Superavit\SuperavitEdicion;
use Modules\Tesoreria\Superavit\SuperavitEditor;
use Modules\Tesoreria\Superavit\SuperavitPdf;
use Modules\Tesoreria\Superavit\SuperavitRecorder;
use Modules\Tesoreria\Superavit\SuperavitRepository;
use Modules\Tesoreria\Superavit\SuperavitSearch;
use Modules\Tesoreria\Superavit\SuperavitSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Recaudo > Superávit: crear, buscar, ver and editar, with the
 * PDF and the search's Excel. Replaces teso-superavit-ccpet.php,
 * teso-buscaSuperavit-ccpet.php, teso-verSuperavit-ccpet.php,
 * teso-superavitccpetexcel.php and their backends under vue/, which were
 * deleted. The logic lives in Modules\Tesoreria\Superavit; this controller
 * only reads the request and answers.
 */
class SuperavitController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'tesoreria/recaudos/superavit/crear';

    /**
     * The option's former path, which databases whose menu has not been
     * synced yet still carry the permissions under.
     */
    private const string LEGACY_OPTION = 'teso-superavit-ccpet';

    private const string CREATE_URL = '/tesoreria/recaudos/superavit/crear';

    private const string SEARCH_URL = '/tesoreria/recaudos/superavit/buscar';

    private const string VIEW_URL = '/tesoreria/recaudos/superavit/ver/';

    private const string EDIT_URL = '/tesoreria/recaudos/superavit/editar/';

    private const string TITLE = 'Superávit';

    private const string SCRIPT = 'Tesoreria/Recaudos/superavit.js';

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

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => checkPermiso('r', $this->option()), 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
        ];
        $this->render('crear', 'Crear', 1, $data);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * @param  string  $consecutivo  the surplus number
     */
    public function ver(string $consecutivo): void
    {
        $this->requirePermission('r');

        $number = (int) $consecutivo;
        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
        ];
        $data['consecutivo'] = $number;
        $data['puede_editar'] = (bool) checkPermiso('w', $this->option());
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * @param  string  $consecutivo  the surplus number
     */
    public function editar(string $consecutivo): void
    {
        $this->requirePermission('w');

        $number = (int) $consecutivo;
        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => true, 'funcion' => 'saveEdit()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::EDIT_URL.$number],
            'atras' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
        ];
        $data['consecutivo'] = $number;
        $this->render('editar', 'Editar', 4, $data);
    }

    /**
     * The agreements with an addition and the open fiscal years.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        $this->respond(['status' => true, 'acuerdos' => $catalog->agreements(), 'vigencias' => $catalog->fiscalYears()]);
    }

    /**
     * POST acuerdo, vigencia: the income lines the agreement added that year.
     */
    public function getIngresos(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['acuerdo' => 'required|integer|min:1', 'vigencia' => 'required|digits:4']);

        $this->respond([
            'status' => true,
            'ingresos' => array_map(
                fn (AdicionIngreso $line): array => $line->toArray(),
                $this->catalog()->incomeLines((int) $input['acuerdo'], (string) $input['vigencia']),
            ),
        ]);
    }

    /**
     * POST fecha, vigencia, acuerdo, concepto, valores (JSON id_adicion => valor).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = (new SuperavitRecorder(Database::mysqli(), $this->catalog()))->record(Superavit::fromInput($_POST), $this->audit());
        } catch (InvalidSuperavit $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Guardado el superávit {$number}.", 'consecutivo' => $number]);
    }

    /**
     * POST superavit, fecha, concepto, valores (JSON line id => valor).
     */
    public function actualizar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $edit = SuperavitEdicion::fromInput($_POST);
            (new SuperavitEditor(Database::mysqli()))->edit($edit, $this->audit());
        } catch (InvalidSuperavit $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Actualizado el superávit {$edit->number}.", 'consecutivo' => $edit->number]);
    }

    /**
     * POST the filters (see SuperavitSearch::fromInput()): one page of active surpluses.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = SuperavitSearch::fromInput($_POST);
        $result = $this->repository()->search($search);
        $this->respond([
            'status' => true,
            'data' => $result['rows'],
            'total' => $result['total'],
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $search->perPage)),
            'puede_escribir' => (bool) checkPermiso('w', $this->option()),
        ]);
    }

    /**
     * POST superavit: annuls an active surplus.
     */
    public function anular(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['superavit' => 'required|integer|min:1']);

        try {
            (new SuperavitAnnulment(Database::mysqli()))->annul((int) $input['superavit'], $this->audit());
        } catch (InvalidSuperavit $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Anulado el superávit {$input['superavit']}."]);
    }

    /**
     * POST the filters of the last search: every surplus found, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = SuperavitSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $spreadsheet = (new SuperavitSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.SuperavitSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST superavit: the surplus as Ver and Editar show it, its neighbors
     * and, for Editar, the ceiling of each line.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['superavit' => 'required|integer|min:0']);

        $number = (int) $input['superavit'];
        $repository = $this->repository();
        $surplus = $repository->find($number);
        if ($surplus === null) {
            $this->respond(['status' => false, 'msg' => "El superávit {$number} no existe.", 'vecinos' => $repository->neighbors($number)]);
        }

        $this->respond([
            'status' => true,
            'superavit' => $surplus->toArray(),
            'vecinos' => $repository->neighbors($number),
            'topes' => (new SuperavitEditor(Database::mysqli()))->ceilings($number),
        ]);
    }

    /**
     * POST superavit.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $number = (int) ($_POST['superavit'] ?? 0);
        $repository = $this->repository();
        $surplus = $repository->find($number);
        if ($surplus === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new SuperavitPdf(
            Issuer::current(Database::mysqli()),
            $surplus,
            $repository->createdBy($number),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ['assets/img/anulado.png'],
        ))->render()->Output('superavit_'.$surplus->number.'.pdf', 'I');
        die();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/Superavit/'.$view, $data, true);
    }

    /**
     * Who acts, from where and when, under this screen's menu option.
     */
    private function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][$this->option()] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
    }

    private function catalog(): SuperavitCatalog
    {
        return new SuperavitCatalog(Database::connection());
    }

    private function repository(): SuperavitRepository
    {
        return new SuperavitRepository(Database::connection());
    }

    /**
     * The path the session's permissions for this screen are kept under.
     */
    private function option(): string
    {
        return isset($_SESSION['opciones_permisos'][self::OPTION]) ? self::OPTION : self::LEGACY_OPTION;
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, $this->option())) {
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
