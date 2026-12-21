<?php

declare(strict_types=1);

namespace App\Identity\Oidc;

use App\Identity\User;

/**
 * The outcome of a sign-in through AMS: the local user and the ID token,
 * kept in the session as `id_token_hint` for the issuer's logout.
 */
final readonly class SignedIn
{
    public function __construct(
        public User $user,
        public string $idToken,
    ) {
    }
}
