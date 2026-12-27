<?php

namespace App\Http\Controllers\Tesoreria\Traslados;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Identity\Identity;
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
use Modules\Contabilidad\Reflejo\TrasladoBancario\ContabilizacionTrasladoBancario;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Tesoreria\DocumentoFirmado;
use Modules\Tesoreria\TrasladoBancario\InvalidTraslado;
use Modules\Tesoreria\TrasladoBancario\Traslado;
use Modules\Tesoreria\TrasladoBancario\TrasladoCatalog;
use Modules\Tesoreria\TrasladoBancario\TrasladoNetwork;
use Modules\Tesoreria\TrasladoBancario\TrasladoPdf;
use Modules\Tesoreria\TrasladoBancario\TrasladoRecorder;
use Modules\Tesoreria\TrasladoBancario\TrasladoRepository;
use Modules\Tesoreria\TrasladoBancario\TrasladoSearch;
use Modules\Tesoreria\TrasladoBancario\TrasladoSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Traslados > Traslados bancos: crear, buscar y ver (con Guardar,
 * Anular, Reversar, el PDF y el Excel). La lógica está en
 * Modules\Tesoreria\TrasladoBancario; aquí solo se lee la petición y se
 * responde. Guía: docs/es/tesoreria/traslados-bancos.md.
 */
class TrasladosBancosController extends Controller
{
    /** La opción del menú, que da los permisos. */
    private const string OPTION = 'tesoreria/traslados/bancos/crear';

    private const string BASE_URL = '/tesoreria/traslados/bancos/';

    private ?TrasladoNetwork $network = null;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/traslados/bancos/crear');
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

        $this->render('buscar', 'Buscar', 3, ['cuentas' => $this->repository()->accounts(), 'botones' => [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ]]);
    }

    /**
     * Guardar, Anular y Reversar salen solo si está activo y nadie lo devuelve.
     * Los dos primeros piden su fecha en un periodo abierto para el usuario;
     * Reversar lleva su propia fecha y, como antes, el permiso de crear.
     */
    public function ver(string $identificador = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $identificador;
        $transfer = $this->repository()->find($number);
        $isOpen = $transfer !== null && (new PeriodoCerrado(Database::mysqli()))->isOpenFor($this->userDocument(), $transfer->date);
        $isFree = $transfer !== null && $transfer->isActive() && $transfer->returnedBy === null;
        $canSave = $isFree && $isOpen && $transfer->isInternal && checkPermiso('u', self::OPTION);
        $this->render('ver', 'Ver', 2, ['consecutivo' => $number, 'editable' => $canSave, 'periodo_abierto' => $isOpen, 'botones' => [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'anular' => ['mostrar' => $isFree && $isOpen && checkPermiso('d', self::OPTION), 'funcion' => 'anularTraslado()'],
            'estado' => ['mostrar' => $isFree && checkPermiso('w', self::OPTION), 'nombre' => 'Reversar', 'funcion' => 'abrirReversion()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$number],
            'pdf' => ['mostrar' => $transfer !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL."buscar?documento={$number}"],
        ]]);
    }

    /**
     * POST: los centros de costo y las cuentas bancarias activas, y las entidades
     * a las que se puede trasladar.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $catalog = $this->catalog();
        $this->respond(['status' => true, 'centros' => $catalog->costCenters(), 'cuentas' => (new SaldoContable(Database::connection()))->withBalances($catalog->bankAccounts()), 'entidades' => $this->network()->destinations()]);
    }

    /**
     * POST destino: los centros de costo y las cuentas bancarias de otra entidad
     * de la red.
     */
    public function getEntidad(): void
    {
        $this->requirePermission('r', json: true);

        try {
            $catalog = new TrasladoCatalog($this->network()->connect((string) ($_POST['destino'] ?? '')));
        } catch (InvalidTraslado $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'centros' => $catalog->costCenters(), 'cuentas' => $catalog->bankAccounts()]);
    }

    /**
     * POST traslado (el que se edita, o vacío): los SSF que se pueden devolver.
     */
    public function getPendientes(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => $this->catalog()->pendingReturns($this->editedNumber())]);
    }

    /**
     * POST fecha, concepto, destino y lineas (ver Traslado::draft()), y traslado
     * si se edita uno: el comprobante que quedaría, o por qué no se puede. No
     * guarda nada.
     */
    public function previsualizar(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        $voucherLines = [];
        $error = '';
        try {
            $draft = Traslado::draft($_POST, $this->catalog(), $this->network());
        } catch (InvalidTraslado $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        try {
            $number = $this->editedNumber();
            $voucherLines = $this->recorder()->voucherLines($draft, $number);
            $error = (new SaldoContable(Database::connection()))->refusal(SaldoContable::outgoing($voucherLines), $draft->date, $number === null ? null : new ComprobanteKey(ContabilizacionTrasladoBancario::VOUCHER_TYPE, $number));
        } catch (InvalidTraslado $e) {
            $error = $e->getMessage();
        }
        $names = new LegacyNames($connection);

        $this->respond([
            'status' => true,
            'letras' => $this->inWords($draft->total()),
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
     * POST fecha, concepto, destino y lineas (ver Traslado::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(Traslado::fromInput($_POST, $this->catalog(), $this->network()), $this->guard(), $this->audit(), $this->userName());
        } catch (InvalidTraslado|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El traslado {$number} se guardó con éxito.", 'consecutivo' => $number]);
    }

    /**
     * POST traslado y lo mismo que guardar().
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);
        $number = $this->number();

        try {
            $this->recorder()->update($number, Traslado::fromInput($_POST, $this->catalog(), $this->network()), $this->guard(), $this->audit());
        } catch (InvalidTraslado|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El traslado {$number} se actualizó con éxito."]);
    }

    /**
     * POST traslado: lo anula con su comprobante.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        try {
            $this->recorder()->annul($this->number(), $this->guard(), $this->audit());
        } catch (InvalidTraslado|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El traslado se anuló con éxito.']);
    }

    /**
     * POST traslado, fecha y concepto: lo reversa con esa fecha.
     */
    public function reversar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $this->recorder()->reverse($this->number(), (string) ($_POST['fecha'] ?? ''), (string) ($_POST['concepto'] ?? ''), $this->guard(), $this->audit(), $this->userName());
        } catch (InvalidTraslado|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El traslado se reversó con éxito.']);
    }

    /**
     * POST los filtros (ver TrasladoSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = TrasladoSearch::fromInput($_POST);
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

        $search = TrasladoSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $spreadsheet = (new TrasladoSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.TrasladoSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST traslado: el guardado y sus vecinos, para Ver.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $repository = $this->repository();
        $transfer = $repository->find($number);
        if ($transfer === null) {
            $this->respond(['status' => false, 'msg' => "El traslado {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'documento' => $transfer->toArray(),
            'letras' => $this->inWords($transfer->total()),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST traslado.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $transfer = $this->repository()->find($this->number());
        if ($transfer === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        $userName = $transfer->userName;
        (new TrasladoPdf(
            Issuer::current(Database::mysqli()),
            $transfer,
            $this->inWords($transfer->total()),
            $userName === '' ? '' : (Identity::users()->byUsername($userName)?->displayName ?? $userName),
            (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::TrasladoBancario, $transfer->number, $transfer->date),
            Branding::logoPath(),
            $this->userName(),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            match ($transfer->status) {
                'N' => 'assets/img/anulado.png',
                'R' => 'assets/img/reversado.png',
                default => '',
            },
        ))->render()->Output('comprobante_traslado_'.$transfer->number.'.pdf', 'I');
        die();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = 'Traslados bancarios';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['js'] = 'Tesoreria/Traslados/traslados_bancos.js';
        $this->view->getView($this, 'Tesoreria/Traslados/Bancos/'.$view, $data, true);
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

    private function userName(): string
    {
        return (string) ($_SESSION['nickusu'] ?? '');
    }

    /**
     * El traslado que se edita, o null si se está creando.
     */
    private function editedNumber(): ?int
    {
        $number = (int) ($_POST['traslado'] ?? 0);

        return $number > 0 ? $number : null;
    }

    private function number(): int
    {
        return (int) $this->validate($_POST, ['traslado' => 'required|integer|min:1'])['traslado'];
    }

    private function catalog(): TrasladoCatalog
    {
        return new TrasladoCatalog(Database::mysqli());
    }

    private function network(): TrasladoNetwork
    {
        return $this->network ??= new TrasladoNetwork();
    }

    private function recorder(): TrasladoRecorder
    {
        return new TrasladoRecorder(Database::mysqli(), $this->catalog(), $this->network(), new SaldoContable(Database::connection()));
    }

    private function repository(): TrasladoRepository
    {
        return new TrasladoRepository(Database::connection(), new LegacyNames(Database::mysqli()), $this->network(), $this->catalog());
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
