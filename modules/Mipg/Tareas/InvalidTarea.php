<?php

declare(strict_types=1);

namespace Modules\Mipg\Tareas;

use RuntimeException;

/**
 * A task that cannot be created, answered or annulled; the message is shown
 * to the user as it is.
 */
final class InvalidTarea extends RuntimeException
{
}
