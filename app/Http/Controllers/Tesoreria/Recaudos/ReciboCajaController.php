<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\TerceroSearch;
use Modules\Contabilidad\VigenciaUsuario;
use App\Audit\AuditContext;
use App\Database;
use App\Pdf\DocumentSigners;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\DocumentoFirmado;
use Modules\Tesoreria\IngresosInternos\RubroLiquidacion;
use Modules\Tesoreria\PuenteAms\AvisoReciboCaja;
use Modules\Tesoreria\PuenteAms\CopiaLiquidacion;
use Modules\Tesoreria\PuenteAms\SalidasSender;
use Modules\Tesoreria\ReciboCaja\DeudaPredial;
use Modules\Tesoreria\ReciboCaja\ReciboCaja;
use Modules\Tesoreria\ReciboCaja\ReciboCajaAnnulment;
use Modules\Tesoreria\ReciboCaja\ReciboCajaAvisoFecha;
use Modules\Tesoreria\ReciboCaja\ReciboCajaCatalog;
use Modules\Tesoreria\ReciboCaja\ReciboCajaDatos;
use Modules\Tesoreria\ReciboCaja\ReciboCajaDetail;
use Modules\Tesoreria\ReciboCaja\ReciboCajaFecha;
use Modules\Tesoreria\ReciboCaja\ReciboCajaNota;
use Modules\Tesoreria\ReciboCaja\ReciboCajaPdf;
use Modules\Tesoreria\ReciboCaja\ReciboCajaRecorder;
use Modules\Tesoreria\ReciboCaja\ReciboCajaRepository;
use Modules\Tesoreria\ReciboCaja\ReciboCajaSearch;
use Modules\Tesoreria\ReciboCaja\ReciboCajaSpreadsheet;
use Modules\Tesoreria\ReciboCaja\InvalidReciboCaja;
use Modules\Tesoreria\ReciboCaja\LiquidacionesPendientes;
use Modules\Tesoreria\Parametros\AjustesRecibo;
use Modules\Tesoreria\Parametros\Caja;
use Modules\Tesoreria\Parametros\CajaRepository;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Recibo de caja: crear, buscar y ver (con Anular, el
 * contribuyente, el concepto, la fecha y la nota para revelaciones). La lógica
 * está en Modules\Tesoreria\ReciboCaja; aquí solo se lee la petición y se responde.
 */
class ReciboCajaController extends Controller
{
    /** The menu option the screens hang from, which carries their permissions. */
    private const string OPTION = 'tesoreria/recaudos/recibos-caja/crear';

    private const string CREATE_URL = '/tesoreria/recaudos/recibos-caja/crear';

    private const string SEARCH_URL = '/tesoreria/recaudos/recibos-caja/buscar';

    private const string VIEW_URL = '/tesoreria/recaudos/recibos-caja/ver/';

    private const string TITLE = 'Recibo de caja';

    private const string SCRIPT = 'Tesoreria/Recaudos/recibo_caja.js';

    private const string CREATE_SCRIPT = 'Tesoreria/Recaudos/recibo_caja_crear.js';

    /** Estado del recibo => la marca de agua de su PDF. */
    private const array WATERMARKS = ['N' => 'assets/img/anulado.png', 'R' => 'assets/img/reversado.png'];

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/recaudos/recibos-caja/crear');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => checkPermiso('w', self::OPTION), 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Crear';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = self::CREATE_SCRIPT;
        $data['cargando'] = true;
        $data['puede_guardar'] = checkPermiso('w', self::OPTION);
        $this->view->getView($this, 'Tesoreria/Recaudos/ReciboCaja/crear', $data, true);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
            'csv' => ['mostrar' => true, 'funcion' => 'csv()'],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Buscar';
        $data['tipo_pagina'] = 3;
        $data['cuentas'] = $this->repository()->accounts();
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $data['cargando'] = true;
        $this->view->getView($this, 'Tesoreria/Recaudos/ReciboCaja/buscar', $data, true);
    }

    /**
     * Guardar guarda junto todo lo que se haya cambiado: los datos, la fecha y la nota.
     * Anular sale solo mientras el recibo se puede anular
     * (ReciboCajaAnnulment::refusal(), que llega con los datos).
     *
     * @param  string  $id  el número del recibo
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $id;
        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => true, 'evento' => 'v-if="objDocumento" :disabled="isLoading" @click', 'funcion' => 'guardar()'],
            'anular' => ['mostrar' => checkPermiso('d', self::OPTION), 'evento' => "v-if=\"objDocumento?.refusal === ''\" @click", 'funcion' => 'anular(objDocumento)'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL."?documento={$number}"],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Ver';
        $data['tipo_pagina'] = 2;
        $data['consecutivo'] = $number;
        $data['puede_editar'] = (bool) checkPermiso('u', self::OPTION);
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $data['cargando'] = true;
        $this->view->getView($this, 'Tesoreria/Recaudos/ReciboCaja/ver', $data, true);
    }

    /**
     * POST: el número del recibo siguiente, las cajas activas (la principal
     * primero, que es la que se propone), las cuentas bancarias y lo que Parámetros
     * Tesorería dice del mayor y el menor valor pagado.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $catalog = $this->catalog();
        $adjustments = AjustesRecibo::load(Database::mysqli());
        $this->respond([
            'status' => true,
            'consecutivo' => $catalog->nextNumber(),
            'cajas' => array_map(fn (Caja $cashBox): array => $cashBox->toArray(), $catalog->cashBoxes()),
            'cuentas' => $catalog->bankAccounts(),
            'ajustes' => $adjustments->toArray() + ['excess_income_name' => $catalog->incomeName($adjustments->excessIncome)],
        ]);
    }

    /**
     * POST keyword y person (1 jurídica, 2 natural, vacío todas): los terceros
     * activos, para escoger el contribuyente en Crear y en Ver.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, ...(new TerceroSearch(Database::connection()))->find($this->input('keyword'), $this->input('person'))]);
    }

    /**
     * POST lo que se lleva escrito (ver ReciboCaja::draft()): la liquidación,
     * el presupuesto y el comprobante que quedarían, o por qué no se puede
     * guardar. No guarda el recibo. Con consultar=1, un documento de predial se
     * pregunta antes a AMS, que es quien sabe qué se debe (DeudaPredial).
     */
    public function previsualizar(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        try {
            $draft = ReciboCaja::draft($_POST);
            if ($draft->type === TipoRecibo::PropertyTax && $this->input('consultar') === '1') {
                (new DeudaPredial($connection))->open($draft->settlement);
            }
            $preview = $this->recorder()->preview($draft);
        } catch (InvalidReciboCaja $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $names = new LegacyNames($connection);

        $this->respond([
            'status' => true,
            'liquidacion' => $preview['settlement']->toArray(),
            'letras' => $this->inWords($draft->paymentKind !== '' && $draft->received > 0 ? $draft->received : (float) $preview['settlement']->total()),
            'periodo_abierto' => (new PeriodoCerrado($connection))->isOpenFor((string) ($_SESSION['cedulausu'] ?? ''), $draft->date),
            'aviso_fecha' => (new ReciboCajaAvisoFecha($connection))->notice($draft->date),
            'presupuesto' => (new RubroLiquidacion(Database::connection()))->budget($preview['budget']),
            'comprobante' => array_map(static fn (ComprobanteLine $line): array => [
                'account' => $line->account,
                'name' => $names->account($line->account),
                'cost_center' => $line->costCenter,
                'detail' => $line->detail,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
            ], $preview['voucher']),
            'error' => $preview['error'],
        ]);
    }

    /**
     * POST tipo, buscar, pagina: the settlements of that type a receipt can
     * still collect (see Modules\Tesoreria\ReciboCaja\LiquidacionesPendientes).
     */
    public function getLiquidaciones(): void
    {
        $this->requirePermission('r', json: true);

        $type = TipoRecibo::tryFrom($this->input('tipo'));
        if ($type === null) {
            $this->respond(['status' => false, 'msg' => 'Seleccione el tipo de recaudo.']);
        }
        $result = $this->pendingSettlements()->search($type, $this->input('buscar'), max(1, (int) $this->input('pagina')));
        $pagination = $result['pagination']->toArray();
        $this->respond(['status' => true, 'data' => $result['rows'], 'total' => $pagination['total_records'], 'paginas' => max(1, (int) $pagination['total_pages'])]);
    }

    /**
     * POST the receipt (see Modules\Tesoreria\ReciboCaja\ReciboCaja). On an
     * error the screen gets the next free number, as the legacy screen
     * replaced it when the shown one was taken.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $saved = $this->recorder()->record(
                ReciboCaja::fromInput($_POST),
                (string) ($_SESSION['cedulausu'] ?? ''),
                (string) ($_SESSION['nickusu'] ?? ''),
                (string) ($_SESSION['usuario'] ?? ''),
                audit: $this->auditContext(),
            );
        } catch (InvalidReciboCaja $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage(), 'consecutivo' => $this->catalog()->nextNumber()]);
        }

        $this->respond(['status' => true, ...$this->done("El recibo de caja {$saved->number} se guardó con éxito", $saved->notice), 'consecutivo' => $saved->number]);
    }

    /**
     * POST los filtros (ver ReciboCajaSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = ReciboCajaSearch::fromInput($_POST);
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

        $search = ReciboCajaSearch::fromInput($_POST)->allPages();
        date_default_timezone_set('America/Bogota');
        $spreadsheet = (new ReciboCajaSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search, withAddress: true)['rows'],
            date('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.ReciboCajaSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST recibo: el recibo, sus vecinos, por qué no se puede anular ('' si
     * se puede), por qué no se le puede cambiar el contribuyente ni el concepto
     * y los límites de su fecha (ReciboCajaFecha::limits()).
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $receipt = $this->receipt($number);
        if ($receipt === null) {
            $this->respond(['status' => false, 'msg' => "El recibo {$number} no existe."]);
        }
        $total = $receipt->total();

        $this->respond([
            'status' => true,
            'documento' => $receipt->toArray() + ['refusal' => $this->annulment()->refusal($number, $this->userDocument())],
            'rechazo_datos' => $this->receiptData()->refusal($number, $this->userDocument()),
            'fecha' => $this->receiptDate()->limits($number, $this->userDocument()),
            'letras' => $total != 0 ? $this->inWords($total) : '',
            'vecinos' => $this->repository()->neighbors($receipt->number),
        ]);
    }

    /**
     * POST recibo: el recibo oficial de caja, con lo guardado y los firmantes de
     * "Firmas pdf" en su fecha.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $receipt = $this->receipt($this->number());
        if ($receipt === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new ReciboCajaPdf(
            Issuer::current(Database::mysqli()),
            $receipt,
            $this->inWords($receipt->total()),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            self::WATERMARKS,
            (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::ReciboCaja, $receipt->number, $receipt->date),
        ))->render()->Output('recibo_caja_'.$receipt->number.'.pdf', 'I');
        die();
    }

    /**
     * POST recibo: lo anula con su comprobante y deja la liquidación
     * pendiente de recaudo (ver ReciboCajaAnnulment).
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        $number = $this->number();
        try {
            $notice = $this->annulment()->annul($number, $this->userDocument(), $this->auditContext());
        } catch (InvalidReciboCaja $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, ...$this->done("El recibo de caja {$number} se anuló con éxito", $notice)]);
    }

    /**
     * POST recibo y lo que cambie: tercero (el documento del contribuyente) y
     * concepto. También cambian en su comprobante (ver ReciboCajaDatos).
     */
    public function guardarDatos(): void
    {
        $this->requirePermission('u', json: true);

        $number = $this->number();
        try {
            $this->receiptData()->change(
                $number,
                isset($_POST['tercero']) ? $this->input('tercero') : null,
                isset($_POST['concepto']) ? $this->input('concepto') : null,
                $this->userDocument(),
                $this->auditContext(),
            );
        } catch (InvalidReciboCaja $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Los datos del recibo de caja {$number} se cambiaron con éxito."]);
    }

    /**
     * POST recibo, fecha (Y-m-d), acepta_aviso: cambia la del recibo y su comprobante (ver
     * ReciboCajaFecha).
     */
    public function guardarFecha(): void
    {
        $this->requirePermission('u', json: true);

        $number = $this->number();
        try {
            $this->receiptDate()->change($number, $this->input('fecha'), $this->userDocument(), $this->auditContext(), ReciboCaja::acceptedNotice($this->input('acepta_aviso')));
        } catch (InvalidReciboCaja $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage(), 'fecha' => $this->receiptDate()->limits($number, $this->userDocument())]);
        }

        $this->respond(['status' => true, 'msg' => "La fecha del recibo de caja {$number} se cambió con éxito."]);
    }

    /**
     * POST recibo, nota: la nota para revelaciones. Basta el permiso de
     * lectura, como en la pantalla legacy.
     */
    public function guardarNota(): void
    {
        $this->requirePermission('r', json: true);

        date_default_timezone_set('America/Bogota');
        try {
            (new ReciboCajaNota(Database::mysqli()))->save(
                $this->number(),
                $this->input('nota'),
                (string) ($_SESSION['usuario'] ?? ''),
                date('G').':'.(int) date('i'),
                $this->auditContext(),
            );
        } catch (InvalidReciboCaja $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $this->respond(['status' => true, 'msg' => 'La nota se guardó con éxito.']);
    }

    /**
     * The legacy convertirdecimal() (funciones.inc, not loaded here) on top of
     * convertir() (conversor.php): the pesos, and the cents when there are.
     */
    private function inWords(float $amount): string
    {
        [$pesos, $cents] = explode('.', number_format($amount, 2, '.', ''));
        $words = convertir((int) $pesos).' PESOS';

        return ($cents !== '00' ? $words.' CON '.convertir((int) $cents).' CENTAVOS' : $words).' M/CTE';
    }

    /**
     * Lo que se hizo y cómo quedó el aviso a AMS. Uno que no se envió hay que
     * leerlo: el mensaje no se cierra solo.
     *
     * @return array{msg: string, leer: bool}
     */
    private function done(string $what, string $notice): array
    {
        return ['msg' => $what.($notice === '' ? '' : '; '.rtrim($notice, '.')).'.', 'leer' => ! in_array($notice, ['', SalidasSender::SENT], true)];
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function number(): int
    {
        return (int) $this->validate($_POST, ['recibo' => 'required|integer|min:0'])['recibo'];
    }

    private function userDocument(): string
    {
        return (string) ($_SESSION['cedulausu'] ?? '');
    }

    private function annulment(): ReciboCajaAnnulment
    {
        return ReciboCajaAnnulment::on(Database::mysqli());
    }

    /**
     * El recibo, o null si no existe. Los ingresos de predial y el cobro por
     * recibo son los de la vigencia del usuario, como en la pantalla legacy.
     */
    private function receipt(int $number): ?ReciboCajaDetail
    {
        $userYear = (new VigenciaUsuario(Database::mysqli()))->of($this->userDocument());

        return $this->repository()->find((string) $number, $userYear, $this->catalog()->receiptFee($userYear));
    }

    private function receiptData(): ReciboCajaDatos
    {
        $connection = Database::mysqli();

        return new ReciboCajaDatos($connection, new PeriodoCerrado($connection));
    }

    private function receiptDate(): ReciboCajaFecha
    {
        $connection = Database::mysqli();

        return new ReciboCajaFecha($connection, new PeriodoCerrado($connection));
    }

    private function catalog(): ReciboCajaCatalog
    {
        return new ReciboCajaCatalog(Database::mysqli());
    }

    private function recorder(): ReciboCajaRecorder
    {
        $connection = Database::mysqli();

        return new ReciboCajaRecorder(
            $connection,
            new ReciboCajaCatalog($connection),
            new PeriodoCerrado($connection),
            new DeudaPredial($connection),
            new AvisoReciboCaja($connection),
        );
    }

    private function pendingSettlements(): LiquidacionesPendientes
    {
        $connection = Database::mysqli();
        (new CopiaLiquidacion($connection))->ensureColumns();

        return new LiquidacionesPendientes(Database::connection(), new LegacyNames($connection), new ReciboCajaCatalog($connection));
    }

    private function repository(): ReciboCajaRepository
    {
        $connection = Database::mysqli();

        return new ReciboCajaRepository(Database::connection(), new LegacyNames($connection), new ReciboCajaCatalog($connection), new CajaRepository($connection));
    }

    /**
     * Who is acting, from where and when, for the audit log.
     */
    private function auditContext(): AuditContext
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
