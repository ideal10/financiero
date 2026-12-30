<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion;

use App\Audit\AuditContext;
use App\Http\Controllers\Controller;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Throwable;

/**
 * Lo que comparten las pantallas de Parametrización (Planeación, Nómina): la
 * sesión, los permisos, la auditoría, las páginas de crear, ver y buscar y las
 * respuestas JSON. La lógica de cada una está en su módulo; el Vue común, en
 * assets/js/Parametrizacion/parametro_comun.js (Planeación) y Nomina/comun/.
 */
abstract class PantallaParametroController extends Controller
{
    /** La carpeta de las vistas y del Vue, dentro de Parametrizacion/. */
    protected const string CARPETA = '';

    /** La carpeta de la ruta. */
    protected const string RUTA = '';

    protected const string TITULO = '';

    /** La carpeta de las vistas y el comienzo de su nombre. */
    protected const string VISTAS = '';

    protected const string SCRIPT = '';

    /** El permiso que inactiva y reactiva; vacío si la pantalla no lo hace. */
    protected const string PERMISO_ESTADO = 'd';

    protected const string MODULO = URL.'/principal/modulo/parametrizacion';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.$this->opcion());
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePage('w');

        $this->page('Crear', 1, 'crear', [
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => $this->base().'/buscar'],
            'ventana' => ['mostrar' => true, 'url' => self::MODULO],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->base().'/crear'],
            'atras' => ['mostrar' => true, 'url' => $this->base().'/buscar'],
        ], ['editable' => true]);
    }

    public function buscar(): void
    {
        $this->requirePage('r');

        $this->page('Buscar', 3, 'buscar', [
            'nuevo' => ['mostrar' => $this->can('w'), 'url' => $this->base().'/crear'],
            'ventana' => ['mostrar' => true, 'url' => self::MODULO],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->base().'/buscar'],
        ], []);
    }

    /** Un consecutivo que no existe abre el último, como antes. */
    public function ver(string $consecutivo = ''): void
    {
        $this->requirePage('r');

        $id = (int) $consecutivo;
        if (! $this->existe($id)) {
            $ultimo = $this->vecinos(PHP_INT_MAX)['anterior'];
            header('location: '.$this->base().($ultimo > 0 ? '/ver/'.$ultimo : '/buscar'));
            die();
        }

        $editable = $this->can('u');
        $cambiaEstado = static::PERMISO_ESTADO !== '' && $this->can(static::PERMISO_ESTADO);
        $this->page('Ver', 2, 'ver', [
            'nuevo' => ['mostrar' => $this->can('w'), 'url' => $this->base().'/crear'],
            'guardar' => ['mostrar' => $editable, 'funcion' => 'save()'],
            'anular' => ['mostrar' => $cambiaEstado, 'nombre' => 'Inactivar', 'evento' => 'v-if="objGuardado.estado === \'S\'" @click', 'funcion' => 'cambiarEstado(intId, objGuardado.estado)'],
            'estado' => ['mostrar' => $cambiaEstado, 'nombre' => 'Reactivar', 'evento' => 'v-if="objGuardado.estado === \'N\'" @click', 'funcion' => 'cambiarEstado(intId, objGuardado.estado)'],
            'buscar' => ['mostrar' => true, 'url' => $this->base().'/buscar'],
            'ventana' => ['mostrar' => true, 'url' => self::MODULO],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->base().'/ver/'.$id],
            'atras' => ['mostrar' => true, 'url' => $this->base().'/buscar'],
        ], ['consecutivo' => (string) $id, 'editable' => $editable]);
    }

    /** La opción del menú que lleva los permisos: la de buscar, salvo en la pantalla que no busca. */
    protected function opcion(): string
    {
        return static::RUTA.'/buscar';
    }

    abstract protected function existe(int $id): bool;

    /**
     * @return array{anterior: int, siguiente: int}
     */
    abstract protected function vecinos(int $id): array;

    /**
     * Guarda y responde: el campo de un dato no válido va con su mensaje, para
     * mostrarlo junto a él.
     *
     * @param  Closure(): array<string, mixed>  $accion
     */
    protected function store(Closure $accion): never
    {
        try {
            $respuesta = ['status' => true, ...$accion()];
        } catch (Throwable $error) {
            if ($error instanceof RuntimeException && isset($error->campo)) {
                $respuesta = ['status' => false, 'msg' => $error->getMessage(), 'campo' => $error->campo];
            } else {
                error_log(static::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
                $respuesta = ['status' => false, 'msg' => 'Ha ocurrido un error, inténtelo de nuevo.'];
            }
        }

        $this->respond($respuesta);
    }

    protected function id(): int
    {
        return is_scalar($_POST['id'] ?? null) ? (int) $_POST['id'] : 0;
    }

    protected function texto(string $campo): string
    {
        return is_scalar($_POST[$campo] ?? null) ? trim((string) $_POST[$campo]) : '';
    }

    protected function can(string $permission): bool
    {
        return (bool) checkPermiso($permission, $this->opcion());
    }

    protected function requireAction(string $permission): void
    {
        if (! $this->can($permission)) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
    }

    protected function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][$this->opcion()] ?? [];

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
    protected function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }

    protected function base(): string
    {
        return URL.'/'.static::RUTA;
    }

    protected function requirePage(string $permission): void
    {
        if (! $this->can($permission)) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $buttons
     * @param  array<string, mixed>  $extra
     */
    protected function page(string $name, int $type, string $view, array $buttons, array $extra): void
    {
        $data = $extra + [
            'botones' => $buttons,
            'titulo_pagina' => static::TITULO,
            'nombre_tipo_pagina' => $name,
            'tipo_pagina' => $type,
            'modulo' => 'para',
            'cargando' => true,
            'vue' => true,
            'js' => 'Parametrizacion/'.static::CARPETA.'/'.static::SCRIPT,
        ];
        $this->view->getView($this, 'Parametrizacion/'.static::CARPETA.'/'.static::VISTAS.'-'.$view, $data, true);
    }
}
