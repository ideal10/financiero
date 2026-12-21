<?php

declare(strict_types=1);

namespace App\Identity;

/**
 * How financiero signs staff in and where it reads them from.
 */
enum IdentityMode: string
{
    /** Password login against the legacy `usuarios` table, as before SSO. */
    case Legacy = 'legacy';

    /** Sign-in through AMS's central OpenID Connect issuer (App\Identity\Oidc), password login kept during the rollout. */
    case Idp = 'idp';
}
