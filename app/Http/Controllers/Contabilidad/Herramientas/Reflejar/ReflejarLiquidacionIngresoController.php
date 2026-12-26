<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\Reflejar;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\DocumentSigners;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\IngresosInternos\InvalidLiquidacion;
use Modules\Tesoreria\IngresosInternos\Liquidacion;
use Modules\Tesoreria\IngresosInternos\LiquidacionDetail;
use Modules\Tesoreria\IngresosInternos\LiquidacionPdf;
use Modules\Tesoreria\IngresosInternos\LiquidacionRecorder;
use Modules\Tesoreria\IngresosInternos\LiquidacionRepository;
use Modules\Tesoreria\IngresosInternos\LiquidacionSearch;
use Modules\Tesoreria\IngresosInternos\OrigenIngreso;
use Modules\Tesoreria\IngresosInternos\RecaudoRepository;
use Modules\Tesoreria\IngresosInternos\RubroLiquidacion;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaCatalog;

/**
 * Contabilidad > Herramientas > Reflejar documentos, para los ingresos internos
 * y las transferencias: lista las liquidaciones y vuelve a escribir el comprobante de
 * una. Usa las vistas y el script de la
 * pantalla de Tesorería (LiquidacionIngresoController). La lógica está en
 * Modules\Tesoreria\IngresosInternos.
 */
abstract class ReflejarLiquidacionIngresoController extends Controller
{
    /** De dónde viene el ingreso: da las tablas, el comprobante y los nombres. */
    protected const OrigenIngreso ORIGIN = OrigenIngreso::Internos;

    /** Donde empiezan sus rutas. */
    protected const string BASE_URL = '';

    protected const string TITLE = '';

    /** Las opciones que dan los permisos: el menú de reflejar, o el viejo. */
    private const array OPTIONS = ['contabilidad/herramientas/reflejar/menu', 'cont-reflejardocsccpet'];

    private const string MENU_URL = '/contabilidad/herramientas/reflejar/menu';

    private const string SCRIPT = 'Tesoreria/Recaudos/liquidacion_ingresos_internos.js';

    private ?string $option = null;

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

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'buscar'],
            'atras' => ['mostrar' => true, 'url' => URL.self::MENU_URL],
        ];
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * @param  string  $id  el número de la liquidación; vacío abre la última
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $repository = $this->repository();
        // Los informes de comprobantes (TipoComprobanteCatalog::REFLECT_PAGES) mandan ?consecutivo=.
        $requested = $id !== '' ? $id : (string) ($_GET['consecutivo'] ?? '');
        $number = $requested !== '' ? (int) $requested : $repository->latest();
        $settlement = $repository->find($number);
        $data['botones'] = [
            'reflejar' => ['mostrar' => $settlement !== null && $settlement->status !== Liquidacion::ANNULLED && $this->canReflect(), 'funcion' => 'reflejar(objDocumento.number)'],
            'buscar' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'ver/'.$number],
            'pdf' => ['mostrar' => $settlement !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'buscar?documento='.$number],
        ];
        $data['consecutivo'] = $number;
        $this->render('ver', 'Ver', 2, $data);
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
            'letras' => convertir((float) $settlement->total).' Pesos',
        ]);
    }

    /**
     * POST liquidacion: vuelve a escribir su comprobante.
     */
    public function reflejar(): void
    {
        $this->requirePermission('r', json: true);
        if (! $this->canReflect()) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
        $number = $this->number();

        $connection = Database::mysqli();
        try {
            (new LiquidacionRecorder($connection, new LiquidacionTransferenciaCatalog(Database::connection()), $this->repository(), static::ORIGIN))->reflect(
                $number,
                WriteGuard::forUser(new PeriodoCerrado($connection), (string) ($_SESSION['cedulausu'] ?? '')),
                $this->audit(),
            );
        } catch (InvalidLiquidacion|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "La liquidación {$number} se reflejó con éxito."]);
    }

    /**
     * @param  string  $id  el número de la liquidación
     */
    public function pdf(string $id = ''): void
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
        $data['reflejar'] = $this->canReflect();
        $data['editable'] = false;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $data['cargando'] = true;
        $this->view->getView($this, 'Tesoreria/Recaudos/LiquidacionIngresosInternos/'.$view, $data, true);
    }

    /**
     * Quién actúa, desde dónde y cuándo, para la auditoría.
     */
    private function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][$this->option] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
    }

    /** La regla de siempre: quien pueda crear o editar en el menú de reflejar. */
    private function canReflect(): bool
    {
        return checkPermiso('w', (string) $this->option) || checkPermiso('u', (string) $this->option);
    }

    private function number(): int
    {
        return (int) $this->validate($_POST, ['liquidacion' => 'required|integer|min:0'])['liquidacion'];
    }

    private function repository(): LiquidacionRepository
    {
        return new LiquidacionRepository(Database::connection(), static::ORIGIN);
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        checkPermiso($permission); // carga las opciones de la sesión antes de buscarlas
        foreach (self::OPTIONS as $option) {
            if (isset($_SESSION['opciones_permisos'][$option]) && checkPermiso($permission, $option)) {
                $this->option = $option;

                return;
            }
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
