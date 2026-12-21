<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

use RuntimeException;

/**
 * Una modificación que no se puede guardar, con el mensaje para el usuario y,
 * si los hay, los errores por campo (`detalle.<n>` para una línea).
 */
final class InvalidModificacion extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
