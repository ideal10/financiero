<?php

declare(strict_types=1);

namespace App\Identity;

/**
 * Which local user (`id_usu`) each AMS subject is. Filled the first time
 * someone signs in through AMS (matched by email once, see
 * App\Identity\Oidc\OidcSignIn), then read on every sign-in.
 */
interface SubjectLinks
{
    public function localIdFor(string $sub): ?int;

    /**
     * Links the subject to the user, replacing a previous link of either.
     */
    public function link(string $sub, int $localId): void;
}
