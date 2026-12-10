<?php

declare(strict_types=1);

namespace App\Identity;

/**
 * A financiero staff user, whichever store it comes from (see UserDirectory).
 *
 * $localId is the legacy `usuarios.id_usu`, the key financiero's own tables
 * store (`usuarios_privilegios`, `modulo_rol.usuario_id`, `adm_firmas_det`,
 * `$_SESSION['idusuario']`), so it stays the user's key in both identity
 * modes. $document (`cc_usu`) and $username (`usu_usu`) are the other keys
 * legacy tables store: `cc_usu` is the one most often written into audit
 * columns, and it is not unique (see docs/identity.md).
 */
final readonly class User
{
    /**
     * @param  string|null  $sub  the AMS subject (central AMS account ULID); null while the user has not signed in through AMS
     * @param  string|null  $photo  file name of the profile photo under the uploads disk, null when none
     */
    public function __construct(
        public int $localId,
        public ?string $sub,
        public string $document,
        public string $username,
        public string $displayName,
        public ?string $email,
        public ?string $photo,
        public int $roleId,
        public ?string $roleName,
        public bool $active,
    ) {
    }
}
