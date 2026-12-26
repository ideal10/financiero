<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\DocumentSigners;
use App\Pdf\Issuer;
use App\Search\SearchInput;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\ComprobanteChangeRules;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\IngresosInternos\CuentaRecaudoCatalog;
use Modules\Tesoreria\IngresosInternos\InvalidRecaudo;
use Modules\Tesoreria\IngresosInternos\Liquidacion;
use Modules\Tesoreria\IngresosInternos\LiquidacionRepository;
use Modules\Tesoreria\IngresosInternos\LiquidacionSearch;
use Modules\Tesoreria\IngresosInternos\NuevoRecaudo;
use Modules\Tesoreria\IngresosInternos\OrigenIngreso;
use Modules\Tesoreria\IngresosInternos\Recaudo;
use Modules\Tesoreria\IngresosInternos\RecaudoRecorder;
use Modules\Tesoreria\IngresosInternos\RecaudoRepository;
use Modules\Tesoreria\IngresosInternos\RecaudoSearch;
use Modules\Tesoreria\IngresosInternos\RecaudoSpreadsheet;
use Modules\Tesoreria\IngresosInternos\RubroLiquidacion;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaCatalog;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaPdf;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Los recaudos de lo liquidado en LiquidacionIngresoController, de ingresos
 * internos o de transferencias: crear, buscar y ver (con Guardar, Anular, el
 * PDF y el Excel). Cada pantalla la extiende con su origen, su opción y sus
 * rutas. La lógica está en Modules\Tesoreria\IngresosInternos; aquí solo se
 * lee la petición y se responde.
 */
abstract class RecaudoIngresoController extends Controller
{
    /** De dónde viene el ingreso: da las tablas, el comprobante y los nombres. */
    protected const OrigenIngreso ORIGIN = OrigenIngreso::Internos;

    /** La opción del menú, que da los permisos. */
    protected const string OPTION = '';

    /** Donde empiezan sus rutas. */
    protected const string BASE_URL = '';

    protected const string TITLE = '';

    private const string SCRIPT = 'Tesoreria/Recaudos/recaudo_ingresos_internos.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'crear'],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => checkPermiso('r', static::OPTION), 'url' => URL.static::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'crear'],
        ];
        $this->render('crear', 'Crear', 1, $data);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', static::OPTION), 'url' => URL.static::BASE_URL.'crear'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $data['cuentas'] = $this->repository()->accounts();
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * Guardar y Anular salen solo si está activo y con su fecha en un periodo
     * que el usuario tenga abierto.
     *
     * @param  string  $id  el número del recaudo; vacío abre el último
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $repository = $this->repository();
        $number = $id !== '' ? (int) $id : $repository->latest();
        $collection = $repository->find($number);
        $isOpen = $collection !== null && (new PeriodoCerrado(Database::mysqli()))->isOpenFor($this->userDocument(), $collection->date);
        $canChange = $isOpen && $collection->isActive();
        $canSave = $canChange && checkPermiso('u', static::OPTION);
        $data['botones'] = [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'nuevo' => ['mostrar' => checkPermiso('w', static::OPTION), 'url' => URL.static::BASE_URL.'crear'],
            'anular' => ['mostrar' => $canChange && checkPermiso('d', static::OPTION), 'funcion' => 'anular(objDocumento)'],
            'buscar' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'ver/'.$number],
            'pdf' => ['mostrar' => $collection !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'buscar?documento='.$number],
        ];
        $data['consecutivo'] = $number;
        $data['editable'] = $canSave;
        $data['periodo_abierto'] = $isOpen;
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * POST: las cuentas bancarias, los medios de pago y la caja.
     */
    public function getCuentas(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'cuentas' => $this->accounts()->options()]);
    }

    /**
     * POST texto y pagina: las liquidaciones activas sin recaudo.
     */
    public function getLiquidaciones(): void
    {
        $this->requirePermission('r', json: true);

        $search = new LiquidacionSearch(text: $this->input('texto'), status: Liquidacion::ACTIVE, page: max(1, (int) $this->input('pagina')));
        $found = $this->settlements()->search($search);
        $this->respond([
            'status' => true,
            'data' => array_map(static fn (array $row): array => ['concept' => Liquidacion::withoutPrefix($row['concept'])] + $row, $found['rows']),
            'total' => $found['total'],
            'paginas' => max(1, (int) ceil($found['total'] / SearchInput::PER_PAGE)),
        ]);
    }

    /**
     * POST lo que se lleva escrito (ver NuevoRecaudo::draft()) y, al editar,
     * recaudo: la liquidación, el presupuesto y el comprobante que quedarían,
     * o por qué no se puede. No guarda nada.
     */
    public function previsualizar(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        $recorder = $this->recorder();
        $stored = $this->input('recaudo') === '' ? null : $this->repository()->find((int) $this->input('recaudo'));
        try {
            $draft = NuevoRecaudo::draft($_POST);
            $settlement = $stored->settlement ?? $recorder->pending($draft->settlement);
        } catch (InvalidRecaudo $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $booking = ['budget' => [], 'voucher' => []];
        $error = '';
        $hasAccount = $draft->form === CuentaRecaudoCatalog::CASH || $draft->account !== '';
        try {
            $account = $hasAccount ? $this->accounts()->choose($draft, $settlement->isCollectedInMedium())->account : '';
            $booking = $recorder->booking($settlement, $draft->date, $account, $stored->budget ?? []);
            if (! ComprobanteChangeRules::isBalanced($booking['voucher'])) {
                $error = 'Los débitos no son iguales a los créditos: revise las cuentas del concepto contable en la programación contable.';
            }
        } catch (InvalidRecaudo $e) {
            $error = $e->getMessage();
        }
        $names = new LegacyNames($connection);

        $this->respond([
            'status' => true,
            'liquidacion' => $settlement->toCollect(),
            'letras' => $this->inWords((float) $settlement->total),
            'periodo_abierto' => (new PeriodoCerrado($connection))->isOpenFor($this->userDocument(), $draft->date),
            'fecha_error' => static::ORIGIN->collectionOrder($connection)->refusal($draft->date, $stored->number ?? 0, $stored->date ?? ''),
            'presupuesto' => (new RubroLiquidacion(Database::connection(), static::ORIGIN))->budget($booking['budget']),
            // Sin la cuenta de recaudo solo se sabría la mitad del comprobante.
            'comprobante' => ! $hasAccount ? [] : array_map(static fn (ComprobanteLine $line): array => [
                'account' => $line->account,
                'name' => $names->account($line->account),
                'cost_center' => $line->costCenter,
                'detail' => $line->detail,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
            ], $booking['voucher']),
            'error' => $error,
        ]);
    }

    /**
     * POST fecha, liquidacion, forma, cuenta y concepto (ver NuevoRecaudo).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(NuevoRecaudo::fromInput($_POST, static::ORIGIN), $this->guard(), $this->audit());
        } catch (InvalidRecaudo|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El recaudo {$number} se guardó con éxito.", 'consecutivo' => $number]);
    }

    /**
     * POST recaudo y lo mismo que guardar(); la liquidación no cambia.
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);
        $number = $this->number();

        try {
            $this->recorder()->update($number, NuevoRecaudo::fromInput($_POST, static::ORIGIN), $this->guard(), $this->audit());
        } catch (InvalidRecaudo|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El recaudo {$number} se actualizó con éxito."]);
    }

    /**
     * POST recaudo: lo anula con su comprobante y deja la liquidación activa.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        try {
            $this->recorder()->annul($this->number(), $this->guard(), $this->audit());
        } catch (InvalidRecaudo|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El recaudo se anuló con éxito.']);
    }

    /**
     * POST los filtros (ver RecaudoSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = RecaudoSearch::fromInput($_POST);
        $found = $this->repository()->search($search);
        $this->respond([
            'status' => true,
            'data' => $found['rows'],
            'total' => $found['total'],
            'valor' => $found['amount'],
            'estados' => $this->repository()->statusTotals($search),
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($found['total'] / $search->perPage)),
        ]);
    }

    /**
     * POST los filtros de la última búsqueda: todos los encontrados, en Excel.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = RecaudoSearch::fromInput($_POST)->allPages();
        date_default_timezone_set('America/Bogota');
        $spreadsheet = (new RecaudoSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search),
            date('d/m/Y H:i'),
            Branding::logoPath(),
            static::ORIGIN,
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="recaudos_'.static::ORIGIN->fileSuffix().'.xlsx"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST recaudo: el recaudo y sus vecinos, para Ver.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $repository = $this->repository();
        $collection = $repository->find($number);
        if ($collection === null) {
            $this->respond(['status' => false, 'msg' => "El recaudo {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'documento' => $collection->toArray() + ['budget' => (new RubroLiquidacion(Database::connection(), static::ORIGIN))->budget($collection->budget)],
            'vecinos' => $repository->neighbors($number),
            'letras' => $this->inWords((float) $collection->total),
        ]);
    }

    /**
     * @param  string  $id  el número del recaudo
     * @param  string  $tipo  no se usa: lo traen los enlaces de la ruta vieja
     */
    public function pdf(string $id = '', string $tipo = ''): void
    {
        $this->requirePermission('r');

        $collection = $this->repository()->find((int) $id);
        if ($collection === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new RecaudoTransferenciaPdf(
            Issuer::current(Database::mysqli()),
            $collection->toPdf(),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            [$collection->status === Recaudo::REVERSED ? 'assets/img/reversado.png' : 'assets/img/anulado.png'],
            static::ORIGIN->collectionPdfTitle(),
            signatories: (new DocumentSigners(Database::connection()))->of(static::ORIGIN->collectionSigners(), $collection->number, $collection->date),
        ))->render()->Output('recaudo_'.static::ORIGIN->fileSuffix().'_'.$collection->number.'.pdf', 'I');
        die();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = static::TITLE;
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['reflejar'] = false;
        $data['concepto_maximo'] = static::ORIGIN->collectionConceptLength();
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $data['cargando'] = true;
        $this->view->getView($this, 'Tesoreria/Recaudos/RecaudoIngresosInternos/'.$view, $data, true);
    }

    /**
     * convertir() (conversor.php) seguido de "Pesos".
     */
    private function inWords(float $amount): string
    {
        return convertir($amount).' Pesos';
    }

    /**
     * Quién actúa, desde dónde y cuándo, para la auditoría.
     */
    private function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][static::OPTION] ?? [];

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
        return (int) $this->validate($_POST, ['recaudo' => 'required|integer|min:0'])['recaudo'];
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function accounts(): CuentaRecaudoCatalog
    {
        return new CuentaRecaudoCatalog(Database::connection(), static::ORIGIN);
    }

    private function settlements(): LiquidacionRepository
    {
        return new LiquidacionRepository(Database::connection(), static::ORIGIN);
    }

    private function repository(): RecaudoRepository
    {
        return new RecaudoRepository(Database::connection(), static::ORIGIN);
    }

    private function recorder(): RecaudoRecorder
    {
        return new RecaudoRecorder(Database::mysqli(), new LiquidacionTransferenciaCatalog(Database::connection()), $this->accounts(), $this->settlements(), $this->repository(), static::ORIGIN);
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, static::OPTION)) {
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
