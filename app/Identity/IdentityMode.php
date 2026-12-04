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

    /** Sign-in through the tenant's AMS (OpenID Connect); not available yet. */
    case Idp = 'idp';
}
