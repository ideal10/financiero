<?php

declare(strict_types=1);

namespace AMS;

use RuntimeException;

/**
 * The content Ideal 10 writes in AMS could not be read: the bridge is not
 * configured, AMS is unreachable, or it answered with an error.
 */
final class ContentUnavailable extends RuntimeException
{
}
