<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use DomainException;
use Throwable;

/**
 * An agreement payment that cannot be saved or reversed. The message is shown
 * to the user as it is, so it is in Spanish.
 */
final class InvalidAbono extends DomainException
{
    /**
     * @param  bool  $isKeySpent  the screen must try again with another key: what it asked AMS for with this one is being annulled
     */
    public function __construct(string $message, public readonly bool $isKeySpent = false, ?Throwable $previous = null)
    {
        parent::__construct($message, previous: $previous);
    }
}
