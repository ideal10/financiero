<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

use RuntimeException;

/**
 * A surplus (superávit) that cannot be saved or annulled; the message is
 * shown to the user as it is.
 */
final class InvalidSuperavit extends RuntimeException
{
}
