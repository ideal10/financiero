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
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Tesoreria\DocumentoFirmado;
use Modules\Tesoreria\PagoTerceros\InvalidPagoTerceros;
use Modules\Tesoreria\PagoTerceros\PagoTercerosCatalog;
use Modules\Tesoreria\PagoTerceros\PagoTercerosLiquidacion;
use Modules\Tesoreria\PagoTerceros\PagoTercerosPdf;
use Modules\Tesoreria\PagoTerceros\PagoTercerosRecorder;
use Modules\Tesoreria\PagoTerceros\PagoTercerosRepository;
use Modules\Tesoreria\PagoTerceros\PagoTercerosSearch;

/**
 * Contabilidad > Herramientas > Reflejar documentos > Pago recaudo terceros:
 * lista los pagos y vuelve a escribir el comprobante de uno, desde lo guardado.
 * Usa las vistas y el script de la pantalla de Tesorería
 * (PagoTercerosController). La lógica está en Modules\Tesoreria\PagoTerceros.
 */
class ReflejarPagoTercerosController extends Controller
{
    private const string BASE_URL = '/contabilidad/herramientas/pago-recaudo-terceros/';

    /** Las opciones que dan los permisos: el menú de reflejar, o el viejo. */
    private const array OPTIONS = ['contabilidad/herramientas/reflejar/menu', 'cont-reflejardocsccpet'];

    private const string MENU_URL = '/contabilidad/herramientas/reflejar/menu';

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

        $this->render('buscar', 'Buscar', 3, ['cuentas' => $this->repository()->accounts(), 'pagados' => $this->repository()->paidConcepts(), 'botones' => [
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'atras' => ['mostrar' => true, 'url' => URL.self::MENU_URL],
        ]]);
    }

    /**
     * @param  string  $id  el número del pago; vacío abre el último
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $repository = $this->repository();
        // Los informes de comprobantes abren los reflejar con ?consecutivo=.
        $requested = $id !== '' ? $id : (string) ($_GET['consecutivo'] ?? '');
        $number = $requested !== '' ? (int) $requested : $repository->latest();
        $payment = $repository->find($number);
        $this->render('ver', 'Ver', 2, ['consecutivo' => $number, 'periodo_abierto' => true, 'botones' => [
            'reflejar' => ['mostrar' => $payment !== null && $payment->isActive() && $this->canReflect(), 'funcion' => 'reflejar(objDocumento.number)'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$number],
            'pdf' => ['mostrar' => $payment !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar?documento='.$number],
        ]]);
    }

    /**
     * POST los filtros (ver PagoTercerosSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = PagoTercerosSearch::fromInput($_POST);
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
     * POST pago: el guardado y sus vecinos, para Ver.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $repository = $this->repository();
        $payment = $repository->find($number);
        if ($payment === null) {
            $this->respond(['status' => false, 'msg' => "El pago {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'documento' => $payment->toArray(),
            'letras' => $this->inWords($payment->value),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST pago.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $payment = $this->repository()->find($this->number());
        if ($payment === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new PagoTercerosPdf(
            Issuer::current(Database::mysqli()),
            $payment,
            $this->inWords($payment->value),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'assets/img/anulado.png',
            signatories: (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::PagoTerceros, $payment->number, $payment->date),
        ))->render()->Output('pago_recaudo_terceros_'.$payment->number.'.pdf', 'I');
        die();
    }

    /**
     * POST pago: vuelve a escribir su comprobante.
     */
    public function reflejar(): void
    {
        $this->requirePermission('r', json: true);
        if (! $this->canReflect()) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
        $number = $this->number();
        $payment = $this->repository()->find($number);
        if ($payment === null) {
            $this->respond(['status' => false, 'msg' => "El pago {$number} no existe."]);
        }

        $connection = Database::mysqli();
        try {
            (new PagoTercerosRecorder($connection, $this->catalog(), new SaldoContable(Database::connection())))->reflect(
                $payment,
                WriteGuard::forUser(new PeriodoCerrado($connection), (string) ($_SESSION['cedulausu'] ?? '')),
                $this->audit(),
            );
        } catch (InvalidPagoTerceros|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El pago {$number} se reflejó con éxito."]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = 'Reflejar pago de recaudo a terceros';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['reflejar'] = $this->canReflect();
        $data['editable'] = false;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['js'] = 'Tesoreria/Pagos/pago_terceros.js';
        $this->view->getView($this, 'Tesoreria/Pagos/PagoTerceros/'.$view, $data, true);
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
        return (int) $this->validate($_POST, ['pago' => 'required|integer|min:1'])['pago'];
    }

    private function catalog(): PagoTercerosCatalog
    {
        return new PagoTercerosCatalog(Database::mysqli());
    }

    private function repository(): PagoTercerosRepository
    {
        $connection = Database::mysqli();
        $catalog = $this->catalog();

        return new PagoTercerosRepository(Database::connection(), new LegacyNames($connection), $catalog, new PagoTercerosLiquidacion($connection, $catalog));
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
