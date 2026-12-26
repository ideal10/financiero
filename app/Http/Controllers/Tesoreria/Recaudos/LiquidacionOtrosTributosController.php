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
use Modules\Tesoreria\DocumentoFirmado;
use Modules\Tesoreria\OrdenCronologico;
use Modules\Tesoreria\OtrosTributos\Liquidacion\CodigoBarras;
use Modules\Tesoreria\OtrosTributos\Liquidacion\FacturaPdf;
use Modules\Tesoreria\OtrosTributos\Liquidacion\InvalidLiquidacion;
use Modules\Tesoreria\OtrosTributos\Liquidacion\Liquidacion;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionCatalog;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionForm;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionPdf;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionRecorder;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionRepository;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionSearch;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Recaudo > Liquidación de otros tributos: crear, buscar y ver
 * (con Guardar, Anular, el PDF, la factura y el Excel). Reemplaza
 * OtrosRecaudosController y conserva sus direcciones. La lógica está en
 * Modules\Tesoreria\OtrosTributos\Liquidacion; aquí solo se lee la petición y
 * se responde.
 */
class LiquidacionOtrosTributosController extends Controller
{
    /** La opción del menú, que da los permisos. */
    private const string OPTION = 'tesoreria/ingresos/otros-recaudos/crear';

    /** Donde empiezan sus rutas. */
    private const string BASE_URL = '/tesoreria/ingresos/otros-recaudos/';

    private const string TITLE = 'Liquidación de otros tributos';

    /** La opción de los códigos de ingreso, para el enlace que los modifica. */
    private const string INCOMES_OPTION = 'tesoreria/ingresos/menu';

    private const string SCRIPT = 'Tesoreria/Recaudos/liquidacion_otros_tributos.js';

    private const string INVOICE_ICON = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!-- !Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. --><path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path></svg>';

    private const string REGISTER_ICON = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M240-80q-50 0-85-35t-35-85v-120h120v-560l60 60 60-60 60 60 60-60 60 60 60-60 60 60 60-60 60 60 60-60v680q0 50-35 85t-85 35H240Zm480-80q17 0 28.5-11.5T760-200v-560H320v440h360v120q0 17 11.5 28.5T720-160ZM360-600v-80h240v80H360Zm0 120v-80h240v80H360Z"></path></svg>';

    /** El módulo cuyo correo (`configbasica_modulos`) sale en los PDF. */
    private const int TREASURY_MODULE = 9;

    /** estado => imagen que cruza los PDF. */
    private const array WATERMARKS = [Liquidacion::ANNULLED => 'assets/img/anulado.png', Liquidacion::REVERSED => 'assets/img/reversado.png'];

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/ingresos/otros-recaudos/crear');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => checkPermiso('r', self::OPTION), 'url' => URL.self::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
        ];
        $this->render('crear', 'Crear', 1, $data);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * Guardar y Anular salen solo si está activa, sin recibo de caja y con
     * su fecha en un periodo que el usuario tenga abierto.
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
        $canSave = $canChange && checkPermiso('u', self::OPTION);
        $canRegisterInvoice = $settlement !== null && ! in_array($settlement->status, [Liquidacion::ANNULLED, Liquidacion::REVERSED], true) && checkPermiso('u', self::OPTION);
        $data['botones'] = [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'anular' => ['mostrar' => $canChange && checkPermiso('d', self::OPTION), 'funcion' => 'anular(objDocumento)'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$number],
            'pdf' => ['mostrar' => $settlement !== null, 'funcion' => 'pdf()'],
            'otros_botones' => $settlement === null ? [] : [
                ['titulo' => 'Exportar factura', 'evento' => '@click', 'funcion' => 'factura()', 'icono' => self::INVOICE_ICON],
                ...($canRegisterInvoice ? [['titulo' => 'Registrar factura electrónica', 'evento' => '@click', 'funcion' => 'registrarFactura()', 'icono' => self::REGISTER_ICON]] : []),
            ],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar?documento='.$number],
        ];
        $data['consecutivo'] = $number;
        $data['editable'] = $canSave;
        $data['periodo_abierto'] = $isOpen;
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * POST: los ingresos del formulario. Se pide otra vez al volver a la
     * pestaña, para saber si cambió la parametrización de uno (`fingerprint`).
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'ingresos' => $this->catalog()->incomes()]);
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
     * comprobante que quedaría, o por qué no se puede hacer, y los rubros que
     * afectará su recibo de caja. No guarda nada.
     */
    public function previsualizar(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        $stored = $this->input('liquidacion') === '' ? null : $this->repository()->find((int) $this->input('liquidacion'));
        try {
            $settlement = (new LiquidacionForm($this->catalog()))->draft($_POST, $stored->lines ?? []);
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
        $names = new LegacyNames($connection);

        $this->respond([
            'status' => true,
            'letras' => $this->inWords($settlement->total()),
            'periodo_abierto' => (new PeriodoCerrado($connection))->isOpenFor($this->userDocument(), $settlement->date),
            'fecha_error' => OrdenCronologico::liquidacionesOtrosTributos($connection)->refusal($settlement->date, $stored->number ?? 0, $stored->date ?? ''),
            'comprobante' => array_map(static fn (ComprobanteLine $line): array => [
                'account' => $line->account,
                'name' => $names->account($line->account),
                'cost_center' => $line->costCenter,
                'detail' => $line->detail,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
            ], $voucher),
            'comprobante_error' => $voucherError,
            'presupuesto' => $this->catalog()->budget($settlement->lines),
        ]);
    }

    /**
     * POST la liquidación (ver LiquidacionForm).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create((new LiquidacionForm($this->catalog()))->settlement($_POST), $this->guard(), $this->audit());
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
            $stored = $this->repository()->find($number)->lines ?? [];
            $this->recorder()->update($number, (new LiquidacionForm($this->catalog()))->settlement($_POST, $stored), $this->guard(), $this->audit());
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
     * POST liquidacion y factura: registra el número de su factura
     * electrónica; vacío lo quita.
     */
    public function registrarFactura(): void
    {
        $this->requirePermission('u', json: true);

        try {
            $this->recorder()->registerInvoice($this->number(), $this->input('factura'), $this->audit());
        } catch (InvalidLiquidacion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => $this->input('factura') === '' ? 'Se quitó la factura electrónica.' : 'La factura electrónica se registró con éxito.']);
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
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.LiquidacionSpreadsheet::FILE_NAME.'"');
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
            'documento' => [...$settlement->toArray(), 'budget' => $this->catalog()->budget($settlement->lines)],
            'recaudo' => $repository->receipt($settlement->collection),
            'vecinos' => $repository->neighbors($number),
            'letras' => $this->inWords((float) $settlement->total),
        ]);
    }

    /**
     * La liquidación con sus desprendibles y su código de barras.
     *
     * @param  string  $id  el número de la liquidación
     */
    public function pdf(string $id = ''): void
    {
        $settlement = $this->printable($id);
        $repository = $this->repository();

        (new LiquidacionPdf(
            $this->issuer(),
            $settlement,
            CodigoBarras::of($settlement, $repository->barcodePrefix()),
            Branding::logoPath(),
            $repository->createdBy($settlement->number),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            self::WATERMARKS,
            signatories: (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::LiquidacionOtrosTributos, $settlement->number, $settlement->date),
        ))->render()->Output('liquidacion_otros_tributos_'.$settlement->number.'.pdf', 'I');
        die();
    }

    /**
     * La factura de venta de la liquidación.
     *
     * @param  string  $identificador  el número de la liquidación
     */
    public function facturaPdf(string $identificador = ''): void
    {
        $settlement = $this->printable($identificador);
        $repository = $this->repository();

        (new FacturaPdf(
            $this->issuer(),
            $settlement,
            $repository->customer($settlement->thirdParty),
            $this->inWords((float) $settlement->total),
            Branding::logoPath(),
            $repository->createdBy($settlement->number),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            self::WATERMARKS,
            signatories: (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::LiquidacionOtrosTributos, $settlement->number, $settlement->date),
        ))->render()->Output('factura_venta_'.$settlement->number.'.pdf', 'I');
        die();
    }

    /**
     * La liquidación que se imprime; responde 404 si no existe.
     */
    private function printable(string $id): Liquidacion
    {
        $this->requirePermission('r');

        $settlement = $this->repository()->find((int) $id);
        if ($settlement === null) {
            http_response_code(404);
            die();
        }
        date_default_timezone_set('America/Bogota');

        return $settlement;
    }

    /**
     * La entidad, con el correo de Tesorería si tiene uno propio.
     */
    private function issuer(): Issuer
    {
        return Issuer::current(Database::mysqli())->withEmail((string) (getEntidadModulo(self::TREASURY_MODULE)['correo'] ?? ''));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        // checkPermiso() cambiaría los permisos de la sesión a los de la otra opción.
        $data['parametriza'] = (bool) ($_SESSION['opciones_permisos'][self::INCOMES_OPTION]['w'] ?? false);
        $data['concepto_maximo'] = LiquidacionForm::CONCEPT_LENGTH;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $data['cargando'] = true;
        $this->view->getView($this, 'Tesoreria/Recaudos/LiquidacionOtrosTributos/'.$view, $data, true);
    }

    /**
     * El valor en letras, con sus centavos: valorEnLetrasDecimal() lee 1000.5
     * como cinco centavos.
     */
    private function inWords(float $amount): string
    {
        [$pesos, $cents] = array_map(intval(...), explode('.', number_format($amount, 2, '.', '')));

        return mb_strtoupper(valorEnLetras($pesos).' pesos'.($cents === 0 ? '' : ' con '.valorEnLetras($cents).' centavos').' m/cte');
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
        return (int) $this->validate($_POST, ['liquidacion' => 'required|integer|min:0'])['liquidacion'];
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function catalog(): LiquidacionCatalog
    {
        return new LiquidacionCatalog(Database::connection());
    }

    private function repository(): LiquidacionRepository
    {
        return new LiquidacionRepository(Database::connection());
    }

    private function recorder(): LiquidacionRecorder
    {
        return new LiquidacionRecorder(Database::mysqli(), $this->catalog());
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
