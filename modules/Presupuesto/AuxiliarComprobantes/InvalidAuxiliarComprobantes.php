<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarComprobantes;

use RuntimeException;

/**
 * Unos filtros del auxiliar por comprobante que no se pueden usar, con los
 * mensajes por campo (`tipo_comprobante`, `fechaIni`, `fechaFin`).
 */
final class InvalidAuxiliarComprobantes extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
