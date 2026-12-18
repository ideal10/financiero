<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use RuntimeException;

/**
 * A disbursement (egreso) that cannot be saved, reversed, annulled or
 * edited; the message is for the user.
 */
final class InvalidEgreso extends RuntimeException
{
}
