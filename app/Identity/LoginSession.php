<?php

declare(strict_types=1);

namespace App\Identity;

use App\Storage;
use Closure;

/**
 * The `$_SESSION` keys a signed-in user gets, in one place for every login
 * path. The keys and their value types are the contract ~1,150 legacy files
 * read (`cedulausu`, `nickusu`, `usuario`, `perfil`, `idusuario`…), so they
 * stay exactly as Modelos/Auth/LoginModel.php::sessionLogin() wrote them,
 * PDO's stringified values included. See docs/identity.md.
 *
 * Only the user's own keys: the caller still sets `login`, the numeric
 * format keys from `dominios`, the permissions (getPermisos()) and the
 * access log, which are not about who the user is.
 */
final readonly class LoginSession
{
    /** Photo file name stored in `info.foto` when the user has none. */
    public const string DEFAULT_PHOTO = 'usuario_defecto.png';

    /**
     * @param  Closure(string): string  $uploadUrl  URL of a path on the uploads disk
     */
    public function __construct(private Closure $uploadUrl)
    {
    }

    public static function forRequest(): self
    {
        return new self(static fn (string $path): string => Storage::uploads()->url($path));
    }

    /**
     * @return array{
     *     id: string,
     *     info: array{nombre: string, estado: string, id: string, id_rol: string, documento: string, usuario: string, foto: string, correo: string, rol: string},
     *     vigencia: int,
     *     usuario: string,
     *     perfil: string,
     *     idusuario: int,
     *     nickusu: string,
     *     cedulausu: string,
     *     correousu: string,
     *     nivel: string,
     *     fotousuario: string,
     *     prcrear: int,
     *     preditar: int,
     *     prdesactivar: int,
     *     preliminar: int,
     * }
     */
    public function values(User $user, int $fiscalYear): array
    {
        $photo = $user->photo ?? self::DEFAULT_PHOTO;
        $roleId = (string) $user->roleId;
        $roleName = $user->roleName ?? '';
        $email = $user->email ?? '';

        return [
            'id' => (string) $user->localId,
            'info' => [
                'nombre' => $user->displayName,
                'estado' => $user->active ? '1' : '0',
                'id' => (string) $user->localId,
                'id_rol' => $roleId,
                'documento' => $user->document,
                'usuario' => $user->username,
                'foto' => $photo,
                'correo' => $email,
                'rol' => $roleName,
            ],
            'vigencia' => $fiscalYear,
            'usuario' => $user->displayName,
            'perfil' => $roleName,
            'idusuario' => $user->localId,
            'nickusu' => $user->username,
            'cedulausu' => $user->document,
            'correousu' => $email,
            'nivel' => $roleId,
            // As sessionLogin() did: a user with no photo also gets this URL,
            // built from DEFAULT_PHOTO, not imagenes/usuario_on.png.
            'fotousuario' => ($this->uploadUrl)('informacion/fotos_usuarios/'.basename($photo)),
            // The per-user privileges (usuarios_privilegios) were switched
            // off in the legacy login: everyone may create, edit, deactivate
            // and delete, and modulo_rol decides instead.
            'prcrear' => 1,
            'preditar' => 1,
            'prdesactivar' => 1,
            'preliminar' => 1,
        ];
    }
}
