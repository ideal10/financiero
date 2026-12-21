<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SeleccionCuentas;

use RuntimeException;

/**
 * Un cambio al catálogo de la entidad que no se puede hacer, con los
 * mensajes por campo (`auxiliares.<n>` para un auxiliar).
 */
final class InvalidSeleccionCuentas extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
