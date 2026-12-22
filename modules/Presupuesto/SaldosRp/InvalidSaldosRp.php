<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SaldosRp;

use RuntimeException;

/**
 * Unos filtros del reporte de saldos que no se pueden usar, con los mensajes
 * por campo (`fecha_inicial`, `fecha_final`, `contrato`).
 */
final class InvalidSaldosRp extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
