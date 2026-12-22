<?php

declare(strict_types=1);

namespace Modules\Mipg;

use DomainException;

/**
 * What a MIPG settings screen (Parametrización › MIPG) refuses to save; the
 * message is shown to the user.
 */
final class InvalidParametroMipg extends DomainException
{
}
