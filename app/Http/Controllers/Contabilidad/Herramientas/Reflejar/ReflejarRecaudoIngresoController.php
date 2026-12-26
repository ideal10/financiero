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
use Modules\Tesoreria\IngresosInternos\CuentaRecaudoCatalog;
use Modules\Tesoreria\IngresosInternos\InvalidRecaudo;
use Modules\Tesoreria\IngresosInternos\LiquidacionRepository;
use Modules\Tesoreria\IngresosInternos\OrigenIngreso;
use Modules\Tesoreria\IngresosInternos\Recaudo;
use Modules\Tesoreria\IngresosInternos\RecaudoRecorder;
use Modules\Tesoreria\IngresosInternos\RecaudoRepository;
use Modules\Tesoreria\IngresosInternos\RecaudoSearch;
use Modules\Tesoreria\IngresosInternos\RubroLiquidacion;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaCatalog;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaPdf;

/**
 * Contabilidad > Herramientas > Reflejar documentos, para los ingresos internos
 * y las transferencias: lista los recaudos y vuelve a escribir el presupuesto y el
 * comprobante de uno. Usa las vistas y el script de la
 * pantalla de Tesorería (RecaudoIngresoController). La lógica está en
 * Modules\Tesoreria\IngresosInternos.
 */
abstract class ReflejarRecaudoIngresoController extends Controller
{
    /** De dónde viene el ingreso: da las tablas, el comprobante y los nombres. */
    protected const OrigenIngreso ORIGIN = OrigenIngreso::Internos;

    /** Donde empiezan sus rutas. */
    protected const string BASE_URL = '';

    protected const string TITLE = '';

    /** Las opciones que dan los permisos: el menú de reflejar, o el viejo. */
    private const array OPTIONS = ['contabilidad/herramientas/reflejar/menu', 'cont-reflejardocsccpet'];

    private const string MENU_URL = '/contabilidad/herramientas/reflejar/menu';

    private const string SCRIPT = 'Tesoreria/Recaudos/recaudo_ingresos_internos.js';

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
        $data['cuentas'] = $this->repository()->accounts();
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * @param  string  $id  el número del recaudo; vacío abre el último
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $repository = $this->repository();
        // Los informes de comprobantes abren los reflejar con ?consecutivo=.
        $requested = $id !== '' ? $id : (string) ($_GET['consecutivo'] ?? '');
        $number = $requested !== '' ? (int) $requested : $repository->latest();
        $collection = $repository->find($number);
        $data['botones'] = [
            'reflejar' => ['mostrar' => $collection !== null && $collection->status !== Recaudo::ANNULLED && $this->canReflect(), 'funcion' => 'reflejar(objDocumento.number)'],
            'buscar' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'ver/'.$number],
            'pdf' => ['mostrar' => $collection !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.static::BASE_URL.'buscar?documento='.$number],
        ];
        $data['consecutivo'] = $number;
        $this->render('ver', 'Ver', 2, $data);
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
            'letras' => convertir((float) $collection->total).' Pesos',
        ]);
    }

    /**
     * POST recaudo: vuelve a escribir su presupuesto y su comprobante.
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
            (new RecaudoRecorder(
                $connection,
                new LiquidacionTransferenciaCatalog(Database::connection()),
                new CuentaRecaudoCatalog(Database::connection(), static::ORIGIN),
                new LiquidacionRepository(Database::connection(), static::ORIGIN),
                $this->repository(),
                static::ORIGIN,
            ))->reflect(
                $number,
                WriteGuard::forUser(new PeriodoCerrado($connection), (string) ($_SESSION['cedulausu'] ?? '')),
                $this->audit(),
            );
        } catch (InvalidRecaudo|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El recaudo {$number} se reflejó con éxito."]);
    }

    /**
     * @param  string  $id  el número del recaudo
     */
    public function pdf(string $id = ''): void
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
        $data['reflejar'] = $this->canReflect();
        $data['editable'] = false;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $data['cargando'] = true;
        $this->view->getView($this, 'Tesoreria/Recaudos/RecaudoIngresosInternos/'.$view, $data, true);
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
        return (int) $this->validate($_POST, ['recaudo' => 'required|integer|min:0'])['recaudo'];
    }

    private function repository(): RecaudoRepository
    {
        return new RecaudoRepository(Database::connection(), static::ORIGIN);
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
