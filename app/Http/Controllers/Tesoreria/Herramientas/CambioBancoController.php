<?php

namespace App\Http\Controllers\Tesoreria\Herramientas;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Identity\Identity;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\CambioBanco\CambioBancoRecorder;
use Modules\Tesoreria\CambioBanco\CambioBancoSpreadsheet;
use Modules\Tesoreria\CambioBanco\CambioRegistrado;
use Modules\Tesoreria\CambioBanco\DocumentoBancoRepository;
use Modules\Tesoreria\CambioBanco\DocumentoBancoSearch;
use Modules\Tesoreria\CambioBanco\HistorialRepository;
use Modules\Tesoreria\CambioBanco\HistorialSearch;
use Modules\Tesoreria\CambioBanco\InvalidCambioBanco;
use Modules\Tesoreria\CambioBanco\SolicitudCambio;
use Modules\Tesoreria\CambioBanco\TipoDocumento;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Tesoreria\Egreso\ChequesEgreso;
use Modules\Tesoreria\Egreso\EgresoCatalog;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Tesorería > Herramientas > Cambio de Banco: el menú de documentos, buscar y
 * cambiar el banco de cada uno, y el historial de todos. El tipo de documento
 * llega en la ruta. La lógica está en Modules\Tesoreria\CambioBanco; aquí solo
 * se lee la petición y se responde. Ver docs/es/tesoreria/cambio-banco.md.
 */
class CambioBancoController extends Controller
{
    /** La opción de menú de la que toma los permisos. */
    private const string OPTION = 'tesoreria/cambio-banco/menu';

    private const string BASE_URL = '/tesoreria/cambio-banco/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/cambio-banco/menu');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function menu(): void
    {
        $this->requirePermission('r');

        $this->render('menu', 'Cambio de banco', 'Menú', 0, ['botones' => [
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'menu'],
        ]]);
    }

    public function buscar(string $tipo): void
    {
        $this->requirePermission('r');

        $type = $this->type($tipo);
        $base = URL.self::BASE_URL.$type->value;
        $this->render('buscar', 'Cambio de banco: '.mb_strtolower($type->ficha()->plural), 'Buscar', 3, [
            'documento' => $type,
            'cuentas' => $this->documents()->accountOptions(),
            'botones' => [
                'buscar' => ['mostrar' => true, 'url' => $base.'/buscar'],
                'duplicar_ventana' => ['mostrar' => true, 'url' => $base.'/buscar'],
                'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
                'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'menu'],
            ],
        ]);
    }

    public function ver(string $tipo, string $numero): void
    {
        $this->requirePermission('r');

        $type = $this->type($tipo);
        $number = (int) $numero;
        $document = $this->documents()->find($type, $number);
        $lockReason = $document === null ? '' : $this->recorder()->lockReason($document, $this->guard());
        $canSave = $document !== null && $lockReason === '' && checkPermiso('u', self::OPTION);
        $base = URL.self::BASE_URL.$type->value;
        $this->render('ver', 'Cambio de banco', 'Ver', 2, [
            'documento' => $type,
            'consecutivo' => $number,
            'editable' => $canSave,
            'motivo_consulta' => $lockReason,
            'botones' => [
                'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
                'buscar' => ['mostrar' => true, 'url' => $base.'/buscar'],
                'duplicar_ventana' => ['mostrar' => true, 'url' => $base.'/ver/'.$number],
                'atras' => ['mostrar' => true, 'url' => $base."/buscar?documento={$number}"],
            ],
        ]);
    }

    public function historial(): void
    {
        $this->requirePermission('r');

        $this->render('historial', 'Historial de cambios de banco', 'Buscar', 3, ['botones' => [
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'historial'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'historial'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'menu'],
        ]]);
    }

    /**
     * POST los filtros (ver DocumentoBancoSearch::fromInput()): una página.
     */
    public function getBusqueda(string $tipo): void
    {
        $this->requirePermission('r', json: true);

        $type = $this->type($tipo);
        $search = DocumentoBancoSearch::fromInput($_POST);
        $documents = $this->documents();
        $found = $documents->search($type, $search);
        $this->respond([
            'status' => true,
            'data' => $found['rows'],
            'total' => $found['total'],
            'estados' => $documents->statusTotals($type, $search),
            'paginas' => $this->pages($found['total'], $search->perPage),
        ]);
    }

    /**
     * POST los filtros de la última búsqueda: todos los documentos, en Excel.
     */
    public function excel(string $tipo): void
    {
        $this->requirePermission('r');

        $type = $this->type($tipo);
        $search = DocumentoBancoSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $this->download(CambioBancoSpreadsheet::documents(
            Issuer::current(Database::mysqli()),
            $type,
            $search,
            $this->documents()->search($type, $search)['rows'],
            $this->now()->format('d/m/Y H:i'),
            Branding::logoPath(),
        ), CambioBancoSpreadsheet::documentsFile($type));
    }

    /**
     * POST los filtros (ver HistorialSearch::fromInput()): una página.
     */
    public function getHistorial(): void
    {
        $this->requirePermission('r', json: true);

        $search = HistorialSearch::fromInput($_POST);
        $found = $this->history()->search($search);
        $this->respond([
            'status' => true,
            'data' => array_map(static fn (CambioRegistrado $change): array => $change->toArray(), $found['rows']),
            'total' => $found['total'],
            'estados' => (object) [],
            'paginas' => $this->pages($found['total'], $search->perPage),
        ]);
    }

    /**
     * POST los filtros de la última búsqueda: todos los cambios, en Excel.
     */
    public function excelHistorial(): void
    {
        $this->requirePermission('r');

        $search = HistorialSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $this->download(CambioBancoSpreadsheet::history(
            Issuer::current(Database::mysqli()),
            $search,
            $this->history()->search($search)['rows'],
            $this->now()->format('d/m/Y H:i'),
            Branding::logoPath(),
        ), CambioBancoSpreadsheet::HISTORY_FILE);
    }

    /**
     * POST documento.
     */
    public function getDatos(string $tipo): void
    {
        $this->requirePermission('r', json: true);

        $type = $this->type($tipo);
        $number = $this->number();
        $documents = $this->documents();
        $document = $documents->find($type, $number);
        if ($document === null) {
            $this->respond(['status' => false, 'msg' => "No existe {$type->ficha()->article} {$number}."]);
        }

        $this->respond([
            'status' => true,
            'documento' => [
                ...$document->toArray(),
                'balance' => (new SaldoContable(Database::connection()))->of([$document->account])[$document->account] ?? 0.0,
            ],
            'letras' => '',
            'vecinos' => $documents->neighbors($type, $number),
        ]);
    }

    /**
     * POST documento y, en los pagos, forma: las cuentas a las que puede pasar.
     */
    public function getCuentas(string $tipo): void
    {
        $this->requirePermission('r', json: true);

        $type = $this->type($tipo);
        $document = $this->documents()->find($type, $this->number());
        $method = is_string($_POST['forma'] ?? null) && isset(SolicitudCambio::METHODS[$_POST['forma']]) ? $_POST['forma'] : SolicitudCambio::TRANSFER;
        $this->respond(['status' => true, 'cuentas' => $document === null ? [] : $this->documents()->accountsFor($document, $method)]);
    }

    /**
     * POST documento, cuenta, causa, version y, en los pagos, forma y referencia.
     */
    public function guardar(string $tipo): void
    {
        $this->requirePermission('u', json: true);

        $type = $this->type($tipo);
        $this->number();
        try {
            $remaining = $this->recorder()->record($type, SolicitudCambio::fromInput($_POST, $type->ficha()->isPayment), $this->guard(), $this->audit());
        } catch (InvalidCambioBanco $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se cambió el banco. '.match ($remaining) {
            0 => 'Ya no le quedan cambios.',
            1 => 'Le queda 1 cambio.',
            default => "Le quedan {$remaining} cambios.",
        }]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $title, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = $title;
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['cargando'] = true;
        $data['vue'] = true;
        $data['js'] = 'Tesoreria/Herramientas/cambio_banco.js';
        $this->view->getView($this, 'Tesoreria/Herramientas/CambioBanco/'.$view, $data, true);
    }

    /** La ruta solo deja pasar los tipos que existen, en mayúsculas o minúsculas (routes/tesoreria.php). */
    private function type(string $slug): TipoDocumento
    {
        return TipoDocumento::from(strtolower($slug));
    }

    private function number(): int
    {
        return (int) $this->validate($_POST, ['documento' => 'required|integer|min:1'])['documento'];
    }

    private function pages(int $total, ?int $perPage): int
    {
        return $perPage === null ? 1 : max(1, (int) ceil($total / $perPage));
    }

    private function history(): HistorialRepository
    {
        return new HistorialRepository(Database::connection(), Identity::users());
    }

    private function documents(): DocumentoBancoRepository
    {
        return new DocumentoBancoRepository(Database::connection(), $this->history());
    }

    private function recorder(): CambioBancoRecorder
    {
        return new CambioBancoRecorder(
            Database::mysqli(),
            $this->documents(),
            new ChequesEgreso(Database::mysqli(), new EgresoCatalog(Database::connection())),
            new SaldoContable(Database::connection()),
        );
    }

    private function guard(): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado(Database::mysqli()), (string) ($_SESSION['cedulausu'] ?? ''));
    }

    /**
     * Quién hace el cambio, desde dónde y cuándo, bajo la opción de esta pantalla.
     */
    private function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            $this->now()->format('Y-m-d H:i:s'),
        );
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    private function download(Spreadsheet $spreadsheet, string $fileName): never
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$fileName.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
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
