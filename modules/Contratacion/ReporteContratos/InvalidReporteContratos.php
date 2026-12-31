<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

use RuntimeException;

/**
 * Unos filtros del reporte de contratos que no se pueden usar, con los
 * mensajes por campo.
 */
final class InvalidReporteContratos extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }

    /** El mensaje con lo que falla en cada campo. */
    public function detalle(): string
    {
        return trim($this->getMessage().' '.implode(' ', array_merge(...array_values($this->errors))));
    }
}
