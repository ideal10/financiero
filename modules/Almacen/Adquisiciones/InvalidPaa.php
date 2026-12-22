<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use DomainException;

/**
 * A plan entry that cannot be saved or annulled; the message is shown to
 * the user as it is.
 */
final class InvalidPaa extends DomainException
{
    /**
     * @param  bool  $isRepeated  the only objection is that the year already has the
     *                            same entry, so the user may confirm and save it
     */
    public function __construct(string $message, public readonly bool $isRepeated = false)
    {
        parent::__construct($message);
    }
}
