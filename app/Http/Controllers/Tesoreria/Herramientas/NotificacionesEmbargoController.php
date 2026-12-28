<?php

namespace App\Http\Controllers\Tesoreria\Herramientas;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Identity\Identity;
use App\Pdf\Issuer;
use App\Search\SearchInput;
use App\Storage;
use App\Storage\Branding;
use App\Storage\FileServer;
use App\Storage\StorageException;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\TerceroSearch;
use Modules\Tesoreria\Egreso\EgresoCatalog;
use Modules\Tesoreria\NotificacionEmbargo\ArchivoEmbargo;
use Modules\Tesoreria\NotificacionEmbargo\DatosEmbargo;
use Modules\Tesoreria\NotificacionEmbargo\Embargo;
use Modules\Tesoreria\NotificacionEmbargo\InvalidNotificacionEmbargo;
use Modules\Tesoreria\NotificacionEmbargo\NotificacionEmbargoRecorder;
use Modules\Tesoreria\NotificacionEmbargo\NotificacionEmbargoRepository;
use Modules\Tesoreria\NotificacionEmbargo\NotificacionEmbargoSearch;
use Modules\Tesoreria\NotificacionEmbargo\NotificacionEmbargoSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Tesorería > Herramientas > Notificación de Embargo: crear, buscar y ver (con
 * Editar, Levantar, Reactivar y el PDF del oficio). La lógica está en
 * Modules\Tesoreria\NotificacionEmbargo; aquí solo se lee la petición y se
 * responde. Guía: docs/es/tesoreria/notificacion-embargo.md.
 */
class NotificacionesEmbargoController extends Controller
{
    /** La opción del menú, que da los permisos. */
    private const string OPTION = 'tesoreria/herramientas/embargos/crear';

    private const string BASE_URL = '/tesoreria/herramientas/embargos/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/herramientas/embargos/crear');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * La abre el menú: quien solo puede consultar pasa a Buscar.
     */
    public function crear(): void
    {
        if (! checkPermiso('w', self::OPTION) && checkPermiso('r', self::OPTION)) {
            header('location: '.URL.self::BASE_URL.'buscar');
            die();
        }
        $this->requirePermission('w');

        $this->render('crear', 'Crear', 1, ['editable' => true, 'botones' => [
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'nuevo' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
            'buscar' => ['mostrar' => checkPermiso('r', self::OPTION), 'url' => URL.self::BASE_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
        ]]);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $this->render('buscar', 'Buscar', 3, ['botones' => [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ]]);
    }

    public function ver(string $consecutivo = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $consecutivo;
        $embargo = $this->repository()->find($number);
        $isActive = $embargo?->isActive() === true;
        $canSave = $isActive && checkPermiso('u', self::OPTION);
        $canChangeStatus = $embargo !== null && checkPermiso('d', self::OPTION);
        $this->render('ver', 'Ver', 2, [
            'consecutivo' => $number,
            'editable' => $canSave,
            'puede_reactivar' => $canChangeStatus && ! $isActive,
            'botones' => [
                'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
                'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
                'anular' => ['mostrar' => $canChangeStatus && $isActive, 'nombre' => 'Levantar', 'funcion' => 'cambiarEstado()'],
                'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
                'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$number],
                'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL."buscar?documento={$number}"],
            ],
        ]);
    }

    /**
     * El PDF del oficio, para verlo en el navegador. Lo envía esta pantalla y no
     * file.php, que se lo daría a cualquiera con sesión.
     */
    public function archivo(string $consecutivo = ''): void
    {
        $this->requirePermission('r');

        $embargo = $this->repository()->find((int) $consecutivo);
        $file = $embargo === null ? null : $this->files()->locate($embargo);
        try {
            if ($file === null) {
                throw StorageException::invalidPath($consecutivo, 'missing');
            }
            ['disk' => $disk, 'path' => $path] = $file;
            $headers = FileServer::headers(ArchivoEmbargo::displayName(basename($path)), $disk->mimeType($path), $disk->size($path), false);
            $stream = $disk->readStream($path);
        } catch (StorageException) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'No se encuentra el PDF de esta notificación.';
            die();
        }
        unset($headers['Accept-Ranges']);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        foreach ($headers as $name => $value) {
            header("{$name}: {$value}");
        }
        fpassthru($stream);
        die();
    }

    /**
     * POST keyword y person: los terceros de la ventana.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('r', json: true);

        $input = new SearchInput($_POST);
        $this->respond(['status' => true, ...(new TerceroSearch(Database::connection()))->find($input->text('keyword'), $input->text('person'))]);
    }

    /**
     * POST tercero: sus embargos activos y sus obligaciones por pagar.
     */
    public function getTercero(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, ...$this->thirdParty((new SearchInput($_POST))->text('tercero'))]);
    }

    /**
     * POST los datos (ver DatosEmbargo::fromInput()) y el PDF en archivo. Con
     * embargo y version cambia ese; sin embargo, registra uno.
     */
    public function guardar(): void
    {
        $input = new SearchInput($_POST);
        $number = $input->number('embargo');
        $this->requirePermission($number === null ? 'w' : 'u', json: true);

        $file = null;
        try {
            $data = DatosEmbargo::fromInput($_POST, $this->now()->format('Y-m-d'));
            $file = $this->files()->store($_FILES['archivo'] ?? null);
            if ($number === null) {
                $number = $this->recorder()->create($data, $file, (string) ($_SESSION['cedulausu'] ?? ''), $this->audit());
                $message = "La notificación {$number} se registró con éxito.";
            } else {
                $this->recorder()->update($number, $data, $file, $input->text('version'), $this->audit());
                $message = "La notificación {$number} se actualizó con éxito.";
            }
        } catch (Throwable $e) {
            $this->files()->discard($file);
            if (! $e instanceof InvalidNotificacionEmbargo) {
                throw $e;
            }
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => $message, 'consecutivo' => $number]);
    }

    /**
     * POST embargo, causa y version: lo levanta si está activo; si no, lo reactiva.
     */
    public function cambiarEstado(): void
    {
        $this->requirePermission('d', json: true);

        $input = new SearchInput($_POST);
        try {
            $embargo = $this->recorder()->changeStatus($this->number(), $input->text('causa'), $input->text('version'), $this->audit());
        } catch (InvalidNotificacionEmbargo $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => $embargo->isActive()
            ? 'El embargo se reactivó: vuelve a avisar al obligar y al pagar.'
            : 'El embargo se levantó: ya no avisa al obligar ni al pagar.']);
    }

    /**
     * POST los filtros (ver NotificacionEmbargoSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = NotificacionEmbargoSearch::fromInput($_POST);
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

        $search = NotificacionEmbargoSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $spreadsheet = NotificacionEmbargoSpreadsheet::build(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            $this->now()->format('d/m/Y H:i'),
            Branding::logoPath(),
        );
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.NotificacionEmbargoSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST embargo: la notificación, lo de su tercero y sus vecinas, para Ver.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $repository = $this->repository();
        $embargo = $repository->find($number);
        if ($embargo === null) {
            $this->respond(['status' => false, 'msg' => "La notificación {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'documento' => [
                ...$embargo->toArray(),
                'third_party_name' => $repository->thirdPartyName($embargo->thirdParty),
                'user' => $embargo->user === '' ? '' : (Identity::users()->manyByDocuments([$embargo->user])[$embargo->user]->displayName ?? $embargo->user),
                'is_file_found' => $this->files()->locate($embargo) !== null,
            ],
            'tercero' => $this->thirdParty($embargo->thirdParty),
            'letras' => '',
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * @return array{embargos: list<array<string, mixed>>, obligaciones: list<array<string, mixed>>}
     */
    private function thirdParty(string $document): array
    {
        return [
            'embargos' => array_map(static fn (Embargo $embargo): array => $embargo->toArray(), $this->repository()->activeOf($document)),
            'obligaciones' => $document === '' ? [] : (new EgresoCatalog(Database::connection()))->availableOrders(thirdParty: $document),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = 'Notificación de embargo';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['js'] = 'Tesoreria/Herramientas/notificaciones_embargo.js';
        $this->view->getView($this, 'Tesoreria/Herramientas/NotificacionesEmbargo/'.$view, $data, true);
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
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
            $this->now()->format('Y-m-d H:i:s'),
        );
    }

    private function number(): int
    {
        return (int) $this->validate($_POST, ['embargo' => 'required|integer|min:1'])['embargo'];
    }

    private function files(): ArchivoEmbargo
    {
        return new ArchivoEmbargo(Storage::private(), Storage::uploads());
    }

    private function recorder(): NotificacionEmbargoRecorder
    {
        return new NotificacionEmbargoRecorder(Database::mysqli());
    }

    private function repository(): NotificacionEmbargoRepository
    {
        return new NotificacionEmbargoRepository(Database::connection());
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
