<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Norma;

use RuntimeException;

/**
 * Por qué no se puede guardar una norma, en español, y en qué campo.
 */
final class InvalidCita extends RuntimeException
{
    public function __construct(string $message, public readonly string $campo = '')
    {
        parent::__construct($message);
    }
}
