<?php

namespace App\Http\Controllers\Administracion\Sistema;

use App\Database;
use App\Http\Controllers\Controller;
use App\Identity\User;
use App\Storage;
use Modules\Administracion\InvalidFormulario;
use Modules\Administracion\Permiso\PermisoCatalog;
use Modules\Administracion\Permiso\PermisosPerfil;
use Modules\Administracion\Usuario\UltimoIngreso;
use Modules\Administracion\Usuario\UsuarioForm;
use Modules\Administracion\Usuario\UsuarioRecorder;
use Modules\Administracion\Usuario\UsuarioRepository;
use Modules\Administracion\Usuario\VigenciaUsuario;

/**
 * Administración > Sistema > Usuarios, y Mi perfil, que abre cada uno desde
 * su menú. La lógica está en Modules\Administracion\Usuario y
 * Modules\Administracion\Permiso; ver docs/es/administracion/usuarios.md.
 */
class UsuariosController extends Controller
{
    use PantallaSistema;

    private const string OPTION = 'administracion/sistema/usuarios/buscar';

    private const string BASE_URL = '/administracion/sistema/usuarios/';

    private const string AUDIT_OPTION = 'administracion/reportes/auditoria';

    /** @var array<string, string> tipo de imagen => extensión */
    private const array PHOTO_TYPES = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif'];

    private const string PHOTO_TOO_LARGE = 'La foto pesa más de lo que admite el servidor: use una más liviana.';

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

    /**
     * GET perfil (opcional): empieza con los usuarios de ese perfil.
     */
    public function buscar(): void
    {
        $this->requirePermission('r', json: false);

        $this->page(
            'Buscar usuarios',
            'Usuarios/buscar.js',
            $this->toolbar()->link('new', 'crear', $this->can('w'))->action('duplicate')->link('back', '../../../inicio'),
            ['perfiles' => $this->profileOptions(), 'perfil' => (string) ((int) ($_GET['perfil'] ?? 0) ?: ''), 'modifica' => $this->can('u'), 'elimina' => $this->can('d')],
        );
    }

    /**
     * GET perfil (opcional): empieza con ese perfil, desde el que se agrega el usuario.
     */
    public function crear(): void
    {
        $this->requirePermission('w', json: false);

        $this->page('Crear usuario', 'Usuarios/formulario.js', $this->toolbar()->action('save')->link('search', 'buscar', $this->can('r'))->action('duplicate')->link('back', 'buscar'), [
            'id' => 0, 'perfiles' => $this->profileOptions(), 'perfil' => (string) ((int) ($_GET['perfil'] ?? 0) ?: ''),
        ]);
    }

    public function ver(string $id = ''): void
    {
        $this->requirePermission('r', json: false);

        $this->page('Ver usuario', 'Usuarios/formulario.js', $this->toolbar()
            ->link('new', 'crear', $this->can('w'))
            ->action('save', $this->can('u'))
            ->link('search', 'buscar')
            ->action('delete', $this->can('d'))
            ->action('duplicate')
            ->link('back', 'buscar?documento='.(int) $id), [
                'id' => (int) $id,
                'perfiles' => $this->profileOptions(),
                'auditoria' => (bool) checkPermiso('r', self::AUDIT_OPTION),
            ]);
    }

    /**
     * POST los filtros de UsuarioRepository::search().
     */
    public function busqueda(): void
    {
        $this->requirePermission('r');

        $found = $this->users()->search($_POST, (int) $_SESSION['id']);
        $this->respond(['status' => true, ...$found, 'data' => array_map(static fn (User $user): array => [
            'id' => $user->localId, 'nombre' => $user->displayName, 'usuario' => $user->username, 'documento' => $user->document,
            'perfil' => (string) $user->roleName, 'perfil_id' => $user->roleId, 'activo' => $user->active, 'foto' => self::photoUrl($user),
        ], $found['data'])]);
    }

    /**
     * POST id (0 para uno nuevo): la ficha, los datos y los permisos.
     */
    public function datos(): void
    {
        $id = (int) self::input('id');
        $this->requirePermission($id === 0 ? 'w' : 'r');

        $db = Database::connection();
        $catalog = new PermisoCatalog($db);
        if ($id === 0) {
            $this->respond(['status' => true, 'opciones' => $catalog->tree()]);
        }
        $user = $this->visibleUser($id);
        $users = $this->users();
        $this->respond([
            'status' => true,
            'usuario' => [
                'nombre' => $user->displayName, 'usuario' => $user->username, 'documento' => $user->document, 'correo' => (string) $user->email,
                'perfil' => (string) $user->roleId, 'estado' => $user->active ? '1' : '2',
            ],
            'nombre_perfil' => (string) $user->roleName,
            'foto' => self::photoUrl($user),
            'administrador' => $id === UsuarioRecorder::MAIN_ADMIN,
            'propio' => $id === (int) $_SESSION['id'],
            'vigencia' => (new VigenciaUsuario($db))->of($user->document),
            'individuales' => $users->individualPermissions($user),
            'firmas' => $users->signatures($id, self::now()->format('Y-m-d')),
            'registros' => $users->auditCount($id),
            'ultimo_ingreso' => (new UltimoIngreso(Storage::private()))->of($user->username),
            'opciones' => $catalog->tree(),
            ...$this->permissionsWith($user->roleId, $user),
            ...$users->neighbors($id, (int) $_SESSION['id']),
        ]);
    }

    /**
     * POST id y perfil: los permisos que recibe el usuario con ese perfil; los
     * individuales se conservan, como al guardar.
     */
    public function permisos(): void
    {
        $id = (int) self::input('id');
        $this->requirePermission($id === 0 ? 'w' : 'u');

        $this->respond(['status' => true, ...$this->permissionsWith((int) self::input('perfil'), $id === 0 ? null : $this->visibleUser($id))]);
    }

    /**
     * POST id (0 lo crea), los datos, contrasena (vacía no la cambia), permisos
     * y el archivo foto.
     */
    public function guardar(): void
    {
        if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            // PHP descarta todo el envío cuando pasa de post_max_size.
            $this->respond(['status' => false, 'msg' => self::PHOTO_TOO_LARGE, 'errores' => ['foto' => [self::PHOTO_TOO_LARGE]]]);
        }
        $id = (int) self::input('id');
        $this->requirePermission($id === 0 ? 'w' : 'u');
        if ($id !== 0) {
            $this->visibleUser($id);
        }
        $audit = $this->auditContext();

        $id = $this->attempt(fn (): int => $this->withPhoto(function (?string $photo) use ($id, $audit): int {
            $form = self::form($photo, isNew: $id === 0);
            if ($id === 0) {
                return $this->recorder()->create($form, self::changedPermissions(), $audit);
            }
            $this->recorder()->update($id, $form, self::changedPermissions(), $audit);

            return $id;
        }));
        $this->refreshSession($id);
        $this->respond(['status' => true, 'msg' => 'Usuario guardado.', 'id' => $id]);
    }

    /**
     * POST id.
     */
    public function eliminar(): void
    {
        $this->requirePermission('d');
        $id = (int) self::input('id');
        $this->visibleUser($id);
        $audit = $this->auditContext();

        $this->attempt(fn () => $this->recorder()->delete($id, $audit));
        $this->respond(['status' => true, 'msg' => 'Usuario eliminado.']);
    }

    /**
     * Mi perfil: no pide permisos, cada uno abre el suyo.
     */
    public function perfil(): void
    {
        $data['botones'] = [
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/administracion/sistema/usuarios/perfil'],
            'atras' => ['mostrar' => true, 'url' => URL.'/principal/inicio'],
        ];
        $data['menu'] = true;
        $data['titulo_pagina'] = 'Mi perfil';
        $data['tipo_pagina'] = 2;
        $data['vue'] = 1;
        $data['js'] = 'Administracion/Sistema/perfil.js';
        $this->view->getView($this, 'Administracion/Sistema/Usuarios/usuarios-perfil', $data, true);
    }

    public function getPerfil(): void
    {
        $user = $this->accounts()->find((int) $_SESSION['id']);
        if ($user === null) {
            $this->respond(['status' => false, 'msg' => UsuarioRecorder::NOT_FOUND]);
        }
        $this->respond(['nombre' => $user->displayName, 'usuario' => $user->username, 'documento' => $user->document, 'correo' => (string) $user->email, 'url' => self::photoUrl($user)]);
    }

    /**
     * POST nombre, usuario, correo, contrasena y el archivo imagen. El
     * documento, el perfil y el estado solo se cambian en Usuarios.
     */
    public function updatePerfil(): void
    {
        $id = (int) $_SESSION['id'];
        $user = $this->accounts()->find($id);
        if ($user === null) {
            $this->respond(['status' => false, 'msg' => UsuarioRecorder::NOT_FOUND, 'errores' => (object) []]);
        }
        // La opción Usuarios no está en el menú de todos; el registro es el mismo.
        $option = (int) Database::connection()->table('opciones')->where('ruta_opcion', self::OPTION)->value('id_opcion');
        $audit = $this->auditContextOf(0, $option);
        $_POST = [...$_POST, 'documento' => $user->document, 'perfil' => $user->roleId, 'estado' => '1'];

        $this->attempt(fn () => $this->withPhoto(fn (?string $photo) => $this->recorder()->updateOwn($id, self::form($photo), $audit), 'imagen'));
        $this->refreshSession($id);
        $this->respond(['status' => true, 'msg' => 'Datos actualizados.']);
    }

    /**
     * Los textos pasan por strClean(), como los del inicio de sesión: si no,
     * quien use un carácter que allí se quita no podría entrar.
     */
    private static function form(?string $photo, bool $isNew = false): UsuarioForm
    {
        $clean = array_map(static fn (mixed $value): string => is_scalar($value) ? (string) strClean((string) $value) : '', $_POST);

        return UsuarioForm::fromInput($clean, $clean['contrasena'] ?? '', static fn (string $password): string => hash('SHA256', $password), $photo, $isNew);
    }

    /**
     * Guarda la foto que venga y la quita si al final no se guardó el usuario.
     *
     * @template T
     *
     * @param  callable(string|null): T  $save  recibe el nombre de la foto, o null si no viene
     * @return T
     *
     * @throws InvalidFormulario
     */
    private function withPhoto(callable $save, string $field = 'foto'): mixed
    {
        $file = $_FILES[$field] ?? null;
        if (! is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $save(null);
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw InvalidFormulario::fields(['foto' => self::PHOTO_TOO_LARGE]);
        }
        $type = $file['error'] === UPLOAD_ERR_OK ? (getimagesize((string) $file['tmp_name'])['mime'] ?? '') : '';
        if (! isset(self::PHOTO_TYPES[$type])) {
            throw InvalidFormulario::fields(['foto' => 'La foto no se pudo leer: use una imagen PNG, JPG o GIF.']);
        }
        $name = 'perfil_'.bin2hex(random_bytes(6)).'.'.self::PHOTO_TYPES[$type];
        $path = Storage::uploads()->storeUpload($file, 'assets/img', $name);
        try {
            return $save($name);
        } catch (\Throwable $e) {
            Storage::attempt(static fn () => Storage::uploads()->delete($path));
            throw $e;
        }
    }

    private static function photoUrl(User $user): string
    {
        return ($user->photo === null ? null : Storage::uploads()->urlIfExists('assets/img/'.basename($user->photo))) ?? media().'/img/'.self::DEFAULT_PHOTO;
    }

    /**
     * @return array{permisos: object, permisos_perfil: object}
     */
    private function permissionsWith(int $roleId, ?User $user): array
    {
        $db = Database::connection();
        $catalog = new PermisoCatalog($db);
        $permissions = new PermisosPerfil($db, $catalog, $roleId);
        $ofUser = match (true) {
            $user === null => $permissions->ofProfile(),
            $user->roleId === $roleId => $permissions->ofUser($user->localId),
            default => $permissions->receiving((new PermisosPerfil($db, $catalog, $user->roleId))->differences($user->localId)),
        };

        return ['permisos' => self::permissionLetters($ofUser), 'permisos_perfil' => self::permissionLetters($permissions->ofProfile())];
    }

    /**
     * El usuario, si quien pregunta lo puede ver.
     */
    private function visibleUser(int $id): User
    {
        $isHidden = $id === UsuarioRecorder::MAIN_ADMIN && (int) $_SESSION['id'] !== UsuarioRecorder::MAIN_ADMIN;

        return ($isHidden ? null : $this->accounts()->find($id)) ?? $this->respond(['status' => false, 'msg' => UsuarioRecorder::NOT_FOUND]);
    }

    private function users(): UsuarioRepository
    {
        return new UsuarioRepository(Database::connection(), $this->accounts());
    }

    private function recorder(): UsuarioRecorder
    {
        return new UsuarioRecorder(Database::connection(), $this->accounts(), $this->profiles());
    }
}
