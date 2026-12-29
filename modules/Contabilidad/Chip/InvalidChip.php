<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip;

use DomainException;

/**
 * Why a CHIP report or save was refused, with the message for the user.
 */
final class InvalidChip extends DomainException
{
}
