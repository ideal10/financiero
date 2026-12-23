<?php

declare(strict_types=1);

namespace Modules\Mipg\Procesos;

use DomainException;

/**
 * What AMS sent does not match the processes as they are here: a repeated
 * prefix, or a catalog that changed since AMS read it. The message is shown
 * to the user.
 */
final class ProcesoConflict extends DomainException
{
}
