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
use Modules\Tesoreria\BienesServicios\AfectacionIngreso;
use Modules\Tesoreria\BienesServicios\Ingreso;
use Modules\Tesoreria\BienesServicios\IngresoCatalog;
use Modules\Tesoreria\BienesServicios\IngresoDetail;
use Modules\Tesoreria\BienesServicios\IngresoLine;
use Modules\Tesoreria\BienesServicios\IngresoPdf;
use Modules\Tesoreria\BienesServicios\IngresoRecorder;
use Modules\Tesoreria\BienesServicios\IngresoRepository;
use Modules\Tesoreria\BienesServicios\IngresoSearch;
use Modules\Tesoreria\BienesServicios\IngresoSpreadsheet;
use Modules\Tesoreria\BienesServicios\InvalidIngreso;
use Modules\Tesoreria\BienesServicios\LiquidacionCatalog;
use Modules\Tesoreria\BienesServicios\LiquidacionPorRecaudar;
use Modules\Tesoreria\BienesServicios\LiquidacionRepository;
use Modules\Tesoreria\BienesServicios\LiquidacionSearch;
use Modules\Tesoreria\BienesServicios\NuevoIngreso;
use Modules\Tesoreria\BienesServicios\RetencionIngreso;
use Modules\Tesoreria\BienesServicios\RubrosIngreso;
use Modules\Tesoreria\DocumentoFirmado;
use Modules\Tesoreria\OrdenCronologico;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Recaudo > Recaudo de bienes y servicios: crear, buscar y ver (con
 * Guardar, Anular, el PDF y el Excel). La lógica está en
 * Modules\Tesoreria\BienesServicios; aquí solo se lee la petición y se responde.
 */
class IngresoBienesServiciosController extends Controller
{
    /** La opción del menú, que da los permisos. */
    private const string OPTION = 'tesoreria/recaudos/bienes-servicios/crear';

    private const string CREATE_URL = '/tesoreria/recaudos/bienes-servicios/crear';

    private const string SEARCH_URL = '/tesoreria/recaudos/bienes-servicios/buscar';

    private const string VIEW_URL = '/tesoreria/recaudos/bienes-servicios/ver/';

    private const string TITLE = 'Recaudo de bienes y servicios';

    private const string SCRIPT = 'Tesoreria/Recaudos/ingreso_bienes_servicios.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/recaudos/bienes-servicios/crear');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => checkPermiso('r', self::OPTION), 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
        ];
        $this->render('crear', 'Crear', 1, $data);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $data['cuentas'] = $this->repository()->accounts();
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * Guardar y Anular salen solo si está activo y con su fecha en un periodo
     * que el usuario tenga abierto; Guardar, además, si tiene liquidación.
     *
     * @param  string  $id  el número del recaudo; vacío abre el último
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $repository = $this->repository();
        $number = $id !== '' ? (int) $id : $repository->latest();
        $receipt = $repository->find((string) $number);
        $isOpen = $receipt !== null && (new PeriodoCerrado(Database::mysqli()))->isOpenFor($this->userDocument(), $receipt->date);
        $canChange = $isOpen && $receipt->isActive();
        $canSave = $canChange && $receipt->settlement !== '' && checkPermiso('u', self::OPTION);
        $data['botones'] = [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'anular' => ['mostrar' => $canChange && checkPermiso('d', self::OPTION), 'funcion' => 'anular(objDocumento)'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => $receipt !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL."?documento={$number}"],
        ];
        $data['consecutivo'] = $number;
        $data['editable'] = $canSave;
        $data['periodo_abierto'] = $isOpen;
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * POST: las cuentas bancarias, la caja y las retenciones que se pueden agregar.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'bancos' => $catalog->activeBankAccounts(),
            'caja' => $catalog->cash(),
            'retenciones' => (new LiquidacionCatalog(Database::mysqli()))->withholdings(),
        ]);
    }

    /**
     * POST texto y pagina: las liquidaciones activas sin recaudo activo. Un
     * texto que solo es un número busca también esa liquidación.
     */
    public function getLiquidaciones(): void
    {
        $this->requirePermission('r', json: true);

        $settlements = new LiquidacionRepository(Database::connection(), new LegacyNames(Database::mysqli()));
        $text = $this->input('texto');
        $page = max(1, (int) $this->input('pagina'));
        $found = $settlements->search(new LiquidacionSearch(text: $text, status: LiquidacionSearch::PENDING, page: $page));
        if ($page === 1 && ctype_digit($text) && strlen($text) <= 9 && ! in_array($text, array_column($found['rows'], 'number'), true)) {
            // La búsqueda por número no mira el estado: solo sirve si está pendiente.
            foreach ($settlements->search(new LiquidacionSearch(number: (int) $text))['rows'] as $row) {
                if ($row['status'] === LiquidacionSearch::PENDING && $row['collection'] === null) {
                    array_unshift($found['rows'], $row);
                    $found['total']++;
                }
            }
        }

        $this->respond([
            'status' => true,
            'data' => array_map(static fn (array $row): array => ['number' => (int) $row['number']] + $row, $found['rows']),
            'total' => $found['total'],
            'paginas' => max(1, (int) ceil($found['total'] / SearchInput::PER_PAGE)),
        ]);
    }

    /**
     * POST lo que se lleva escrito (ver NuevoIngreso::draft()) y, al editar,
     * recaudo: la liquidación, los rubros y el comprobante que quedarían, o por
     * qué no se puede. No guarda nada.
     */
    public function previsualizar(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        $recorder = $this->recorder();
        $stored = $this->input('recaudo') === '' ? null : $this->repository()->find((string) (int) $this->input('recaudo'));
        $storedNumber = (int) ($stored->number ?? 0);
        try {
            $draft = NuevoIngreso::draft($_POST);
            $settlement = $stored === null ? $recorder->pending($draft->settlement) : $recorder->collected($storedNumber);
        } catch (InvalidIngreso $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $error = '';
        $warnings = [];
        $voucher = [];
        $hasAccount = $draft->mode === Ingreso::CASH || $draft->account !== '';
        $vat = $this->catalog()->vat($settlement->lines);
        $withholdings = $settlement->withholdings;
        $net = $settlement->value - $settlement->vatWithheld - $settlement->generalWithheld + $vat['total'];
        try {
            $added = $stored === null ? $this->catalog()->addedWithholdings($draft->withholdings) : $recorder->storedWithholdings($storedNumber);
            $receipt = IngresoRecorder::receipt($draft, $hasAccount ? $recorder->account($draft) : '', $settlement, $added);
            $withholdings = $receipt->withholdings;
            $net = $receipt->netValue($vat['total']);
            $voucher = $recorder->booking($receipt)['voucher'];
            if (! ComprobanteChangeRules::isBalanced($voucher)) {
                $error = 'Los débitos no son iguales a los créditos: revise las cuentas del concepto contable en la programación contable.';
            }
            $warnings = $this->warnings($settlement, $receipt, $voucher, $vat['total'], $hasAccount);
        } catch (InvalidIngreso|InvalidRetencionPago $e) {
            $error = $e->getMessage();
        }
        $names = new LegacyNames($connection);

        $this->respond([
            'status' => true,
            'liquidacion' => $settlement->toArray(),
            'retenciones' => array_map(static fn (RetencionIngreso $withholding): array => $withholding->toArray(), $withholdings),
            'iva' => $vat['total'],
            'neto' => round($net, 2),
            'letras' => $this->inWords($net),
            'rubros' => (new RubrosIngreso(Database::connection()))->rows((new AfectacionIngreso($connection))->rows($settlement->lines, substr($draft->date, 0, 4))),
            'periodo_abierto' => (new PeriodoCerrado($connection))->isOpenFor($this->userDocument(), $draft->date),
            'fecha_error' => OrdenCronologico::ingresosBienesServicios($connection)->refusal($draft->date, $storedNumber, $stored->date ?? ''),
            // Sin la cuenta de recaudo solo se sabría la mitad del comprobante.
            'comprobante' => ! $hasAccount ? [] : array_map(static fn (ComprobanteLine $line): array => [
                'account' => $line->account,
                'name' => $names->account($line->account),
                'cost_center' => $line->costCenter,
                'detail' => $line->detail,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
            ], $voucher),
            'avisos' => $warnings,
            'error' => $error,
        ]);
    }

    /**
     * POST fecha, liquidacion, forma, cuenta, concepto y retenciones (ver NuevoIngreso).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(NuevoIngreso::fromInput($_POST), $this->guard(), $this->audit());
        } catch (InvalidIngreso|InvalidRetencionPago|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El recaudo {$number} se guardó con éxito.", 'consecutivo' => $number]);
    }

    /**
     * POST recaudo y lo mismo que guardar(); la liquidación y las retenciones no cambian.
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);
        $number = $this->number();

        try {
            $this->recorder()->update($number, NuevoIngreso::fromInput($_POST), $this->guard(), $this->audit());
        } catch (InvalidIngreso|InvalidRetencionPago|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El recaudo {$number} se actualizó con éxito."]);
    }

    /**
     * POST recaudo: lo anula con su comprobante y la liquidación vuelve a quedar pendiente.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        try {
            $this->recorder()->annul($this->number(), $this->guard(), $this->audit());
        } catch (InvalidIngreso|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El recaudo se anuló con éxito.']);
    }

    /**
     * POST los filtros (ver IngresoSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = IngresoSearch::fromInput($_POST);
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

        $search = IngresoSearch::fromInput($_POST)->allPages();
        $spreadsheet = (new IngresoSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.IngresoSpreadsheet::FILE_NAME.'"');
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
        $receipt = $repository->find((string) $number);
        if ($receipt === null) {
            $this->respond(['status' => false, 'msg' => "El recaudo {$number} no existe."]);
        }
        $settlement = $receipt->settlement === '' ? null : $this->catalog()->settlement((int) $receipt->settlement);
        $budget = new AfectacionIngreso(Database::mysqli());
        $stored = $budget->stored($number);

        $this->respond([
            'status' => true,
            'documento' => $receipt->toArray() + [
                'settlement_data' => $settlement?->toArray(),
                // Los guardados antes de afectar el presupuesto muestran el rubro que les tocaría.
                'budget' => (new RubrosIngreso(Database::connection()))->rows($stored ?: $budget->rows($settlement->lines ?? $this->storedLines($receipt), substr($receipt->date, 0, 4))),
                'in_budget' => $stored !== [],
            ],
            'vecinos' => $repository->neighbors((string) $number),
            'letras' => $this->inWords($receipt->netValue),
        ]);
    }

    /**
     * @param  string  $id  el número del recaudo
     */
    public function pdf(string $id = ''): void
    {
        $this->requirePermission('r');

        $receipt = $this->repository()->find((string) (int) $id);
        if ($receipt === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        $pdf = new IngresoPdf(
            Issuer::current(Database::mysqli()),
            $receipt,
            $this->inWords($receipt->netValue),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            signatories: (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::IngresoBienesServicios, $receipt->number, $receipt->date),
        );
        $pdf->render()->Output('ingreso_bienes_servicios_'.$receipt->number.'.pdf', 'I');
        die();
    }

    /**
     * Lo que no impide guardar pero conviene revisar antes.
     *
     * @param  list<ComprobanteLine>  $voucher
     * @return list<string>
     */
    private function warnings(LiquidacionPorRecaudar $settlement, Ingreso $receipt, array $voucher, float $vatTotal, bool $hasAccount): array
    {
        $warnings = [];
        $money = static fn (float $value): string => '$'.number_format($value, 2);
        if (abs($settlement->vatTotal() - $vatTotal) >= 0.01) {
            $warnings[] = 'La liquidación tiene IVA por '.$money($settlement->vatTotal()).' y se recaudan '.$money($vatTotal).': un ingreso ya no tiene concepto de IVA.';
        }
        $collected = array_sum(array_map(static fn (ComprobanteLine $line): float => $line->account === $receipt->account ? (float) $line->debit : 0.0, $voucher));
        if ($hasAccount && abs($collected - $receipt->netValue($vatTotal)) >= 0.01) {
            $warnings[] = 'El comprobante lleva '.$money($collected).' a la cuenta de recaudo y el neto es '.$money($receipt->netValue($vatTotal)).': revíselo con contabilidad.';
        }

        return $warnings;
    }

    /**
     * Los ingresos de un recaudo guardado sin liquidación.
     *
     * @return list<IngresoLine>
     */
    private function storedLines(IngresoDetail $receipt): array
    {
        return array_map(static fn (array $line): IngresoLine => new IngresoLine($line['code'], $line['name'], $line['cost_center'], $line['source'], $line['value'], $line['value'], 0.0), $receipt->lines);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $data['cargando'] = true;
        $this->view->getView($this, 'Tesoreria/Recaudos/IngresoBienesServicios/'.$view, $data, true);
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
        return (int) $this->validate($_POST, ['recaudo' => 'required|integer|min:0'])['recaudo'];
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function catalog(): IngresoCatalog
    {
        return new IngresoCatalog(Database::mysqli());
    }

    private function repository(): IngresoRepository
    {
        return new IngresoRepository(Database::connection(), new LegacyNames(Database::mysqli()));
    }

    private function recorder(): IngresoRecorder
    {
        return new IngresoRecorder(Database::mysqli(), $this->catalog());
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
