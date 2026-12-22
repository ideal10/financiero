<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoRp;

use RuntimeException;

/**
 * Unos filtros del reporte de compromisos que no se pueden usar, con los
 * mensajes por campo (`fecha_inicial`, `fecha_final`).
 */
final class InvalidConsolidadoRp extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
