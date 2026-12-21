<?php

declare(strict_types=1);

namespace App\Identity\Oidc;

use RuntimeException;

/**
 * Sign-in through the AMS issuer did not end in a Financiero session. The
 * message is shown to the user on the login page (Spanish, like the rest of
 * the UI); the previous exception, if any, holds the technical cause.
 */
final class SignInFailed extends RuntimeException
{
}
