<?php

declare(strict_types=1);

namespace App\Identity;

/**
 * A financiero staff user, whichever store it comes from (see UserDirectory).
 *
 * $localId is the legacy `usuarios.id_usu`, the key financiero's own tables
 * store (`usuarios_privilegios`, `modulo_rol.usuario_id`, `adm_firmas_det`,
 * `$_SESSION['idusuario']`), so it stays the user's key in both identity
 * modes. $document (`cc_usu`) and $username (`usu_usu`) are the other keys legacy tables store: `cc_usu` is the one most often
 * written into audit columns, and it is not unique (see
 * UserDirectory::byDocument()).
 */
final readonly class User
{
    /** The Ideal 10 support account, the same one in every entity. */
    public const int SUPPORT_ID = 1;

    /**
     * @param  string|null  $photo  file name of the profile photo under the uploads disk, null when none
     * @param  string|null  $sub  the AMS subject (central AMS account ULID); null while the user has not signed in through AMS
     */
    public function __construct(
        public int $localId,
        public string $document,
        public string $username,
        public string $displayName,
        public ?string $email,
        public ?string $photo,
        public int $roleId,
        public ?string $roleName,
        public bool $active,
        public ?string $sub = null,
    ) {
    }

    /**
     * Whether the password login would let them in: active, with a role that
     * still exists.
     */
    public function canSignIn(): bool
    {
        return $this->active && $this->roleName !== null;
    }

    /**
     * The user as the api/identity-*.php endpoints send it to AMS.
     *
     * @return array{id: int, document: string, username: string, name: string, email: string|null, active: bool}
     */
    public function toAms(): array
    {
        return [
            'id' => $this->localId,
            'document' => trim($this->document),
            'username' => $this->username,
            'name' => $this->displayName,
            'email' => $this->email,
            'active' => $this->canSignIn(),
        ];
    }
}
