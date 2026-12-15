<?php

declare(strict_types=1);

namespace App\Ideal10;

use RuntimeException;

/**
 * financiero's API at ideal-10.com could not be read: not configured,
 * unreachable, or it answered with an error.
 */
final class Ideal10ApiUnavailable extends RuntimeException
{
}
