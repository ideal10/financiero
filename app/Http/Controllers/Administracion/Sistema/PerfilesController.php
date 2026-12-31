<?php

namespace App\Http\Controllers\Administracion\Sistema;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Administracion\InvalidFormulario;
use Modules\Administracion\Perfil\AlcancePendiente;
use Modules\Administracion\Perfil\DestinoUsuarios;
use Modules\Administracion\Perfil\PerfilForm;
use Modules\Administracion\Perfil\PerfilRecorder;
use Modules\Administracion\Perfil\UsuariosPendientes;
use Modules\Administracion\Permiso\AlcancePermisos;
use Modules\Administracion\Permiso\PermisoCatalog;
use Modules\Administracion\Permiso\PermisosPerfil;
use Modules\Administracion\Usuario\UsuarioRepository;

/**
 * Administración > Sistema > Perfiles: los perfiles y lo que permite cada
 * uno. La lógica está en Modules\Administracion\Perfil y
 * Modules\Administracion\Permiso; ver docs/es/administracion/perfiles.md.
 */
class PerfilesController extends Controller
{
    use PantallaSistema;

    private const string OPTION = 'administracion/sistema/perfiles/buscar';

    private const string BASE_URL = '/administracion/sistema/perfiles/';

    /** La opción que da permiso de eliminar, inactivar o trasladar a los usuarios del perfil. */
    private const string USERS_OPTION = 'administracion/sistema/usuarios/buscar';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPTION);
        if (! isset($_SESSION['login'])) {
            header('Location: '.URL);
            die();
        }
    }

    public function buscar(): void
    {
        $this->requirePermission('r', json: false);

        $this->page('Buscar perfiles', 'Perfiles/buscar.js', $this->toolbar()->link('new', 'crear', $this->can('w'))->action('duplicate')->link('back', '../../../inicio'), ['modifica' => $this->can('u'), 'elimina' => $this->can('d')]);
    }

    public function crear(): void
    {
        $this->requirePermission('w', json: false);

        $this->page('Crear perfil', 'Perfiles/formulario.js', $this->toolbar()->action('save')->link('search', 'buscar', $this->can('r'))->action('duplicate')->link('back', 'buscar'), ['id' => 0]);
    }

    public function ver(string $id = ''): void
    {
        $this->requirePermission('r', json: false);

        $this->page('Ver perfil', 'Perfiles/formulario.js', $this->toolbar()
            ->link('new', 'crear', $this->can('w'))
            ->action('save', $this->can('u'))
            ->link('search', 'buscar')
            ->action('delete', $this->can('d'))
            ->action('duplicate')
            ->link('back', 'buscar?id='.(int) $id), [
                'id' => (int) $id,
                'asigna' => checkPermiso('r', self::USERS_OPTION) && $this->obstacle(DestinoUsuarios::MOVE) === '',
                'retira' => checkPermiso('r', self::USERS_OPTION) && ($this->obstacle(DestinoUsuarios::MOVE) === '' || $this->obstacle(DestinoUsuarios::DELETE) === ''),
                'crea' => (bool) checkPermiso('w', self::USERS_OPTION),
            ]);
    }

    /**
     * POST: todos los perfiles; la pantalla los filtra.
     */
    public function busqueda(): void
    {
        $this->requirePermission('r');

        $this->respond(['status' => true, 'data' => $this->profiles()->all()]);
    }

    /**
     * POST id (0 para uno nuevo): sus datos, sus permisos y sus usuarios.
     */
    public function datos(): void
    {
        $id = (int) self::input('id');
        $this->requirePermission($id === 0 ? 'w' : 'r');

        $db = Database::connection();
        $catalog = new PermisoCatalog($db);
        $profile = $id === 0 ? new PerfilForm('', '', true) : $this->profiles()->find($id);
        if ($profile === null) {
            $this->respond(['status' => false, 'msg' => PerfilRecorder::NOT_FOUND]);
        }
        $this->respond([
            'status' => true,
            'perfil' => ['nombre' => $profile->name, 'descripcion' => $profile->description, 'estado' => $profile->active ? '1' : '2'],
            'opciones' => $catalog->tree(),
            'permisos' => self::permissionLetters((new PermisosPerfil($db, $catalog, $id))->ofProfile()),
            'usuarios' => $id === 0 ? [] : $this->profiles()->affectedUsers($id),
            ...($id === 0 ? [] : $this->profiles()->neighbors($id)),
        ]);
    }

    /**
     * POST id: a quiénes afecta eliminarlo o inactivarlo, y qué se puede hacer
     * con ellos. Con usuario, solo lo de ese.
     */
    public function usuarios(): void
    {
        $this->requirePermission('r');
        $id = (int) self::input('id');
        $profile = $this->profiles()->find($id);
        if ($profile === null) {
            $this->respond(['status' => false, 'msg' => PerfilRecorder::NOT_FOUND]);
        }
        $this->respond(['status' => true, 'nombre' => $profile->name, ...$this->affected($id, (int) self::input('usuario') ?: null)]);
    }

    /**
     * POST id, usuario y perfil_anterior, el que tenía el usuario al confirmar:
     * le asigna este perfil y responde cómo quedan los usuarios. Con traslado=1
     * se pidió desde el perfil anterior.
     */
    public function asignar(): void
    {
        $this->requirePermission('r');
        if ($this->obstacle(DestinoUsuarios::MOVE) !== '') {
            $this->respond(['status' => false, 'msg' => $this->obstacle(DestinoUsuarios::MOVE)]);
        }
        $id = (int) self::input('id');
        $audit = $this->auditContext();

        $this->attempt(fn () => (new PerfilRecorder(Database::connection(), $this->profiles(), $this->accounts()))
            ->addUser($id, (int) self::input('usuario'), (int) self::input('perfil_anterior'), $audit, self::input('traslado') === '1'));
        $this->refreshSession((int) $_SESSION['id']);
        $this->respond(['status' => true, 'msg' => self::input('traslado') === '1' ? 'Usuario trasladado.' : 'Usuario agregado al perfil.', 'usuarios' => $this->profiles()->affectedUsers($id)]);
    }

    /**
     * POST id (0 lo crea), nombre, descripcion, estado, permisos y, si ya se
     * preguntó, alcance y usuarios ("2,7"), y los de destination(). Si los
     * permisos cambian y no se ha dicho a quién se le aplican, no guarda:
     * responde `alcance` con los usuarios. Si se inactiva con usuarios activos,
     * tampoco: responde `pendientes`.
     */
    public function guardar(): void
    {
        $id = (int) self::input('id');
        $this->requirePermission($id === 0 ? 'w' : 'u');
        $audit = $this->auditContext();
        $recorder = new PerfilRecorder(Database::connection(), $this->profiles(), $this->accounts());

        $this->attempt(function () use (&$id, $audit, $recorder): void {
            $form = PerfilForm::fromInput(array_map(static fn (mixed $value): string => is_scalar($value) ? (string) strClean((string) $value) : '', $_POST));
            if ($id === 0) {
                $id = $recorder->create($form, self::changedPermissions(), $audit);

                return;
            }
            try {
                $recorder->update($id, $form, self::changedPermissions(), AlcancePermisos::fromInput(self::input('alcance'), self::idsOf('usuarios')), $audit, $this->destination());
            } catch (AlcancePendiente $pending) {
                $this->respond(['status' => false, 'msg' => $pending->getMessage(), 'alcance' => ['usuarios' => $pending->users, 'cambios' => $pending->changes]]);
            } catch (UsuariosPendientes $pending) {
                $this->respond(['status' => false, 'msg' => $pending->getMessage(), 'pendientes' => $this->affected($id)]);
            }
        });
        $this->refreshSession((int) $_SESSION['id']);
        $this->respond(['status' => true, 'msg' => 'Perfil guardado.', 'id' => $id]);
    }

    /**
     * POST id y, si tiene usuarios, los de destination(). Sin ellos no elimina
     * nada: responde `pendientes`.
     */
    public function eliminar(): void
    {
        $this->requirePermission('d');
        $id = (int) self::input('id');
        $audit = $this->auditContext();

        $this->attempt(function () use ($id, $audit): void {
            try {
                (new PerfilRecorder(Database::connection(), $this->profiles(), $this->accounts()))->delete($id, $audit, $this->destination());
            } catch (UsuariosPendientes $pending) {
                $this->respond(['status' => false, 'msg' => $pending->getMessage(), 'pendientes' => $this->affected($id)]);
            }
        });
        $this->refreshSession((int) $_SESSION['id']);
        $this->respond(['status' => true, 'msg' => 'Perfil eliminado.']);
    }

    /**
     * POST destino (eliminar, inactivar o trasladar), perfil_destino y
     * usuarios_destino, los que se mostraron al confirmar.
     *
     * @throws InvalidFormulario
     */
    private function destination(): ?DestinoUsuarios
    {
        $destination = DestinoUsuarios::fromInput(self::input('destino'), (int) self::input('perfil_destino'), self::idsOf('usuarios_destino'));
        if ($destination !== null && $this->obstacle($destination->action) !== '') {
            throw new InvalidFormulario($this->obstacle($destination->action));
        }

        return $destination;
    }

    /**
     * Cambiar a los usuarios desde su perfil pide lo mismo que cambiarlos en Usuarios.
     *
     * @return string por qué no puede, o ''
     */
    private function obstacle(string $action): string
    {
        return checkPermiso($action === DestinoUsuarios::DELETE ? 'd' : 'u', self::USERS_OPTION) ? '' : "No tiene permiso en Usuarios para {$action} usuarios.";
    }

    /**
     * @return array{bloqueo: string, usuarios: list<array<string, mixed>>, destinos: list<array{value: string, label: string}>, impedimentos: array<string, string>}
     */
    private function affected(int $id, ?int $userId = null): array
    {
        $today = self::now()->format('Y-m-d');
        $details = new UsuarioRepository(Database::connection(), $this->accounts());
        $users = array_map(static fn (array $user): array => [
            ...$user, 'firmas' => count(array_filter($details->signatures($user['id'], $today), static fn (array $signature): bool => $signature['vigente'])),
        ], array_values(array_filter($this->profiles()->affectedUsers($id), static fn (array $user): bool => $userId === null || $user['id'] === $userId)));
        $isOwn = in_array((int) $_SESSION['id'], array_column($users, 'id'), true);
        $obstacles = [];
        foreach ([DestinoUsuarios::DELETE, DestinoUsuarios::DEACTIVATE, DestinoUsuarios::MOVE] as $action) {
            $obstacles[$action] = $this->obstacle($action) ?: ($isOwn && $action !== DestinoUsuarios::MOVE ? "No puede {$action} su propio usuario, que tiene este perfil." : '');
        }

        return [
            'bloqueo' => $this->profiles()->isOfMainAdmin($id) ? PerfilRecorder::OF_MAIN_ADMIN : '',
            'usuarios' => $users,
            'destinos' => array_values(array_filter($this->profileOptions(), static fn (array $option): bool => $option['activo'] && $option['value'] !== (string) $id)),
            'impedimentos' => $obstacles,
        ];
    }
}
