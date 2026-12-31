<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use RuntimeException;

/**
 * An amount cannot be booked because the chart lacks a concept or an account:
 * parametrization the entity fixes, after which the same request is booked.
 * The message is shown to staff, so it is in Spanish.
 */
final class MissingAccounts extends RuntimeException
{
    /**
     * @param  list<string>  $missing  what has to be set up, e.g. "concepto 35"
     */
    public function __construct(string $message, public readonly array $missing = [])
    {
        parent::__construct($message);
    }
}
