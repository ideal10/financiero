<?php

declare(strict_types=1);

namespace App\Help;

use RuntimeException;

/**
 * The help center (ideal-10.com's help API) could not be read: not
 * configured, unreachable, or it answered with an error.
 */
final class HelpCenterUnavailable extends RuntimeException
{
}
