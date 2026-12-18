<?php

namespace App\Http\Controllers\Tesoreria\Pagos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\NotaBancaria\CuentaBancaria;
use Modules\Tesoreria\NotaBancaria\GastoBancario;
use Modules\Tesoreria\NotaBancaria\InvalidNotaBancaria;
use Modules\Tesoreria\NotaBancaria\NotaBancariaCatalog;
use Modules\Tesoreria\NotaBancaria\NotaBancariaPdf;
use Modules\Tesoreria\NotaBancaria\NotaBancariaRecorder;
use Modules\Tesoreria\NotaBancaria\NotaBancariaRepository;
use Modules\Tesoreria\NotaBancaria\NotaBancariaSearch;
use Modules\Tesoreria\NotaBancaria\NotaBancariaSpreadsheet;
use Modules\Tesoreria\NotaBancaria\NuevaNotaBancaria;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Pago > Notas DB y CR Bancos: crear, buscar (with Anular and
 * the Excel), ver (with the PDF) and editar. Replaces
 * teso-notasbancarias_new.php, teso-buscanotasbancarias_new.php,
 * teso-editanotasbancarias_new.php, teso-notasbancariaspdf_new.php,
 * teso-buscanotasbancariasexcel.php and their backend under
 * vue/tesoreria/, which were deleted. The logic lives in
 * Modules\Tesoreria\NotaBancaria; this controller only reads the request
 * and answers.
 */
class NotasBancariasController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'tesoreria/pagos/notas-bancarias/crear';

    /**
     * The option's former path, which databases whose menu has not been
     * synced yet still carry the permissions under.
     */
    private const string LEGACY_OPTION = 'teso-notasbancarias_new';

    private const string CREATE_URL = '/tesoreria/pagos/notas-bancarias/crear';

    private const string SEARCH_URL = '/tesoreria/pagos/notas-bancarias/buscar';

    private const string VIEW_URL = '/tesoreria/pagos/notas-bancarias/ver/';

    private const string EDIT_URL = '/tesoreria/pagos/notas-bancarias/editar/';

    private const string TITLE = 'Notas DB y CR Bancos';

    private const string SCRIPT = 'Tesoreria/Pagos/notas_bancarias.js';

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
     * @param  string  $numero  the note's number
     */
    public function ver(string $numero): void
    {
        $this->requirePermission('r');

        $number = (int) $numero;
        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
        ];
        $data['consecutivo'] = $number;
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * @param  string  $numero  the note's number
     */
    public function editar(string $numero): void
    {
        $this->requirePermission('w');

        $number = (int) $numero;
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
     * Today, the movement types, the cost centers and the bank accounts.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'fecha' => $this->today(),
            'tipos' => $catalog->movementTypes(),
            'centros' => $catalog->costCenters(),
            'cuentas' => array_map(fn (CuentaBancaria $account): array => $account->toArray(), $catalog->bankAccounts()),
        ]);
    }

    /**
     * POST fecha, centro_costo: the active charges with their account.
     */
    public function getGastos(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['fecha' => 'required|date_format:Y-m-d', 'centro_costo' => 'required|string|max:4']);

        $this->respond([
            'status' => true,
            'gastos' => array_map(fn (GastoBancario $charge): array => $charge->toArray(), $this->catalog()->bankCharges((string) $input['fecha'], (string) $input['centro_costo'])),
        ]);
    }

    /**
     * POST cuenta_bancaria: the account typed by its number.
     */
    public function getCuenta(): void
    {
        $this->requirePermission('w', json: true);

        $account = $this->catalog()->bankAccount($this->text('cuenta_bancaria'));
        if ($account === null) {
            $this->respond(['status' => false, 'msg' => 'Número de cuenta bancaria equivocado.']);
        }
        $this->respond(['status' => true, 'cuenta' => $account->toArray()]);
    }

    /**
     * POST fecha, concepto, tipo_mov, lineas (JSON).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(NuevaNotaBancaria::fromInput($_POST), $this->guard(), $this->audit(), $this->login());
        } catch (InvalidNotaBancaria|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Guardada la nota bancaria {$number}.", 'consecutivo' => $number]);
    }

    /**
     * POST nota, fecha, concepto, lineas (JSON).
     */
    public function actualizar(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['nota' => 'required|integer|min:1']);

        $number = (int) $input['nota'];
        try {
            $this->recorder()->update($number, NuevaNotaBancaria::fromInput($_POST), $this->guard(), $this->audit());
        } catch (InvalidNotaBancaria|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Actualizada la nota bancaria {$number}.", 'consecutivo' => $number]);
    }

    /**
     * POST the filters (see NotaBancariaSearch::fromInput()): one page of notes.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = NotaBancariaSearch::fromInput($_POST);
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
     * POST nota, razon: annuls an active note.
     */
    public function anular(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['nota' => 'required|integer|min:1']);

        try {
            $this->recorder()->annul((int) $input['nota'], $this->text('razon'), $this->today(), $this->guard(), $this->audit(), $this->login());
        } catch (InvalidNotaBancaria|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Anulada la nota bancaria {$input['nota']}."]);
    }

    /**
     * POST the filters of the last search: every note found, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = NotaBancariaSearch::fromInput($_POST)->all();
        $spreadsheet = (new NotaBancariaSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.NotaBancariaSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST nota: the note as Ver and Editar show it, its neighbors and
     * whether it may be changed; for Editar, also what Crear loads.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['nota' => 'required|integer|min:0']);

        $number = (int) $input['nota'];
        $repository = $this->repository();
        $note = $repository->find($number);
        if ($note === null) {
            $this->respond(['status' => false, 'msg' => "La nota bancaria {$number} no existe.", 'vecinos' => $repository->neighbors($number)]);
        }

        $canWrite = (bool) checkPermiso('w', $this->option());
        $response = [
            'status' => true,
            'nota' => $note->toArray(),
            'vecinos' => $repository->neighbors($number),
            'puede_cambiar' => $canWrite && $this->recorder()->canChange($note->status, $note->date, $this->userDocument()),
        ];
        if ($canWrite && ($_POST['edicion'] ?? '') === '1') {
            $catalog = $this->catalog();
            $response['centros'] = $catalog->costCenters();
            $response['cuentas'] = array_map(fn (CuentaBancaria $account): array => $account->toArray(), $catalog->bankAccounts());
        }
        $this->respond($response);
    }

    /**
     * POST nota.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $number = (int) ($_POST['nota'] ?? 0);
        $repository = $this->repository();
        $note = $repository->find($number);
        if ($note === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new NotaBancariaPdf(
            Issuer::current(Database::mysqli()),
            $note,
            $repository->signatories($note->fiscalYear),
            $note->createdBy === '' ? '' : $repository->userName($note->createdBy),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            [$note->status === 'R' ? 'imagenes/reversado02.png' : 'assets/img/anulado.png'],
        ))->render()->Output('nota_bancaria_'.$note->number.'.pdf', 'I');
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
        $this->view->getView($this, 'Tesoreria/Pagos/NotasBancarias/'.$view, $data, true);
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

    private function guard(): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado(Database::mysqli()), $this->userDocument());
    }

    private function today(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');
    }

    private function login(): string
    {
        return (string) ($_SESSION['nickusu'] ?? '');
    }

    private function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function userDocument(): string
    {
        return (string) ($_SESSION['cedulausu'] ?? '');
    }

    private function catalog(): NotaBancariaCatalog
    {
        return new NotaBancariaCatalog(Database::connection());
    }

    private function recorder(): NotaBancariaRecorder
    {
        return new NotaBancariaRecorder(Database::mysqli(), $this->catalog());
    }

    private function repository(): NotaBancariaRepository
    {
        return new NotaBancariaRepository(Database::connection());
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
