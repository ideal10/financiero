<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Presupuesto;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Presupuesto\SeccionesPresupuestales\FiltrosSecciones;
use Modules\Presupuesto\SeccionesPresupuestales\InvalidSeccionPresupuestal;
use Modules\Presupuesto\SeccionesPresupuestales\SeccionesPresupuestalesRepository;
use Modules\Presupuesto\SeccionesPresupuestales\SeccionPresupuestal;
use Throwable;

/**
 * Parametrización > Presupuesto > Sección Presupuestal: buscar, crear y ver. La lógica
 * está en Modules\Presupuesto\SeccionesPresupuestales (ver
 * docs/es/presupuesto/secciones-presupuestales.md). Permisos: r para buscar y ver, w para
 * crear, u para editar.
 */
class SeccionesPresupuestalesController extends Controller
{
    /** La opción del menú, que lleva los permisos. */
    private const string OPTION = 'parametrizacion/presupuesto/secciones-presupuestales/buscar';

    private const string BASE = URL.'/parametrizacion/presupuesto/secciones-presupuestales';

    private const string SCRIPT = 'Parametrizacion/Presupuesto/secciones_presupuestales.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:parametrizacion/presupuesto/secciones-presupuestales/buscar');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePage('w');

        $this->page('Crear', 1, 'secciones-presupuestales-crear', [
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => self::BASE.'/buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/principal/modulo/parametrizacion'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => self::BASE.'/crear'],
            'atras' => ['mostrar' => true, 'url' => self::BASE.'/buscar'],
        ]);
    }

    public function buscar(): void
    {
        $this->requirePage('r');

        $this->page('Buscar', 3, 'secciones-presupuestales-buscar', [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => self::BASE.'/crear'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/principal/modulo/parametrizacion'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => self::BASE.'/buscar'],
        ]);
    }

    /** Un consecutivo que no existe abre la última, como la legacy. */
    public function ver(string $consecutivo = ''): void
    {
        $this->requirePage('r');

        $id = (int) $consecutivo;
        $repository = $this->repository();
        if ($repository->encontrar($id) === null) {
            $ultima = $repository->vecinos(PHP_INT_MAX)['anterior'];
            header('location: '.self::BASE.($ultima > 0 ? '/ver/'.$ultima : '/buscar'));
            die();
        }

        $editable = checkPermiso('u', self::OPTION);
        $this->page('Ver', 2, 'secciones-presupuestales-ver', [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => self::BASE.'/crear'],
            'guardar' => ['mostrar' => $editable, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => self::BASE.'/buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => self::BASE.'/ver/'.$id],
            'ventana' => ['mostrar' => true, 'url' => URL.'/principal/modulo/parametrizacion'],
            'atras' => ['mostrar' => true, 'url' => self::BASE.'/buscar'],
        ], ['consecutivo' => (string) $id, 'editable' => $editable]);
    }

    /** POST texto, tipo, estado, por_pagina y pagina. */
    public function getDataSearch(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'data' => $this->repository()->buscar(FiltrosSecciones::fromInput($_POST))]);
    }

    /** POST id: una sección con sus vecinas y dónde se usa. */
    public function getDataVer(): void
    {
        $this->requireAction('r');

        $id = (int) ($_POST['id'] ?? 0);
        $repository = $this->repository();
        $seccion = $repository->encontrar($id);
        if ($seccion === null) {
            $this->respond(['status' => false, 'msg' => 'La sección presupuestal no existe.']);
        }

        $this->respond(['status' => true, 'data' => [
            'seccion' => $seccion->toArray(),
            'vecinos' => $repository->vecinos($id),
            'usos' => $repository->usos($seccion),
        ]]);
    }

    /** POST los campos de SeccionPresupuestal::fromInput(). */
    public function save(): void
    {
        $this->requireAction('w');

        $this->store(fn (): array => [
            'msg' => 'Sección presupuestal creada.',
            'id' => $this->repository()->crear(SeccionPresupuestal::fromInput($_POST), $this->audit(), 'Secciones presupuestales: crear'),
        ]);
    }

    /** POST id y los campos de SeccionPresupuestal::fromInput(). */
    public function update(): void
    {
        $this->requireAction('u');

        $this->store(function (): array {
            $id = (int) ($_POST['id'] ?? 0);
            $guardado = $this->repository()->editar($id, SeccionPresupuestal::fromInput($_POST), $this->audit(), 'Secciones presupuestales: editar');

            return ['msg' => $guardado ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => $id];
        });
    }

    /**
     * @param  Closure(): array<string, mixed>  $action
     */
    private function store(Closure $action): never
    {
        try {
            $response = ['status' => true, ...$action()];
        } catch (InvalidSeccionPresupuestal $error) {
            $response = ['status' => false, 'msg' => $error->getMessage(), 'campo' => $error->campo];
        } catch (Throwable $error) {
            error_log('Secciones presupuestales: '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $response = ['status' => false, 'msg' => 'Ha ocurrido un error, inténtelo de nuevo.'];
        }

        $this->respond($response);
    }

    private function requirePage(string $permission): void
    {
        if (! checkPermiso($permission, self::OPTION)) {
            header('location: '.URL);
            die();
        }
    }

    private function requireAction(string $permission): void
    {
        if (! checkPermiso($permission, self::OPTION)) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $buttons
     * @param  array<string, mixed>  $extra
     */
    private function page(string $name, int $type, string $view, array $buttons, array $extra = []): void
    {
        $data = $extra + [
            'botones' => $buttons,
            'titulo_pagina' => 'Secciones presupuestales',
            'nombre_tipo_pagina' => $name,
            'tipo_pagina' => $type,
            'cargando' => true,
            'vue' => true,
            'js' => self::SCRIPT,
        ];
        $this->view->getView($this, 'Parametrizacion/Presupuesto/SeccionesPresupuestales/'.$view, $data, true);
    }

    private function repository(): SeccionesPresupuestalesRepository
    {
        return new SeccionesPresupuestalesRepository(Database::connection());
    }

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
