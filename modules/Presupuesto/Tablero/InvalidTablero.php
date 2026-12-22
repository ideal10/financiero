<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Tablero;

use RuntimeException;

/**
 * Los filtros del tablero no son válidos; `errors` trae los mensajes por
 * campo.
 */
final class InvalidTablero extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
