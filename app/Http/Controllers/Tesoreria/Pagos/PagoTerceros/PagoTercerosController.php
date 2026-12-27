<?php

namespace App\Http\Controllers\Tesoreria\Pagos\PagoTerceros;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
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
use Modules\Contabilidad\TerceroSearch;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Tesoreria\DocumentoFirmado;
use Modules\Tesoreria\PagoTerceros\InvalidPagoTerceros;
use Modules\Tesoreria\PagoTerceros\PagoLinea;
use Modules\Tesoreria\PagoTerceros\PagoTerceros;
use Modules\Tesoreria\PagoTerceros\PagoTercerosAsiento;
use Modules\Tesoreria\PagoTerceros\PagoTercerosCatalog;
use Modules\Tesoreria\PagoTerceros\PagoTercerosLiquidacion;
use Modules\Tesoreria\PagoTerceros\PagoTercerosPdf;
use Modules\Tesoreria\PagoTerceros\PagoTercerosRecorder;
use Modules\Tesoreria\PagoTerceros\PagoTercerosRepository;
use Modules\Tesoreria\PagoTerceros\PagoTercerosSearch;
use Modules\Tesoreria\PagoTerceros\PagoTercerosSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Pagos > Pago Recaudo Terceros: crear, buscar y ver (con Guardar,
 * Anular, el PDF y el Excel). La lógica está en Modules\Tesoreria\PagoTerceros;
 * aquí solo se lee la petición y se responde. Reflejar está en
 * ReflejarPagoTercerosController. Guía: docs/es/tesoreria/pago-recaudo-terceros.md.
 */
class PagoTercerosController extends Controller
{
    /** La opción del menú, que da los permisos. */
    private const string OPTION = 'tesoreria/pagos/terceros/crear';

    /** Su ruta anterior, para las bases que no han sincronizado el menú. */
    private const string LEGACY_OPTION = 'tesoreria/pagos/terceros/buscar';

    private const string BASE_URL = '/tesoreria/pagos/terceros/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/pagos/terceros/crear');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * Lo abre el menú: quien solo puede consultar pasa a Buscar.
     */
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

        $this->render('buscar', 'Buscar', 3, ['cuentas' => $this->repository()->accounts(), 'pagados' => $this->repository()->paidConcepts(), 'botones' => [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::BASE_URL.'crear'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ]]);
    }

    /**
     * Guardar y Anular salen solo si está activo y con su fecha en un periodo
     * que el usuario tenga abierto.
     *
     * @param  string  $id  el número del pago; vacío abre el último
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $number = $id !== '' ? (int) $id : $this->repository()->latest();
        $payment = $this->repository()->find($number);
        $isOpen = $payment !== null && (new PeriodoCerrado(Database::mysqli()))->isOpenFor($this->userDocument(), $payment->date);
        $canChange = $isOpen && $payment->isActive();
        $canSave = $canChange && checkPermiso('u', $this->option());
        $this->render('ver', 'Ver', 2, ['consecutivo' => $number, 'editable' => $canSave, 'periodo_abierto' => $isOpen, 'botones' => [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::BASE_URL.'crear'],
            'anular' => ['mostrar' => $canChange && checkPermiso('d', $this->option()), 'funcion' => 'anular(objDocumento)'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$number],
            'pdf' => ['mostrar' => $payment !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL."buscar?documento={$number}"],
        ]]);
    }

    /**
     * POST: lo que se puede pagar y con qué.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'conceptos' => $catalog->concepts(),
            'cuentas' => (new SaldoContable(Database::connection()))->withBalances($catalog->bankAccounts()),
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
     * POST lo que se lleva escrito (ver PagoTerceros::draft()) y, al editar,
     * pago: lo que se debe y el comprobante que quedaría. No guarda nada.
     */
    public function liquidar(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        $catalog = $this->catalog();
        try {
            $draft = PagoTerceros::draft($_POST, $catalog);
        } catch (InvalidPagoTerceros $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $number = (int) $this->input('pago');
        $settlement = (new PagoTercerosLiquidacion($connection, $catalog))->of($draft, $number > 0 ? $number : null);
        $total = $settlement->total();
        $paid = $draft->paid($total);
        $error = implode(' ', $settlement->problems);
        $voucherLines = [];
        if ($error === '' && $draft->concepts !== [] && $paid <= 0) {
            $error = $total > 0 ? 'Lo que se debe no alcanza a mil pesos: quite el ajuste a miles.' : PagoTercerosRecorder::NOTHING_OWED;
        } elseif ($error === '' && $draft->payment !== null && $settlement->lines !== []) {
            try {
                $voucherLines = (new PagoTercerosAsiento($catalog))->lines($draft->thirdParty, $draft->payment, $draft->from, $draft->to, $settlement->lines, round($paid - $total, 2));
                $error = (new SaldoContable(Database::connection()))->refusal(SaldoContable::outgoing($voucherLines), $draft->date, $number > 0 ? new ComprobanteKey(PagoTercerosRecorder::VOUCHER_TYPE, $number) : null);
            } catch (InvalidPagoTerceros $e) {
                $error = $e->getMessage();
            }
        }
        $names = new LegacyNames($connection);

        $this->respond([
            'status' => true,
            'conceptos' => PagoLinea::byConcept($settlement->lines),
            'ya_pagados' => array_map(static fn (array $row): array => ['concept' => $row['line']->concept->label(), 'source' => $row['line']->sourceLabel(), 'date' => $row['line']->date, 'value' => $row['line']->value, 'payment' => $row['payment']], $settlement->alreadyPaid),
            'avisos' => $settlement->notices,
            'liquidado' => $total,
            'pagado' => $paid,
            'letras' => $this->inWords($paid),
            'periodo_abierto' => (new PeriodoCerrado($connection))->isOpenFor($this->userDocument(), $draft->date),
            'comprobante' => array_map(static fn (ComprobanteLine $line): array => [
                'account' => $line->account,
                'name' => $names->account($line->account),
                'cost_center' => $line->costCenter,
                'detail' => $line->detail,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
            ], $voucherLines),
            'error' => $error,
        ]);
    }

    /**
     * POST lo de PagoTerceros::fromInput().
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(PagoTerceros::fromInput($_POST, $this->catalog()), $this->guard(), $this->audit());
        } catch (InvalidPagoTerceros|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El pago {$number} se guardó con éxito.", 'consecutivo' => $number]);
    }

    /**
     * POST pago y lo mismo que guardar().
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);
        $number = $this->number();

        try {
            $this->recorder()->update($number, PagoTerceros::fromInput($_POST, $this->catalog()), $this->guard(), $this->audit());
        } catch (InvalidPagoTerceros|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El pago {$number} se actualizó con éxito."]);
    }

    /**
     * POST pago: lo anula con su comprobante.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        try {
            $this->recorder()->annul($this->number(), $this->guard(), $this->audit());
        } catch (InvalidPagoTerceros|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El pago se anuló con éxito.']);
    }

    /**
     * POST los filtros (ver PagoTercerosSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = PagoTercerosSearch::fromInput($_POST);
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

        $search = PagoTercerosSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $repository = $this->repository();
        $spreadsheet = (new PagoTercerosSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search->label($search->paid === '' ? '' : array_column($repository->paidConcepts(), 'name', 'code')[$search->paid] ?? ''),
            $repository->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.PagoTercerosSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST pago: el guardado y sus vecinos, para Ver.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $repository = $this->repository();
        $payment = $repository->find($number);
        if ($payment === null) {
            $this->respond(['status' => false, 'msg' => "El pago {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'documento' => $payment->toArray(),
            'letras' => $this->inWords($payment->value),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST pago.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $payment = $this->repository()->find($this->number());
        if ($payment === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new PagoTercerosPdf(
            Issuer::current(Database::mysqli()),
            $payment,
            $this->inWords($payment->value),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'assets/img/anulado.png',
            signatories: (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::PagoTerceros, $payment->number, $payment->date),
        ))->render()->Output('pago_recaudo_terceros_'.$payment->number.'.pdf', 'I');
        die();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data += ['editable' => false];
        $data['reflejar'] = false;
        $data['titulo_pagina'] = 'Pago de recaudo a terceros';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['js'] = 'Tesoreria/Pagos/pago_terceros.js';
        $this->view->getView($this, 'Tesoreria/Pagos/PagoTerceros/'.$view, $data, true);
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

    private function userDocument(): string
    {
        return (string) ($_SESSION['cedulausu'] ?? '');
    }

    private function number(): int
    {
        return (int) $this->validate($_POST, ['pago' => 'required|integer|min:1'])['pago'];
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function catalog(): PagoTercerosCatalog
    {
        return new PagoTercerosCatalog(Database::mysqli());
    }

    private function recorder(): PagoTercerosRecorder
    {
        return new PagoTercerosRecorder(Database::mysqli(), $this->catalog(), new SaldoContable(Database::connection()));
    }

    private function repository(): PagoTercerosRepository
    {
        $connection = Database::mysqli();
        $catalog = $this->catalog();

        return new PagoTercerosRepository(Database::connection(), new LegacyNames($connection), $catalog, new PagoTercerosLiquidacion($connection, $catalog));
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
