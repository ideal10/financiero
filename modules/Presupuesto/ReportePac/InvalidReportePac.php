<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ReportePac;

use RuntimeException;

/**
 * Los filtros del reporte PAC no son válidos; `errors` trae los mensajes por
 * campo.
 */
final class InvalidReportePac extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
