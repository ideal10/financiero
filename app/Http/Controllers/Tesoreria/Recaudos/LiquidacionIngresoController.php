<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\DocumentSigners;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\ComprobanteChangeRules;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\TerceroSearch;
use Modules\Tesoreria\IngresosInternos\IngresoFingerprint;
use Modules\Tesoreria\IngresosInternos\InvalidLiquidacion;
use Modules\Tesoreria\IngresosInternos\LiquidacionDetail;
use Modules\Tesoreria\IngresosInternos\LiquidacionForm;
use Modules\Tesoreria\IngresosInternos\LiquidacionPdf;
use Modules\Tesoreria\IngresosInternos\LiquidacionRecorder;
use Modules\Tesoreria\IngresosInternos\LiquidacionRepository;
use Modules\Tesoreria\IngresosInternos\LiquidacionSearch;
use Modules\Tesoreria\IngresosInternos\LiquidacionSpreadsheet;
use Modules\Tesoreria\IngresosInternos\OrigenIngreso;
use Modules\Tesoreria\IngresosInternos\RecaudoRepository;
use Modules\Tesoreria\IngresosInternos\RubroLiquidacion;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaCatalog;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Las liquidaciones de un ingreso que después se recauda, de ingresos internos
 * o de transferencias: crear, buscar y ver (con Guardar, Anular, el PDF y el
 * Excel). Cada pantalla la extiende con su origen, su opción y sus rutas. La
 * lógica está en Modules\Tesoreria\IngresosInternos; aquí solo se lee la
 * petición y se responde.
 */
abstract class LiquidacionIngresoController extends Controller
{
    /** De dónde viene el ingreso: da las tablas, el comprobante y los nombres. */
    protected const OrigenIngreso ORIGIN = OrigenIngreso::Internos;

    /** La opción del menú, que da los permisos. */
    protected const string OPTION = '';

    /** Donde empiezan sus rutas. */
    protected const string BASE_URL = '';

    protected const string TITLE = '';

    /** La opción de los códigos de ingreso, para el enlace que los modifica. */
    private const string INCOMES_OPTION = 'tesoreria/ingresos/menu';

    private const string SCRIPT = 'Tesoreria/Recaudos/liquidacion_ingresos_internos.js';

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
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * Guardar y Anular salen solo si está activa, sin recaudo y con su fecha
     * en un periodo que el usuario tenga abierto.
     *
     * @param  string  $id  el número de la liquidación; vacío abre la última
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $repository = $this->repository();
        $number = $id !== '' ? (int) $id : $repository->latest();
        $settlement = $repository->find($number);
        $isOpen = $settlement !== null && (new PeriodoCerrado(Database::mysqli()))->isOpenFor($this->userDocument(), $settlement->date);
        $canChange = $isOpen && $settlement->canChange();
        $canSave = $canChange && checkPermiso('u', static::OPTION);
        $data['botones'] = [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'nuevo' => ['mostrar' => checkPermiso('w', static::OPTION), 'url' => URL.static::BASE_URL.'crear'],
            'anular' => ['mostrar' => $canChange && checkPermiso('d', static::OPTION), 'funcion' => 'anular(objDocumento)'],
            'buscar' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'ver/'.$number],
            'pdf' => ['mostrar' => $settlement !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'buscar?documento='.$number],
        ];
        $data['consecutivo'] = $number;
        $data['editable'] = $canSave;
        $data['periodo_abierto'] = $isOpen;
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * POST: los ingresos y las secciones presupuestales del formulario. Se
     * pide otra vez al volver a la pestaña, para saber si cambió la
     * parametrización de un ingreso (`fingerprint`).
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $catalog = $this->catalog();
        $incomes = (new RubroLiquidacion(Database::connection(), static::ORIGIN))->incomes($catalog->incomes());
        $this->respond(['status' => true, 'ingresos' => (new IngresoFingerprint(Database::connection()))->incomes($incomes), 'secciones' => $catalog->sections()]);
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
     * POST lo que se lleva escrito (ver LiquidacionForm::draft()): el
     * comprobante que quedaría, o por qué no se puede hacer. No guarda nada.
     */
    public function previsualizar(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        try {
            $settlement = (new LiquidacionForm($this->catalog(), static::ORIGIN))->draft($_POST);
        } catch (InvalidLiquidacion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $voucher = [];
        $voucherError = '';
        try {
            $voucher = $settlement->lines === [] ? [] : $this->recorder()->voucherLines($settlement);
            if ($voucher !== [] && ! ComprobanteChangeRules::isBalanced($voucher)) {
                $voucherError = 'Los débitos no son iguales a los créditos: revise las cuentas del concepto contable en la programación contable.';
            }
        } catch (InvalidLiquidacion $e) {
            $voucherError = $e->getMessage();
        }
        $stored = $this->input('liquidacion') === '' ? null : $this->repository()->find((int) $this->input('liquidacion'));
        $names = new LegacyNames($connection);

        $this->respond([
            'status' => true,
            'letras' => $this->inWords($settlement->total()),
            'periodo_abierto' => (new PeriodoCerrado($connection))->isOpenFor($this->userDocument(), $settlement->date),
            'fecha_error' => static::ORIGIN->settlementOrder($connection)->refusal($settlement->date, $stored->number ?? 0, $stored->date ?? ''),
            'comprobante' => array_map(static fn (ComprobanteLine $line): array => [
                'account' => $line->account,
                'name' => $names->account($line->account),
                'cost_center' => $line->costCenter,
                'detail' => $line->detail,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
            ], $voucher),
            'comprobante_error' => $voucherError,
        ]);
    }

    /**
     * POST la liquidación (ver LiquidacionForm).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create((new LiquidacionForm($this->catalog(), static::ORIGIN))->settlement($_POST), $this->guard(), $this->audit());
        } catch (InvalidLiquidacion|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "La liquidación {$number} se guardó con éxito.", 'consecutivo' => $number]);
    }

    /**
     * POST liquidacion y lo mismo que guardar().
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);
        $number = $this->number();

        try {
            $this->recorder()->update($number, (new LiquidacionForm($this->catalog(), static::ORIGIN))->settlement($_POST), $this->guard(), $this->audit());
        } catch (InvalidLiquidacion|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "La liquidación {$number} se actualizó con éxito."]);
    }

    /**
     * POST liquidacion: la anula junto con su comprobante contable.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        try {
            $this->recorder()->annul($this->number(), $this->guard(), $this->audit());
        } catch (InvalidLiquidacion|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'La liquidación se anuló con éxito.']);
    }

    /**
     * POST los filtros (ver LiquidacionSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = LiquidacionSearch::fromInput($_POST);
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
     * POST los filtros de la última búsqueda: todas las encontradas, en Excel.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = LiquidacionSearch::fromInput($_POST)->allPages();
        date_default_timezone_set('America/Bogota');
        $spreadsheet = (new LiquidacionSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search),
            date('d/m/Y H:i'),
            Branding::logoPath(),
            static::ORIGIN,
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="liquidaciones_'.static::ORIGIN->fileSuffix().'.xlsx"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST liquidacion: la liquidación y sus vecinas, para Ver.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $repository = $this->repository();
        $settlement = $repository->find($number);
        if ($settlement === null) {
            $this->respond(['status' => false, 'msg' => "La liquidación {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'documento' => (new RubroLiquidacion(Database::connection(), static::ORIGIN))->document($settlement),
            'recaudo' => (new RecaudoRepository(Database::connection(), static::ORIGIN))->summary($settlement->collection),
            'vecinos' => $repository->neighbors($number),
            'letras' => $this->inWords((float) $settlement->total),
        ]);
    }

    /**
     * @param  string  $id  el número de la liquidación
     * @param  string  $tipo  no se usa: lo traen los enlaces de la ruta vieja
     */
    public function pdf(string $id = '', string $tipo = ''): void
    {
        $this->requirePermission('r');

        $settlement = $this->repository()->find((int) $id);
        if ($settlement === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new LiquidacionPdf(
            Issuer::current(Database::mysqli()),
            $settlement->toPdfDetail(),
            static::ORIGIN->settlementTitle(),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            [LiquidacionDetail::ANNULLED => 'assets/img/anulado.png', LiquidacionDetail::REVERSED => 'assets/img/reversado.png'],
            signatories: (new DocumentSigners(Database::connection()))->of(static::ORIGIN->settlementSigners(), $settlement->number, $settlement->date),
        ))->render()->Output('liquidacion_'.static::ORIGIN->fileSuffix().'_'.$settlement->number.'.pdf', 'I');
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
        // checkPermiso() cambiaría los permisos de la sesión a los de la otra opción.
        $data['parametriza'] = (bool) ($_SESSION['opciones_permisos'][self::INCOMES_OPTION]['w'] ?? false);
        $data['concepto_maximo'] = ['con' => static::ORIGIN->settlementConceptLength(true), 'sin' => static::ORIGIN->settlementConceptLength(false)];
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $data['cargando'] = true;
        $this->view->getView($this, 'Tesoreria/Recaudos/LiquidacionIngresosInternos/'.$view, $data, true);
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
        return (int) $this->validate($_POST, ['liquidacion' => 'required|integer|min:0'])['liquidacion'];
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function catalog(): LiquidacionTransferenciaCatalog
    {
        return new LiquidacionTransferenciaCatalog(Database::connection());
    }

    private function repository(): LiquidacionRepository
    {
        return new LiquidacionRepository(Database::connection(), static::ORIGIN);
    }

    private function recorder(): LiquidacionRecorder
    {
        return new LiquidacionRecorder(Database::mysqli(), $this->catalog(), $this->repository(), static::ORIGIN);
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
