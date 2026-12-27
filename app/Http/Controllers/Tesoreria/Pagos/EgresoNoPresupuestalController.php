<?php

namespace App\Http\Controllers\Tesoreria\Pagos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\DocumentSigners;
use App\Pdf\Issuer;
use App\Storage;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\TerceroSearch;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Tesoreria\DocumentoFirmado;
use Modules\Tesoreria\EgresoNoPresupuestal\ArchivoResolucion;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestal;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalAfectacion;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalAsiento;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalCatalog;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalPdf;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalRecorder;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalRepository;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalSearch;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalSpreadsheet;
use Modules\Tesoreria\EgresoNoPresupuestal\InvalidEgresoNoPresupuestal;
use Modules\Tesoreria\IngresosInternos\RubroLiquidacion;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Tesorería > Pagos > Egreso no presupuestal: crear, buscar y ver (con Guardar,
 * Anular, el PDF y el Excel). La lógica está en
 * Modules\Tesoreria\EgresoNoPresupuestal; aquí solo se lee la petición y se
 * responde. Guía: docs/es/tesoreria/egreso-no-presupuestal.md.
 */
class EgresoNoPresupuestalController extends Controller
{
    /** La opción del menú, que da los permisos. */
    private const string OPTION = 'tesoreria/pagos/egreso-no-presupuestal/crear';

    private const string BASE_URL = '/tesoreria/pagos/egreso-no-presupuestal/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/pagos/egreso-no-presupuestal/crear');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * La abre el menú: quien solo puede consultar pasa a Buscar.
     */
    public function crear(): void
    {
        if (! checkPermiso('w', self::OPTION) && checkPermiso('r', self::OPTION)) {
            header('location: '.URL.self::BASE_URL.'buscar');
            die();
        }
        $this->requirePermission('w');

        $this->render('crear', 'Crear', 1, ['botones' => [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => checkPermiso('r', self::OPTION), 'url' => URL.self::BASE_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
        ]]);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $this->render('buscar', 'Buscar', 3, ['cuentas' => $this->repository()->accounts(), 'pagados' => $this->repository()->paidConcepts(), 'botones' => [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ]]);
    }

    /**
     * Guardar y Anular salen solo si está activo y con su fecha en un periodo
     * que el usuario tenga abierto.
     */
    public function ver(string $identificador = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $identificador;
        $disbursement = $this->repository()->find($number);
        $isOpen = $disbursement !== null && (new PeriodoCerrado(Database::mysqli()))->isOpenFor($this->userDocument(), $disbursement->date);
        $canChange = $isOpen && $disbursement->isActive();
        $canSave = $canChange && checkPermiso('u', self::OPTION);
        $this->render('ver', 'Ver', 2, ['consecutivo' => $number, 'editable' => $canSave, 'periodo_abierto' => $isOpen, 'botones' => [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'anular' => ['mostrar' => $canChange && checkPermiso('d', self::OPTION), 'funcion' => 'anular(objDocumento)'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$number],
            'pdf' => ['mostrar' => $disbursement !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL."buscar?documento={$number}"],
        ]]);
    }

    /**
     * POST: lo que se puede pagar, las retenciones, los centros de costo y con
     * qué se puede pagar.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'conceptos' => $catalog->concepts(),
            'retenciones' => $catalog->withholdings(),
            'centros' => $catalog->costCenters(),
            'cuentas' => (new SaldoContable(Database::connection()))->withBalances($catalog->bankAccounts()),
            'medios' => $catalog->paymentMediums(),
            'hay_caja' => $catalog->cashAccount() !== '',
        ]);
    }

    /**
     * POST keyword y person (1 jurídica, 2 natural, vacío todas): los terceros
     * activos con esas palabras en el documento o el nombre.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, ...(new TerceroSearch(Database::connection()))->find($this->input('keyword'), $this->input('person'))]);
    }

    /**
     * POST lo que se lleva escrito (ver EgresoNoPresupuestal::draft()): el
     * comprobante y los rubros que quedarían, o por qué no se puede. No guarda nada.
     */
    public function previsualizar(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        $catalog = $this->catalog();
        $voucherLines = [];
        $budgetRows = [];
        $error = '';
        try {
            $draft = EgresoNoPresupuestal::draft($_POST, $catalog);
        } catch (InvalidEgresoNoPresupuestal $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        try {
            $entry = new EgresoNoPresupuestalAsiento($catalog);
            $accounts = $entry->accounts($draft);
            if ($draft->net() < 0) {
                $error = $draft->lines === [] ? '' : EgresoNoPresupuestal::WITHHOLDINGS_ABOVE;
            } elseif ($draft->payment !== null) {
                $voucherLines = $entry->lines($draft, $draft->payment, $accounts);
            }
            $budgetRows = (new EgresoNoPresupuestalAfectacion($catalog))->rows($draft);
            if ($error === '') {
                $number = (int) $this->input('egreso');
                $error = (new SaldoContable(Database::connection()))->refusal(SaldoContable::outgoing($voucherLines), $draft->date, $number > 0 ? new ComprobanteKey(EgresoNoPresupuestalRecorder::VOUCHER_TYPE, $number) : null);
            }
        } catch (InvalidEgresoNoPresupuestal $e) {
            $error = $e->getMessage();
        }
        $names = new LegacyNames($connection);

        $this->respond([
            'status' => true,
            'letras' => $this->inWords(max(0.0, $draft->net())),
            'periodo_abierto' => (new PeriodoCerrado($connection))->isOpenFor($this->userDocument(), $draft->date),
            'comprobante' => array_map(static fn (ComprobanteLine $line): array => [
                'account' => $line->account,
                'name' => $names->account($line->account),
                'cost_center' => $line->costCenter,
                'detail' => $line->detail,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
            ], $voucherLines),
            'presupuesto' => $this->rubros($budgetRows),
            'error' => $error,
        ]);
    }

    /**
     * POST lo de EgresoNoPresupuestal::fromInput() y, si hay, `archivo`.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $files = $this->files();
        $file = null;
        try {
            $disbursement = EgresoNoPresupuestal::fromInput($_POST, $this->catalog());
            $file = $files->store($_FILES['archivo'] ?? null);
            $number = $this->recorder()->create($disbursement, $this->guard(), $this->audit(), $file ?? '');
        } catch (InvalidEgresoNoPresupuestal|InvalidComprobanteWrite $e) {
            $files->discard($file);
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (Throwable $e) {
            $files->discard($file);

            throw $e;
        }

        $this->respond(['status' => true, 'msg' => "El egreso {$number} se guardó con éxito.", 'consecutivo' => $number]);
    }

    /**
     * POST egreso y lo mismo que guardar(); sin `archivo` conserva el que tenía,
     * a menos que venga quitar_archivo.
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);
        $number = $this->number();

        $files = $this->files();
        $file = null;
        try {
            $disbursement = EgresoNoPresupuestal::fromInput($_POST, $this->catalog());
            $file = $files->store($_FILES['archivo'] ?? null);
            $this->recorder()->update($number, $disbursement, $this->guard(), $this->audit(), $file ?? ($this->input('quitar_archivo') === '1' ? '' : null));
        } catch (InvalidEgresoNoPresupuestal|InvalidComprobanteWrite $e) {
            $files->discard($file);
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (Throwable $e) {
            $files->discard($file);

            throw $e;
        }

        $this->respond(['status' => true, 'msg' => "El egreso {$number} se actualizó con éxito."]);
    }

    /**
     * POST egreso: lo anula con su comprobante.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        try {
            $this->recorder()->annul($this->number(), $this->guard(), $this->audit());
        } catch (InvalidEgresoNoPresupuestal|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El egreso se anuló con éxito.']);
    }

    /**
     * POST los filtros (ver EgresoNoPresupuestalSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = EgresoNoPresupuestalSearch::fromInput($_POST);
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
     * POST los filtros de la última búsqueda: todos los encontrados, en Excel.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = EgresoNoPresupuestalSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $spreadsheet = (new EgresoNoPresupuestalSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.EgresoNoPresupuestalSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST egreso: el guardado y sus vecinos, para Ver.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $repository = $this->repository();
        $disbursement = $repository->find($number);
        if ($disbursement === null) {
            $this->respond(['status' => false, 'msg' => "El egreso {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'documento' => $disbursement->toArray() + ['budget' => $this->rubros($disbursement->budget)],
            'archivo_url' => $this->files()->url($disbursement->file),
            'letras' => $this->inWords($disbursement->net()),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST egreso.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $disbursement = $this->repository()->find($this->number());
        if ($disbursement === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new EgresoNoPresupuestalPdf(
            Issuer::current(Database::mysqli()),
            $disbursement,
            $this->inWords($disbursement->net()),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'assets/img/anulado.png',
            signatories: (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::EgresoNoPresupuestal, $disbursement->number, $disbursement->date),
            budget: $this->rubros($disbursement->budget),
        ))->render()->Output('egreso_no_presupuestal_'.$disbursement->number.'.pdf', 'I');
        die();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = 'Egreso no presupuestal';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['js'] = 'Tesoreria/Pagos/egreso_no_presupuestal.js';
        $this->view->getView($this, 'Tesoreria/Pagos/EgresoNoPresupuestal/'.$view, $data, true);
    }

    /**
     * Los rubros con el código completo y los nombres, como en la ejecución.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{rubro: string, rubro_name: string, source: string, source_name: string, value: float}>
     */
    private function rubros(array $rows): array
    {
        return $rows === [] ? [] : (new RubroLiquidacion(Database::connection()))->budget($rows);
    }

    /**
     * convertir() (conversor.php) seguido de "PESOS M/CTE".
     */
    private function inWords(float $amount): string
    {
        return convertir($amount).' PESOS M/CTE';
    }

    /**
     * Quién actúa, desde dónde y cuándo, para la auditoría.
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

    private function guard(): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado(Database::mysqli()), $this->userDocument());
    }

    private function userDocument(): string
    {
        return (string) ($_SESSION['cedulausu'] ?? '');
    }

    private function number(): int
    {
        return (int) $this->validate($_POST, ['egreso' => 'required|integer|min:1'])['egreso'];
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function files(): ArchivoResolucion
    {
        return new ArchivoResolucion(Storage::uploads(), (string) ($_SESSION['codigo_dominio'] ?? ''));
    }

    private function catalog(): EgresoNoPresupuestalCatalog
    {
        return new EgresoNoPresupuestalCatalog(Database::mysqli());
    }

    private function recorder(): EgresoNoPresupuestalRecorder
    {
        return new EgresoNoPresupuestalRecorder(Database::mysqli(), $this->catalog(), new SaldoContable(Database::connection()));
    }

    private function repository(): EgresoNoPresupuestalRepository
    {
        return new EgresoNoPresupuestalRepository(Database::connection(), new LegacyNames(Database::mysqli()));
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
