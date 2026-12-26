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
use Modules\Contabilidad\CentroCostoRepository;
use Modules\Contabilidad\Comprobante\ComprobanteChangeRules;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\TerceroSearch;
use Modules\Tesoreria\BienesServicios\InvalidLiquidacion;
use Modules\Tesoreria\BienesServicios\LiquidacionAnnulment;
use Modules\Tesoreria\BienesServicios\LiquidacionCatalog;
use Modules\Tesoreria\BienesServicios\LiquidacionForm;
use Modules\Tesoreria\BienesServicios\LiquidacionLine;
use Modules\Tesoreria\BienesServicios\LiquidacionPdf;
use Modules\Tesoreria\BienesServicios\LiquidacionRecorder;
use Modules\Tesoreria\BienesServicios\LiquidacionRepository;
use Modules\Tesoreria\BienesServicios\LiquidacionSearch;
use Modules\Tesoreria\BienesServicios\LiquidacionSpreadsheet;
use Modules\Tesoreria\BienesServicios\RetencionLiquidacion;
use Modules\Tesoreria\BienesServicios\RubrosVenta;
use Modules\Tesoreria\DocumentoFirmado;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Liquidación bienes y servicios: crear, buscar and ver. Replaces
 * teso-liquidabienesservicios.php, teso-liquidabienesserviciosbuscar.php,
 * teso-liquidabienesserviciosver.php and teso-liquidabienesserviciosverPdf.php;
 * the logic lives in Modules\Tesoreria\BienesServicios, which reproduces the
 * legacy pages. This controller only reads the request and answers.
 */
class LiquidacionBienesServiciosController extends Controller
{
    /** The menu option the screens hang from, which carries their permissions. */
    private const string OPTION = 'tesoreria/liquidaciones/bienes-servicios/crear';

    private const string CREATE_URL = '/tesoreria/liquidaciones/bienes-servicios/crear';

    private const string SEARCH_URL = '/tesoreria/liquidaciones/bienes-servicios/buscar';

    private const string VIEW_URL = '/tesoreria/liquidaciones/bienes-servicios/ver/';

    private const string TITLE = 'Liquidación bienes y servicios';

    private const string SCRIPT = 'Tesoreria/Recaudos/liquidacion_bienes_servicios.js';

    private const string SEARCH_SCRIPT = 'Tesoreria/Recaudos/liquidacion_bienes_servicios_buscar.js';

    private const string CREATE_SCRIPT = 'Tesoreria/Recaudos/liquidacion_bienes_servicios_crear.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/liquidaciones/bienes-servicios/crear');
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
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Crear';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = self::CREATE_SCRIPT;
        $data['cargando'] = true;
        $this->view->getView($this, 'Tesoreria/Recaudos/LiquidacionBienesServicios/crear', $data, true);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Buscar';
        $data['tipo_pagina'] = 3;
        $data['vue'] = true;
        $data['js'] = self::SEARCH_SCRIPT;
        $data['cargando'] = true;
        $this->view->getView($this, 'Tesoreria/Recaudos/LiquidacionBienesServicios/buscar', $data, true);
    }

    /**
     * @param  string  $id  the settlement number
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $id;
        $annulment = $this->repository()->annulment((string) $number);
        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'anular' => ['mostrar' => ($annulment['annulment'] ?? '') === 'allowed' && checkPermiso('d', self::OPTION), 'funcion' => 'anular()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL."?documento={$number}"],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Ver';
        $data['tipo_pagina'] = 2;
        $data['consecutivo'] = $number;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/LiquidacionBienesServicios/ver', $data, true);
    }

    /**
     * POST: el número que tomaría la liquidación, los centros de costo y las
     * retenciones.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'consecutivo' => $catalog->nextNumber(),
            'centros' => (new CentroCostoRepository(Database::connection()))->active(),
            'retenciones' => $catalog->withholdings(),
        ]);
    }

    /**
     * POST buscar: the incomes of the picker.
     */
    public function getIngresos(): void
    {
        $this->requirePermission('w', json: true);

        $term = $this->input('buscar');
        $this->respond(['status' => true, 'data' => (new RubrosVenta(Database::connection()))->search($this->catalog()->incomes(), $this->catalog()->incomes($term), $term)]);
    }

    /**
     * POST ingreso: the sources of an income.
     */
    public function getFuentes(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->catalog()->sources($this->input('ingreso'))]);
    }

    /**
     * POST buscar: the third parties of the picker.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => (new TerceroSearch(Database::connection()))->search($this->input('buscar'))]);
    }

    /**
     * POST lo que se lleva escrito (ver LiquidacionForm::draft()): los
     * ingresos con su IVA, el total en letras, los avisos y el comprobante
     * que quedaría, o por qué no se puede hacer. No guarda nada.
     */
    public function previsualizar(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        $form = $this->form();
        $period = new PeriodoCerrado($connection);
        try {
            $settlement = $form->draft($_POST);
        } catch (InvalidLiquidacion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $voucherError = '';
        $voucher = [];
        try {
            $voucher = (new LiquidacionRecorder($connection, $period, $this->catalog()))->voucherLines($settlement);
            if ($voucher !== [] && ! ComprobanteChangeRules::isBalanced($voucher)) {
                $voucherError = 'Los débitos no son iguales a los créditos: revise las cuentas del concepto contable en la programación contable.';
            }
        } catch (InvalidLiquidacion|InvalidRetencionPago $e) {
            $voucherError = $e->getMessage();
        }
        $names = new LegacyNames($connection);

        $this->respond([
            'status' => true,
            'lineas' => array_map(static fn (LiquidacionLine $line): array => $line->toArray(), $settlement->lines),
            'letras' => $this->inWords(round(array_sum(array_map(static fn (LiquidacionLine $line): float => $line->totalValue, $settlement->lines)), 2)),
            'avisos' => $form->warnings($settlement),
            'periodo_abierto' => $period->isOpenFor((string) ($_SESSION['cedulausu'] ?? ''), $settlement->date),
            'comprobante' => array_map(static fn (ComprobanteLine $line): array => [
                'account' => $line->account,
                'account_name' => $names->account($line->account),
                'cost_center' => $line->costCenter,
                'detail' => $line->detail,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
            ], $voucher),
            'comprobante_error' => $voucherError,
        ]);
    }

    /**
     * POST the settlement (see Modules\Tesoreria\BienesServicios\LiquidacionForm).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        try {
            $number = (new LiquidacionRecorder($connection, new PeriodoCerrado($connection), new LiquidacionCatalog($connection)))
                ->record($this->form()->settlement($_POST), (string) ($_SESSION['cedulausu'] ?? ''), $this->auditContext());
        } catch (InvalidLiquidacion|InvalidRetencionPago|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "La liquidación {$number} se guardó con éxito.", 'consecutivo' => $number]);
    }

    /**
     * POST los filtros de LiquidacionSearch: una página de las encontradas.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = LiquidacionSearch::fromInput($_POST);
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
     * POST los mismos filtros: todas las encontradas, en Excel.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $connection = Database::mysqli();
        $search = LiquidacionSearch::fromInput($_POST)->allPages();
        date_default_timezone_set('America/Bogota');
        $spreadsheet = (new LiquidacionSpreadsheet(
            Issuer::current($connection),
            $search,
            $this->repository()->search($search)['rows'],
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
     * POST liquidacion: la anula junto con su comprobante contable.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        $connection = Database::mysqli();
        try {
            (new LiquidacionAnnulment($connection))->annul(
                $this->input('liquidacion'),
                WriteGuard::forUser(new PeriodoCerrado($connection), (string) ($_SESSION['cedulausu'] ?? '')),
                $this->auditContext(),
            );
        } catch (InvalidLiquidacion|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $this->respond(['status' => true, 'msg' => 'La liquidación se anuló con éxito.']);
    }

    /**
     * POST liquidacion: the settlement, the withholdings Ver lets the user
     * add, and the settlements before and after it for the arrows.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->input('liquidacion');
        $catalog = $this->catalog();
        $repository = $this->repository();
        $settlement = $repository->find($number, $catalog->defaultWithholdings());
        if ($settlement === null) {
            $this->respond(['status' => false, 'msg' => "La liquidación {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'liquidacion' => $settlement->toArray(),
            'recaudo' => $repository->annulment($number),
            'vecinas' => $repository->neighbors($number),
            'letras' => $this->inWords($settlement->total()),
            'retenciones' => $catalog->withholdings(),
        ]);
    }

    /**
     * POST liquidacion and retenciones (JSON, the ones on the Ver screen).
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $connection = Database::mysqli();
        $settlement = $this->repository()->find($this->input('liquidacion'));
        if ($settlement === null) {
            http_response_code(404);
            die();
        }
        $withholdings = json_decode($this->input('retenciones'), true);
        $settlement = $settlement->withWithholdings(array_map(
            RetencionLiquidacion::fromInput(...),
            is_array($withholdings) ? array_values(array_filter($withholdings, 'is_array')) : [],
        ));

        date_default_timezone_set('America/Bogota');
        $pdf = new LiquidacionPdf(
            Issuer::current($connection),
            $settlement,
            $this->inWords($settlement->total()),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            signatories: (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::LiquidacionBienesServicios, $settlement->number, $settlement->date),
        );
        $pdf->render()->Output('liquidacion_bienes_servicios_'.$settlement->number.'.pdf', 'I');
        die();
    }

    /**
     * The legacy convertir() (conversor.php) followed by "Pesos".
     */
    private function inWords(float $amount): string
    {
        return convertir($amount).' Pesos';
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function form(): LiquidacionForm
    {
        $names = new LegacyNames(Database::mysqli());

        return new LiquidacionForm(
            $this->catalog(),
            array_map(strval(...), array_column((new CentroCostoRepository(Database::connection()))->active(), 'code')),
            $names->thirdParty(...),
        );
    }

    private function catalog(): LiquidacionCatalog
    {
        return new LiquidacionCatalog(Database::mysqli());
    }

    private function repository(): LiquidacionRepository
    {
        $connection = Database::mysqli();

        return new LiquidacionRepository(Database::connection(), new LegacyNames($connection));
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
