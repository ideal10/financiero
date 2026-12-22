<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Presupuesto;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Presupuesto\Dependencias\Dependencia;
use Modules\Presupuesto\Dependencias\DependenciasRepository;
use Modules\Presupuesto\Dependencias\FiltrosDependencias;
use Modules\Presupuesto\Dependencias\InvalidDependencia;
use Throwable;

/**
 * Parametrización > Presupuesto > Dependencias: buscar, crear y ver. La lógica
 * está en Modules\Presupuesto\Dependencias (ver
 * docs/es/presupuesto/dependencias.md). Permisos: r para buscar y ver, w para
 * crear, u para editar.
 */
class DependenciasController extends Controller
{
    /** La opción del menú, que lleva los permisos. */
    private const string OPTION = 'parametrizacion/presupuesto/dependencias/buscar';

    private const string BASE = URL.'/parametrizacion/presupuesto/dependencias';

    private const string SCRIPT = 'Parametrizacion/Presupuesto/dependencias.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:parametrizacion/presupuesto/dependencias/buscar');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePage('w');

        $this->page('Crear', 1, 'dependencias-crear', [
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

        $this->page('Buscar', 3, 'dependencias-buscar', [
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
        $this->page('Ver', 2, 'dependencias-ver', [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => self::BASE.'/crear'],
            'guardar' => ['mostrar' => $editable, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => self::BASE.'/buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => self::BASE.'/ver/'.$id],
            'ventana' => ['mostrar' => true, 'url' => URL.'/principal/modulo/parametrizacion'],
            'atras' => ['mostrar' => true, 'url' => self::BASE.'/buscar'],
        ], ['consecutivo' => (string) $id, 'editable' => $editable]);
    }

    /** POST: las listas de Crear y de los filtros de Buscar. */
    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'data' => $this->repository()->listas()]);
    }

    /** POST texto, seccion, vigencia, estado, por_pagina y pagina. */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'data' => $this->repository()->buscar(FiltrosDependencias::fromInput($_POST))]);
    }

    /** POST id: una dependencia con sus listas, sus vecinas y en qué se usa. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $id = (int) ($_POST['id'] ?? 0);
        $repository = $this->repository();
        $dependencia = $repository->encontrar($id);
        if ($dependencia === null) {
            $this->respond(['status' => false, 'msg' => 'La dependencia no existe.']);
        }

        $this->respond(['status' => true, 'data' => [
            'dependencia' => $dependencia->toArray(),
            'listas' => $repository->listas($dependencia),
            'vecinos' => $repository->vecinos($id),
            'movimientos' => $repository->movimientos($dependencia),
        ]]);
    }

    /** POST id (0 para crear) y los campos de Dependencia::fromInput(). */
    public function guardar(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->requireAction($id === 0 ? 'w' : 'u');

        try {
            $dependencia = Dependencia::fromInput($_POST);
            if ($id === 0) {
                $nuevo = $this->repository()->crear($dependencia, $this->audit(), 'Dependencias: crear');
                $this->respond(['status' => true, 'msg' => 'Dependencia creada.', 'id' => $nuevo]);
            }
            $guardado = $this->repository()->editar($id, $dependencia, $this->audit(), 'Dependencias: editar');
        } catch (InvalidDependencia $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'campo' => $error->campo]);
        } catch (Throwable $error) {
            error_log('Dependencias: '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $this->respond(['status' => false, 'msg' => 'Ha ocurrido un error, inténtelo de nuevo.']);
        }

        $this->respond(['status' => true, 'msg' => $guardado ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => $id]);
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
            'titulo_pagina' => 'Dependencias',
            'nombre_tipo_pagina' => $name,
            'tipo_pagina' => $type,
            'cargando' => true,
            'vue' => true,
            'js' => self::SCRIPT,
        ];
        $this->view->getView($this, 'Parametrizacion/Presupuesto/Dependencias/'.$view, $data, true);
    }

    private function repository(): DependenciasRepository
    {
        return new DependenciasRepository(Database::connection());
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
