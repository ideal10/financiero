<?php

declare(strict_types=1);

namespace Modules\Presupuesto\CreacionRubros;

use RuntimeException;

/**
 * Rubros que no se pueden crear. errors lleva los mensajes por campo
 * ("tipo", "rubros") o por rubro ("rubros.0").
 */
final class InvalidCreacionRubro extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
