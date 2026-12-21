<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

use RuntimeException;

/**
 * A transfer collection that cannot be saved, changed, annulled or reflected;
 * the message is shown to the user as it is.
 */
final class InvalidRecaudoTransferencia extends RuntimeException
{
}
