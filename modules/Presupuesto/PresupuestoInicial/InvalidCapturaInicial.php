<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

use RuntimeException;

/**
 * Un valor inicial de ingresos o de gastos que no se puede guardar, con los
 * mensajes por campo (`valor`, `tipo_norma`…).
 */
final class InvalidCapturaInicial extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
