<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

/**
 * The request's host is no active tenant of the central registry.
 */
final class UnknownTenant extends RuntimeException
{
}
