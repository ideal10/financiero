<?php

namespace App\Http\Controllers\Tesoreria\Pagos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Tesoreria\Recursos\CodigosNotasBancariasController;
use App\Pdf\DocumentSigners;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Tesoreria\DocumentoFirmado;
use Modules\Tesoreria\IngresosInternos\RubroLiquidacion;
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
 * Tesorería > Pago > Notas DB y CR Bancos: crear, buscar (con el Excel) y ver,
 * que también cambia una nota activa, la anula y saca el PDF. La lógica está en
 * Modules\Tesoreria\NotaBancaria; aquí solo se lee la petición y se responde.
 * Ver docs/es/tesoreria/notas-bancarias.md.
 */
class NotasBancariasController extends Controller
{
    /** La opción de menú de la que toma los permisos. */
    private const string OPTION = 'tesoreria/pagos/notas-bancarias/crear';

    /** Su ruta anterior, para las bases que no han sincronizado el menú. */
    private const string LEGACY_OPTION = 'teso-notasbancarias_new';

    private const string BASE_URL = '/tesoreria/pagos/notas-bancarias/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/pagos/notas-bancarias/crear');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        if (! checkPermiso('w', $this->option()) && checkPermiso('r', $this->option())) {
            header('location: '.URL.self::BASE_URL.'buscar');
            die();
        }
        $this->requirePermission('w');

        $this->render('crear', 'Crear', 1, ['botones' => [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => checkPermiso('r', $this->option()), 'url' => URL.self::BASE_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
        ]]);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $repository = $this->repository();
        $this->render('buscar', 'Buscar', 3, ['cuentas' => $repository->accounts(), 'gastos' => $repository->charges(), 'botones' => [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::BASE_URL.'crear'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ]]);
    }

    /**
     * La nota: se puede cambiar o anular mientras esté activa, su fecha esté
     * abierta y no haya entrado en una conciliación cerrada.
     */
    public function ver(string $numero): void
    {
        $this->requirePermission('r');

        $number = (int) $numero;
        $note = $this->repository()->find($number);
        $lockReason = $note === null ? '' : $this->recorder()->lockReason($note, $this->guard());
        $canChange = $note !== null && $lockReason === '';
        $canSave = $canChange && checkPermiso('u', $this->option());
        $this->render('ver', 'Ver', 2, ['consecutivo' => $number, 'editable' => $canSave, 'motivo_consulta' => $lockReason, 'botones' => [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::BASE_URL.'crear'],
            'anular' => ['mostrar' => $canChange && checkPermiso('d', $this->option()), 'funcion' => 'anularNota()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$number],
            'pdf' => ['mostrar' => $note !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL."buscar?documento={$number}"],
        ]]);
    }

    /**
     * Los centros de costo y las cuentas bancarias.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'centros' => $catalog->costCenters(),
            'cuentas' => array_map(static fn (CuentaBancaria $account): array => $account->toArray(), $catalog->bankAccounts()),
        ]);
    }

    /**
     * POST fecha, centro_costo: los gastos e ingresos activos con su cuenta.
     */
    public function getGastos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['fecha' => 'required|date_format:Y-m-d', 'centro_costo' => 'required|string|max:4']);

        $this->respond([
            'status' => true,
            'gastos' => array_map(static fn (GastoBancario $charge): array => $charge->toArray(), $this->catalog()->bankCharges((string) $input['fecha'], (string) $input['centro_costo'])),
        ]);
    }

    /**
     * POST fecha, concepto, lineas (JSON) y nota (la que se edita): lo que
     * quedaría al guardar. No guarda nada.
     */
    public function previsualizar(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        try {
            $draft = NuevaNotaBancaria::draft($_POST);
        } catch (InvalidNotaBancaria $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $number = (int) $this->text('nota');
        $error = '';
        $preview = ['entries' => [], 'budget' => [], 'without_budget' => [], 'repeated' => []];
        try {
            $preview = $this->recorder()->preview($draft, $number ?: null);
        } catch (InvalidNotaBancaria $e) {
            $error = $e->getMessage();
        }
        $names = new LegacyNames($connection);

        $this->respond([
            'status' => true,
            'error' => $error,
            'letras' => $this->inWords($draft->total()),
            'periodo_abierto' => (new PeriodoCerrado($connection))->isOpenFor($this->userDocument(), $draft->date),
            'comprobante' => array_map(static fn (ComprobanteLine $line): array => [
                'account' => $line->account,
                'name' => $names->account($line->account),
                'cost_center' => $line->costCenter,
                'detail' => $line->detail,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
            ], $preview['entries']),
            'presupuesto' => (new RubroLiquidacion(Database::connection()))->budget($preview['budget']),
            'sin_rubro' => $preview['without_budget'],
            'repetidas' => $preview['repeated'],
            'sin_saldo' => (new SaldoContable(Database::connection()))->refusal(SaldoContable::outgoing($preview['entries']), $draft->date, $number > 0 ? new ComprobanteKey(NotaBancariaRecorder::VOUCHER_TYPE, $number) : null),
        ]);
    }

    /**
     * POST fecha, concepto, lineas (JSON).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(NuevaNotaBancaria::fromInput($_POST), $this->guard(), $this->audit(), $this->login());
        } catch (InvalidNotaBancaria|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se guardó la nota bancaria {$number}.", 'consecutivo' => $number]);
    }

    /**
     * POST nota, fecha, concepto, lineas (JSON).
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);

        $number = $this->number();
        try {
            $this->recorder()->update($number, NuevaNotaBancaria::fromInput($_POST), $this->guard(), $this->audit());
        } catch (InvalidNotaBancaria|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se actualizó la nota bancaria {$number}."]);
    }

    /**
     * POST nota, razon.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        $number = $this->number();
        $today = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');
        try {
            $this->recorder()->annul($number, $this->text('razon'), $today, $this->guard(), $this->audit(), $this->login());
        } catch (InvalidNotaBancaria|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se anuló la nota bancaria {$number}."]);
    }

    /**
     * POST los filtros (ver NotaBancariaSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = NotaBancariaSearch::fromInput($_POST);
        $repository = $this->repository();
        $found = $repository->search($search);
        $this->respond([
            'status' => true,
            'data' => $found['rows'],
            'total' => $found['total'],
            'estados' => $repository->statusTotals($search),
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($found['total'] / $search->perPage)),
        ]);
    }

    /**
     * POST los filtros de la última búsqueda: todas las notas, en Excel.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = NotaBancariaSearch::fromInput([...$_POST, 'por_pagina' => '']);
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
     * POST nota.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $repository = $this->repository();
        $note = $repository->find($number);
        if ($note === null) {
            $this->respond(['status' => false, 'msg' => "La nota bancaria {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'documento' => [...$note->toArray(), 'created_by' => $note->createdBy, 'budget' => (new RubroLiquidacion(Database::connection()))->budget($note->budget)],
            'letras' => $this->inWords($note->total()),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST nota.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $repository = $this->repository();
        $note = $repository->find($this->number());
        if ($note === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        $signatories = (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::NotaBancaria, $note->number, $note->date);
        (new NotaBancariaPdf(
            Issuer::current(Database::mysqli()),
            $note,
            $this->inWords($note->total()),
            (new RubroLiquidacion(Database::connection()))->budget($note->budget),
            $signatories === [] ? $repository->formerSignatories($note->fiscalYear) : $signatories,
            Branding::logoPath(),
            $this->login(),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $note->status === 'R' ? 'imagenes/reversado02.png' : 'assets/img/anulado.png',
        ))->render()->Output('nota_bancaria_'.$note->number.'.pdf', 'I');
        die();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = 'Notas DB y CR Bancos';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['parametriza'] = CodigosNotasBancariasController::canOpen();
        $data['js'] = 'Tesoreria/Pagos/notas_bancarias.js';
        $this->view->getView($this, 'Tesoreria/Pagos/NotasBancarias/'.$view, $data, true);
    }

    private function number(): int
    {
        return (int) $this->validate($_POST, ['nota' => 'required|integer|min:1'])['nota'];
    }

    private function inWords(float $amount): string
    {
        return convertir($amount).' PESOS M/CTE';
    }

    /**
     * Quién hace el cambio, desde dónde y cuándo, bajo la opción de esta pantalla.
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
        return new NotaBancariaRepository(Database::connection(), new LegacyNames(Database::mysqli()));
    }

    /**
     * La ruta con que la sesión guarda los permisos de esta pantalla.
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
