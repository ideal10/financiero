<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Tercero;

use DomainException;

/**
 * AMS asked to change a third party that is not what it thinks: it changed
 * here since AMS last read it, or it has another document type. Carries the
 * third party as it is, so AMS can refresh its copy.
 */
final class TerceroConflict extends DomainException
{
    public function __construct(string $message, public readonly TerceroRecord $current)
    {
        parent::__construct($message);
    }
}
