<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferenciaSgr;

use RuntimeException;

/**
 * An SGR transfer collection that cannot be saved or annulled; the message
 * is shown to the user as it is.
 */
final class InvalidRecaudoSgr extends RuntimeException
{
}
