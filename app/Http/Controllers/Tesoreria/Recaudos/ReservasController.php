<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Tesoreria\Reservas\AdicionIngreso;
use Modules\Tesoreria\Reservas\InvalidReserva;
use Modules\Tesoreria\Reservas\Reserva;
use Modules\Tesoreria\Reservas\ReservaAnnulment;
use Modules\Tesoreria\Reservas\ReservaCatalog;
use Modules\Tesoreria\Reservas\ReservaEdicion;
use Modules\Tesoreria\Reservas\ReservaEditor;
use Modules\Tesoreria\Reservas\ReservaPdf;
use Modules\Tesoreria\Reservas\ReservaRecorder;
use Modules\Tesoreria\Reservas\ReservaRepository;
use Modules\Tesoreria\Reservas\ReservaSearch;
use Modules\Tesoreria\Reservas\ReservaSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Recaudo > Reservas: crear, buscar and ver, which also edits
 * an active collection and holds Anular and the PDF, with the search's Excel. Replaces teso-reservas-ccpet.php,
 * teso-buscaReservas-ccpet.php, teso-verReservas-ccpet.php,
 * teso-buscareservasexcel.php and their backends under vue/, which were
 * deleted. The logic lives in Modules\Tesoreria\Reservas; this controller
 * only reads the request and answers.
 */
class ReservasController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'tesoreria/recaudos/reservas/crear';

    /**
     * The option's former path, which databases whose menu has not been
     * synced yet still carry the permissions under.
     */
    private const string LEGACY_OPTION = 'teso-reservas-ccpet';

    private const string CREATE_URL = '/tesoreria/recaudos/reservas/crear';

    private const string SEARCH_URL = '/tesoreria/recaudos/reservas/buscar';

    private const string VIEW_URL = '/tesoreria/recaudos/reservas/ver/';

    private const string TITLE = 'Reservas';

    private const string SCRIPT = 'Tesoreria/Recaudos/reservas.js';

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
     * The collection, editable (date, concept and line values) while it is
     * active and the user may write; read-only otherwise.
     *
     * @param  string  $consecutivo  the collection's number
     */
    public function ver(string $consecutivo): void
    {
        $this->requirePermission('r');

        $number = (int) $consecutivo;
        $reserve = $this->repository()->find($number);
        $canWrite = (bool) checkPermiso('w', $this->option());
        $isEditable = $canWrite && $reserve?->isActive() === true;
        $data['botones'] = [
            'nuevo' => ['mostrar' => $canWrite, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => $isEditable, 'funcion' => 'saveEdit()'],
            'anular' => ['mostrar' => $isEditable, 'funcion' => 'anular()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => $reserve !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
        ];
        $data['consecutivo'] = $number;
        $data['editable'] = $isEditable;
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * Today, the next number and the open fiscal years.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'fecha' => (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d'),
            'consecutivo' => $catalog->nextNumber(),
            'vigencias' => $catalog->fiscalYears(),
        ]);
    }

    /**
     * POST vigencia: the agreements with an addition that year.
     */
    public function getAcuerdos(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['vigencia' => 'required|digits:4']);

        $this->respond(['status' => true, 'acuerdos' => $this->catalog()->agreements((string) $input['vigencia'])]);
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
            $number = (new ReservaRecorder(Database::mysqli(), $this->catalog()))->record(Reserva::fromInput($_POST), $this->audit());
        } catch (InvalidReserva $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Guardada la reserva {$number}.", 'consecutivo' => $number]);
    }

    /**
     * POST reserva, fecha, concepto, valores (JSON line id => valor).
     */
    public function actualizar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $edit = ReservaEdicion::fromInput($_POST);
            (new ReservaEditor(Database::mysqli()))->edit($edit, $this->audit());
        } catch (InvalidReserva $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Actualizada la reserva {$edit->number}.", 'consecutivo' => $edit->number]);
    }

    /**
     * POST the filters (see ReservaSearch::fromInput()): one page of active collections.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = ReservaSearch::fromInput($_POST);
        $result = $this->repository()->search($search);
        $this->respond([
            'status' => true,
            'data' => $result['rows'],
            'total' => $result['total'],
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $search->perPage)),
        ]);
    }

    /**
     * POST reserva: annuls an active collection.
     */
    public function anular(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['reserva' => 'required|integer|min:1']);

        try {
            (new ReservaAnnulment(Database::mysqli()))->annul((int) $input['reserva'], $this->audit());
        } catch (InvalidReserva $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Anulada la reserva {$input['reserva']}."]);
    }

    /**
     * POST the filters of the last search: every collection found, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = ReservaSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $spreadsheet = (new ReservaSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.ReservaSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST reserva: the collection as Ver shows it, its neighbors and the
     * ceiling each line can be edited up to.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['reserva' => 'required|integer|min:0']);

        $number = (int) $input['reserva'];
        $repository = $this->repository();
        $reserve = $repository->find($number);
        if ($reserve === null) {
            $this->respond(['status' => false, 'msg' => "La reserva {$number} no existe.", 'vecinos' => $repository->neighbors($number)]);
        }

        $this->respond([
            'status' => true,
            'reserva' => $reserve->toArray(),
            'vecinos' => $repository->neighbors($number),
            'topes' => (new ReservaEditor(Database::mysqli()))->ceilings($number),
        ]);
    }

    /**
     * POST reserva.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $number = (int) ($_POST['reserva'] ?? 0);
        $repository = $this->repository();
        $reserve = $repository->find($number);
        if ($reserve === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new ReservaPdf(
            Issuer::current(Database::mysqli()),
            $reserve,
            $repository->createdBy($number),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ['assets/img/anulado.png'],
        ))->render()->Output('reserva_'.$reserve->number.'.pdf', 'I');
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
        $this->view->getView($this, 'Tesoreria/Recaudos/Reservas/'.$view, $data, true);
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

    private function catalog(): ReservaCatalog
    {
        return new ReservaCatalog(Database::connection());
    }

    private function repository(): ReservaRepository
    {
        return new ReservaRepository(Database::connection());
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
