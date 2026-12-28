<?php

namespace App\Http\Controllers\Tesoreria\Pagos;

use App\Audit\AuditContext;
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
use Modules\Contabilidad\TerceroSearch;
use Modules\Presupuesto\Rp\ComisionesPorLegalizarQuery;
use Modules\Presupuesto\Rp\LineaRp;
use Modules\Tesoreria\NotificacionEmbargo\NotificacionEmbargoRepository;
use Modules\Tesoreria\Obligacion\InvalidObligacion;
use Modules\Tesoreria\Obligacion\NuevaObligacion;
use Modules\Tesoreria\Obligacion\ObligacionCatalog;
use Modules\Tesoreria\Obligacion\ObligacionRecorder;
use Modules\Tesoreria\Obligacion\ObligacionRepository;
use Modules\Tesoreria\Obligacion\ObligacionSearch;
use Modules\Tesoreria\Obligacion\ObligacionSpreadsheet;
use Modules\Tesoreria\Obligacion\RetencionAplicada;
use Modules\Tesoreria\Obligacion\RpObligable;
use Modules\Tesoreria\Obligacion\RpObligableQuery;
use Modules\Tesoreria\Obligacion\RubroNombres;
use Modules\Tesoreria\Obligacion\RubroRp;
use Modules\Tesoreria\OrdenPago\OrdenPagoGuardada;
use Modules\Tesoreria\OrdenPago\OrdenPagoPdf;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Pago > Obligaciones: crear, buscar (con el Excel) y ver, que
 * también cambia una pendiente de pago, la anula y saca el PDF. La lógica está
 * en Modules\Tesoreria\Obligacion; aquí solo se lee la petición y se responde.
 * Ver docs/es/tesoreria/obligaciones.md.
 */
class ObligacionesController extends Controller
{
    /** La opción de menú de la que toma los permisos. */
    private const string OPTION = 'tesoreria/pagos/obligaciones/crear';

    /** Su ruta anterior, para las bases que no han sincronizado el menú. */
    private const string LEGACY_OPTION = 'tesoreria/pagos/obligaciones/buscar';

    private const string BASE_URL = '/tesoreria/pagos/obligaciones/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/pagos/obligaciones/crear');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * `?rp=N` abre con ese RP elegido.
     */
    public function crear(): void
    {
        if (! checkPermiso('w', $this->option()) && checkPermiso('r', $this->option())) {
            header('location: '.URL.self::BASE_URL.'buscar');
            die();
        }
        $this->requirePermission('w');

        $this->render('crear', 'Crear', 1, ['retenciones' => $this->catalog()->withholdings(), 'botones' => [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => checkPermiso('r', $this->option()), 'url' => URL.self::BASE_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
        ]]);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $this->render('buscar', 'Buscar', 3, ['botones' => [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::BASE_URL.'crear'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ]]);
    }

    /**
     * La obligación: se puede cambiar o anular mientras esté pendiente de pago,
     * su fecha esté abierta y ningún otro documento dependa de ella.
     */
    public function ver(string $numero): void
    {
        $this->requirePermission('r');

        $number = (int) $numero;
        $order = $this->repository()->find($number);
        $lockReason = $order === null ? '' : $this->recorder()->lockReason($order, $this->guard());
        $canChange = $order !== null && $lockReason === '';
        $canSave = $canChange && checkPermiso('u', $this->option());
        $this->render('ver', 'Ver', 2, ['consecutivo' => $number, 'editable' => $canSave, 'motivo_consulta' => $lockReason, 'retenciones' => $canSave ? $this->catalog()->withholdings() : [], 'botones' => [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::BASE_URL.'crear'],
            'anular' => ['mostrar' => $canChange && checkPermiso('d', $this->option()), 'funcion' => 'anularObligacion()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$number],
            'pdf' => ['mostrar' => $order !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL."buscar?documento={$number}"],
        ]]);
    }

    /**
     * POST fecha, texto: los RP con saldo de la vigencia de la fecha.
     */
    public function getRps(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['fecha' => 'required|date_format:Y-m-d']);

        $this->respond(['status' => true, ...$this->catalog()->rps(substr((string) $input['fecha'], 0, 4), $this->text('texto'))]);
    }

    /**
     * POST fecha, rp: el RP con sus rubros, las retenciones de su destino de
     * compra y sus obligaciones anteriores.
     */
    public function getRp(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['fecha' => 'required|date_format:Y-m-d', 'rp' => 'required|integer|min:1']);

        $year = substr((string) $input['fecha'], 0, 4);
        $rp = (new RpObligableQuery(Database::mysqli()))->find((int) $input['rp'], $year);
        if ($rp === null) {
            $this->respond(['status' => false, 'msg' => "El RP {$input['rp']} no existe en la vigencia {$year}."]);
        }
        if ($rp->refusal() !== '') {
            $this->respond(['status' => false, 'msg' => $rp->refusal()]);
        }

        $this->respond(['status' => true, 'rp' => $this->rpToArray($rp)]);
    }

    /**
     * POST keyword, person (ver TerceroSearch::find()).
     */
    public function getTerceros(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, ...(new TerceroSearch(Database::connection()))->find($this->text('keyword'), $this->text('person'))]);
    }

    /**
     * POST texto: las cuentas para el IVA descontable.
     */
    public function getCuentas(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, ...$this->catalog()->accounts($this->text('texto'))]);
    }

    /**
     * POST lo que se lleva escrito (ver NuevaObligacion) y, al editar,
     * obligacion: lo que quedaría al guardar. No guarda nada.
     */
    public function previsualizar(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        try {
            $order = NuevaObligacion::draft($_POST);
            $settled = $order->rp > 0 ? $this->recorder()->settle($order, (int) $this->text('obligacion')) : null;
        } catch (InvalidObligacion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $names = new LegacyNames($connection);

        $this->respond([
            'status' => true,
            'error' => $settled->refusal ?? '',
            'letras' => $this->inWords($settled?->net() ?? 0.0),
            'periodo_abierto' => (new PeriodoCerrado($connection))->isOpenFor($this->userDocument(), $order->date),
            'total' => $settled->total ?? 0.0,
            'base' => $settled->base ?? 0.0,
            'retenido' => $settled?->withheld() ?? 0.0,
            'neto' => $settled?->net() ?? 0.0,
            'retenciones' => array_map(static fn (RetencionAplicada $withholding): array => $withholding->toArray(), $settled->withholdings ?? []),
            'comprobante' => array_map(static fn (ComprobanteLine $line): array => [
                'account' => $line->account,
                'name' => $names->account($line->account),
                'cost_center' => $line->costCenter,
                'detail' => $line->detail,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
            ], $settled->entries ?? []),
            'avisos' => $this->notices($order),
        ]);
    }

    /**
     * POST los campos de NuevaObligacion.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(NuevaObligacion::fromInput($_POST), $this->guard(), $this->audit(), $this->login());
        } catch (InvalidObligacion|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se guardó la obligación {$number}.", 'consecutivo' => $number]);
    }

    /**
     * POST obligacion y los campos de NuevaObligacion.
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);

        $number = $this->number();
        try {
            $this->recorder()->update($number, NuevaObligacion::fromInput($_POST), $this->guard(), $this->audit(), $this->login());
        } catch (InvalidObligacion|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se actualizó la obligación {$number}."]);
    }

    /**
     * POST obligacion.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        $number = $this->number();
        try {
            $this->recorder()->annul($number, $this->guard(), $this->audit());
        } catch (InvalidObligacion|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se anuló la obligación {$number}."]);
    }

    /**
     * POST los filtros (ver ObligacionSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = ObligacionSearch::fromInput($_POST);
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
     * POST los filtros de la última búsqueda: todas las obligaciones, en Excel.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = ObligacionSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $spreadsheet = (new ObligacionSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.ObligacionSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST obligacion: el documento y, mientras se pueda cambiar, su RP con el
     * saldo que tendría sin ella.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $repository = $this->repository();
        $order = $repository->find($number);
        if ($order === null) {
            $this->respond(['status' => false, 'msg' => "La obligación {$number} no existe."]);
        }
        $names = new RubroNombres(Database::connection());
        $rp = (new RpObligableQuery(Database::mysqli()))->find($order->rp, $order->fiscalYear, $number);

        $this->respond([
            'status' => true,
            'documento' => [...$order->toArray(), 'lines' => array_map(static fn (array $line): array => [
                ...$names->of($line['line']),
                'section' => $line['line']->budgetSection,
                'expense_validity' => $line['line']->expenseValidity,
                'account' => $line['line']->account,
                'account_name' => $line['account_name'],
                'debit' => $line['debit'],
                'credit' => $line['credit'],
                'value' => $line['line']->value,
                'key' => self::lineKey($line['line']),
            ], $order->lines)],
            'rp' => $rp === null ? null : $this->rpToArray($rp),
            'letras' => $this->inWords($order->net()),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST obligacion.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $order = (new OrdenPagoGuardada(Database::connection()))->find($this->number(), Branding::signaturePath('firma_alcalde.png'));
        if ($order === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new OrdenPagoPdf(
            Issuer::current(Database::mysqli()),
            $order,
            Branding::logoPath(),
            $this->login(),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ['N' => 'assets/img/anulado.png', 'R' => 'assets/img/reversado.png'],
        ))->render()->Output('obligacion_'.$order->number.'.pdf', 'I');
        die();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = 'Obligaciones';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['js'] = 'Tesoreria/Pagos/obligaciones.js';
        $this->view->getView($this, 'Tesoreria/Pagos/Obligaciones/'.$view, $data, true);
    }

    /**
     * El RP con el rubro completo de cada línea.
     *
     * @return array<string, mixed>
     */
    private function rpToArray(RpObligable $rp): array
    {
        $names = new RubroNombres(Database::connection());

        return ['lines' => array_map(static fn (RubroRp $line): array => [...$line->toArray(), ...$names->of($line->line), 'key' => self::lineKey($line->line)], $rp->lines)] + $rp->toArray();
    }

    /**
     * Une un rubro guardado con el suyo del RP.
     */
    private static function lineKey(LineaRp $line): string
    {
        return RubroRp::key([
            'cuenta' => $line->account, 'fuente' => $line->source, 'productoservicio' => $line->productOrService, 'indicador_producto' => $line->program, 'codigo_vigenciag' => $line->expenseValidity,
            'medio_pago' => $line->paymentMethod, 'seccion_presupuestal' => $line->budgetSection, 'bpim' => $line->project, 'detalle_sectorial' => $line->sectoralDetail,
        ]);
    }

    /**
     * Lo que hay que saber del tercero, que no impide guardar.
     *
     * @return list<string>
     */
    private function notices(NuevaObligacion $order): array
    {
        if ($order->thirdParty === '') {
            return [];
        }
        $notices = (new NotificacionEmbargoRepository(Database::connection()))->notices($order->thirdParty);
        if ((new ComisionesPorLegalizarQuery(Database::connection()))->hasPending($order->thirdParty)) {
            $notices[] = 'El tercero tiene comisiones por legalizar.';
        }

        return $notices;
    }

    private function number(): int
    {
        return (int) $this->validate($_POST, ['obligacion' => 'required|integer|min:1'])['obligacion'];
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

    private function catalog(): ObligacionCatalog
    {
        return new ObligacionCatalog(Database::connection());
    }

    private function recorder(): ObligacionRecorder
    {
        return new ObligacionRecorder(Database::mysqli());
    }

    private function repository(): ObligacionRepository
    {
        return new ObligacionRepository(Database::connection(), new LegacyNames(Database::mysqli()));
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
