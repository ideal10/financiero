<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConstitucionCierre;

use RuntimeException;

/**
 * Una constitución (o su anulación) que no se puede guardar, con los mensajes
 * por campo.
 */
final class InvalidConstitucion extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
