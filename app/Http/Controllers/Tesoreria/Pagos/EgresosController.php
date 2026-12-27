<?php

namespace App\Http\Controllers\Tesoreria\Pagos;

use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Presupuesto\Rp\ComisionesPorLegalizarQuery;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Tesoreria\Egreso\AuditoriaEgreso;
use Modules\Tesoreria\Egreso\EgresoCatalog;
use Modules\Tesoreria\Egreso\EgresoDetailRepository;
use Modules\Tesoreria\Egreso\EgresoImpreso;
use Modules\Tesoreria\Egreso\EgresoLiquidado;
use Modules\Tesoreria\Egreso\EgresoPdf;
use Modules\Tesoreria\Egreso\EgresoRecorder;
use Modules\Tesoreria\Egreso\EgresoRepository;
use Modules\Tesoreria\Egreso\EgresoSearch;
use Modules\Tesoreria\Egreso\EgresoSpreadsheet;
use Modules\Tesoreria\Egreso\FormaPago;
use Modules\Tesoreria\Egreso\InvalidEgreso;
use Modules\Tesoreria\Egreso\NuevoEgreso;
use Modules\Tesoreria\Egreso\PagoRubro;
use Modules\Tesoreria\Egreso\RetencionOrden;
use Modules\Tesoreria\Obligacion\ObligacionRepository;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Pago > Egresos: crear (paga toda la obligación o una parte),
 * buscar (con el Excel) y ver, que también cambia la fecha y el concepto, anula,
 * reversa y saca el PDF. La lógica está en Modules\Tesoreria\Egreso; aquí solo
 * se lee la petición y se responde. Ver docs/es/tesoreria/egresos.md.
 */
class EgresosController extends Controller
{
    /** La opción de menú de la que toma los permisos. */
    private const string OPTION = 'tesoreria/pagos/egresos/crear';

    /** Su ruta anterior, para las bases que no han sincronizado el menú. */
    private const string LEGACY_OPTION = 'teso-girarcheques-ccpet';

    private const string BASE_URL = '/tesoreria/pagos/egresos/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/pagos/egresos/crear');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * `?orden=N` abre con esa obligación elegida.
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

        $this->render('buscar', 'Buscar', 3, ['cuentas' => $this->repository()->accounts(), 'botones' => [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::BASE_URL.'crear'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ]]);
    }

    /**
     * El egreso: la fecha y el concepto se pueden cambiar, y el egreso anular o
     * reversar, mientras esté activo, su fecha esté abierta y ningún otro
     * documento dependa de él.
     */
    public function ver(string $numero): void
    {
        $this->requirePermission('r');

        $number = (int) $numero;
        $egreso = $this->repository()->find($number);
        $lockReason = $egreso === null ? '' : $this->recorder()->lockReason($egreso, $this->userDocument());
        $canChange = $egreso !== null && $lockReason === '';
        $canSave = $canChange && checkPermiso('u', $this->option());
        $canUndo = $canChange && checkPermiso('d', $this->option());
        $this->render('ver', 'Ver', 2, ['consecutivo' => $number, 'editable' => $canSave, 'reversable' => $canUndo, 'motivo_consulta' => $lockReason, 'botones' => [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::BASE_URL.'crear'],
            'anular' => ['mostrar' => $canUndo, 'funcion' => "abrirDeshacer('anular')"],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$number],
            'pdf' => ['mostrar' => $egreso !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL."buscar?documento={$number}"],
        ]]);
    }

    /**
     * POST: los medios de pago y la cuenta de caja.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'medios' => $this->catalog()->paymentMediums(), 'caja' => $this->catalog()->cashAccount()]);
    }

    /**
     * POST texto: las obligaciones con saldo por pagar.
     */
    public function getOrdenes(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->catalog()->availableOrders($this->text('texto')), 'limite' => EgresoCatalog::SEARCH_LIMIT]);
    }

    /**
     * POST orden: la obligación, lo que ya se le pagó y el saldo de cada rubro.
     */
    public function getOrden(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $settled = $this->recorder()->preview(NuevoEgreso::draft(['orden' => $this->text('orden')]));
        } catch (InvalidEgreso $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'orden' => [
            ...$settled->order->toArray(),
            'balance' => $settled->paid->balance(),
            'payments' => $settled->previous->payments,
            'lines' => array_map(static fn (PagoRubro $line): array => [...$line->line->toArray(), 'paid' => $line->previous, 'balance' => $line->balance()], $settled->paid->lines),
        ]]);
    }

    /**
     * POST tipo_pago (cheque o transferencia), orden: las cuentas de donde se
     * puede pagar; con transferencia, las de las fuentes de la obligación si
     * alguna está amarrada a bancos.
     */
    public function getCuentas(): void
    {
        $this->requirePermission('w', json: true);

        $order = ctype_digit($this->text('orden')) ? $this->catalog()->order($this->text('orden')) : null;
        $this->respond(['status' => true, 'cuentas' => $this->catalog()->bankAccounts($this->text('tipo_pago'), $order?->sources() ?? [])]);
    }

    /**
     * POST cuenta_bancaria: el primer cheque sin usar de la cuenta.
     */
    public function getCheque(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'cheque' => $this->catalog()->nextCheque($this->text('cuenta_bancaria'))]);
    }

    /**
     * POST lo que se lleva escrito (ver NuevoEgreso): lo que quedaría al
     * guardar. No guarda nada.
     */
    public function previsualizar(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        try {
            $egreso = NuevoEgreso::draft($_POST);
            $settled = $this->recorder()->preview($egreso);
        } catch (InvalidEgreso $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $names = new LegacyNames($connection);
        $paid = $settled->paid;

        $this->respond([
            'status' => true,
            'error' => $settled->refusal,
            'letras' => $this->inWords($paid->net()),
            'periodo_abierto' => (new PeriodoCerrado($connection))->isOpenFor($this->userDocument(), $egreso->date),
            'bruto' => $paid->gross(),
            'retenido' => $paid->withheld(),
            'neto' => $paid->net(),
            'queda' => $paid->remaining(),
            'rubros' => array_map(static fn (PagoRubro $line): array => ['id' => $line->line->id, 'withheld' => $line->withheldTotal(), 'net' => $line->net()], $paid->lines),
            'retenciones' => array_map(static fn (RetencionOrden $withholding): array => ['value' => $paid->withheldOf($withholding), 'total' => $withholding->value] + $withholding->toArray(), $settled->order->withholdings),
            'comprobante' => array_map(static fn (ComprobanteLine $line): array => [
                'account' => $line->account,
                'name' => $names->account($line->account),
                'cost_center' => $line->costCenter,
                'detail' => $line->detail,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
            ], $settled->entries),
            'avisos' => $this->notices($egreso, $settled),
        ]);
    }

    /**
     * POST los campos de NuevoEgreso.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(NuevoEgreso::fromInput($_POST), $this->guard(), $this->audit());
        } catch (InvalidEgreso|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se guardó el egreso {$number}.", 'consecutivo' => $number]);
    }

    /**
     * POST egreso, fecha y concepto.
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);

        $number = $this->number();
        try {
            $this->recorder()->update($number, $this->text('fecha'), $this->text('concepto'), $this->guard(), $this->audit());
        } catch (InvalidEgreso|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se actualizó el egreso {$number}."]);
    }

    /**
     * POST egreso y cheque_libre (1 si el cheque se puede volver a usar).
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        $number = $this->number();
        try {
            $this->recorder()->annul($number, $this->guard(), $this->audit(), $this->text('cheque_libre') === '1');
        } catch (InvalidEgreso|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se anuló el egreso {$number}."]);
    }

    /**
     * POST egreso, fecha, descripcion y cheque_libre (1 si el cheque se puede
     * volver a usar).
     */
    public function reversar(): void
    {
        $this->requirePermission('d', json: true);

        $number = $this->number();
        try {
            $this->recorder()->reverse($number, $this->text('fecha'), $this->text('descripcion'), $this->guard(), $this->audit(), $this->text('cheque_libre') === '1');
        } catch (InvalidEgreso|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se reversó el egreso {$number}."]);
    }

    /**
     * POST los filtros (ver EgresoSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = EgresoSearch::fromInput($_POST);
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
     * POST los filtros de la última búsqueda: todos los egresos, en Excel.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = EgresoSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $spreadsheet = (new EgresoSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.EgresoSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST egreso.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $repository = $this->repository();
        $egreso = $repository->find($number);
        if ($egreso === null) {
            $this->respond(['status' => false, 'msg' => "El egreso {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'documento' => $egreso->toArray() + [
                'accounting_entries' => $egreso->entries,
                'debit_total' => round(array_sum(array_column($egreso->entries, 'debit')), 2),
                'credit_total' => round(array_sum(array_column($egreso->entries, 'credit')), 2),
            ],
            'letras' => $this->inWords($egreso->paidValue),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST egreso.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $egreso = $this->repository()->find($this->number());
        if ($egreso === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new EgresoPdf(
            Issuer::current(Database::mysqli()),
            (new EgresoImpreso(Database::connection()))->of($egreso, Branding::signaturePath('firma_alcalde.png')),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'assets/img/reversado.png',
        ))->render()->Output('egreso_'.$egreso->number.'.pdf', 'I');
        die();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = 'Egresos';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['js'] = 'Tesoreria/Pagos/egresos.js';
        $this->view->getView($this, 'Tesoreria/Pagos/Egresos/'.$view, $data, true);
    }

    /**
     * Lo que hay que revisar antes de pagar, que no impide guardar.
     *
     * @return list<string>
     */
    private function notices(NuevoEgreso $egreso, EgresoLiquidado $settled): array
    {
        $order = $settled->order;
        $notices = (new ObligacionRepository(Database::connection(), new LegacyNames(Database::mysqli())))->embargoNotices($order->thirdParty);
        if ((new ComisionesPorLegalizarQuery(Database::connection()))->hasPending($order->thirdParty)) {
            $notices[] = 'El beneficiario tiene comisiones por legalizar.';
        }
        if ($egreso->date > (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d')) {
            $notices[] = 'La fecha del egreso es posterior a hoy.';
        }
        $payment = $settled->payment;
        if ($payment === null) {
            return $notices;
        }
        // Sin saldo en un banco no se puede guardar (SaldoContable); la caja solo se avisa.
        if ($payment->type === FormaPago::CASH) {
            $balance = (new SaldoContable(Database::connection()))->of([$payment->account])[$payment->account] ?? 0.0;
            if ($balance < $settled->paid->net()) {
                $notices[] = "La caja ({$payment->account}) tiene en libros $".AuditDetail::amount($balance).': no alcanza para este pago.';
            }
        }
        $used = array_column($this->catalog()->paymentsWithDocument($payment), 'number');
        if ($used !== []) {
            $notices[] = ($payment->type === FormaPago::CHEQUE ? 'El cheque' : 'La transferencia')." {$payment->document} de esa cuenta ya está en ".(count($used) === 1 ? 'el egreso ' : 'los egresos ').implode(', ', $used).'.';
        }

        return $notices;
    }

    private function number(): int
    {
        return (int) $this->validate($_POST, ['egreso' => 'required|integer|min:1'])['egreso'];
    }

    /**
     * Quién hace el cambio, desde dónde y cuándo, bajo la opción de esta
     * pantalla, para las dos auditorías.
     */
    private function audit(): AuditoriaEgreso
    {
        $option = $_SESSION['opciones_permisos'][$this->option()] ?? [];

        return new AuditoriaEgreso(
            new AuditContext(
                (int) ($option['modulo'] ?? 0),
                (int) ($option['id_opcion'] ?? 0),
                (int) ($_SESSION['id'] ?? 0),
                (string) getRealIP(),
                (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
            ),
            $this->userDocument(),
            (string) ($_SESSION['usuario'] ?? ''),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($option['nombre'] ?? ''),
        );
    }

    private function catalog(): EgresoCatalog
    {
        return new EgresoCatalog(Database::connection());
    }

    private function recorder(): EgresoRecorder
    {
        return new EgresoRecorder(Database::mysqli(), $this->catalog(), new SaldoContable(Database::connection()));
    }

    private function repository(): EgresoDetailRepository
    {
        return new EgresoDetailRepository(Database::connection(), new EgresoRepository(Database::connection()));
    }

    private function inWords(float $amount): string
    {
        return convertir($amount).' PESOS M/CTE';
    }

    private function guard(): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado(Database::mysqli()), $this->userDocument());
    }

    private function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function userDocument(): string
    {
        return (string) ($_SESSION['cedulausu'] ?? '');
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
