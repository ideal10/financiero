<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarPresupuestal;

use RuntimeException;

/**
 * Unos filtros del auxiliar presupuestal que no se pueden usar, con los
 * mensajes por campo (`fecha_inicial`, `fecha_final`, `rubro`…).
 */
final class InvalidAuxiliar extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
