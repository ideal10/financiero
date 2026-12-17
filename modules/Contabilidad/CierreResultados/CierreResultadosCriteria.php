<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreResultados;

use InvalidArgumentException;

/**
 * What a results closing covers, as the Cierre de Resultados screen asks for
 * it: the fiscal year it closes (January 1 to December 31) and the cost
 * center, matched with LIKE as the legacy screen did.
 */
final readonly class CierreResultadosCriteria
{
    public function __construct(
        public string $fiscalYear,
        public string $costCenter,
    ) {
        if (preg_match('/^\d{4}$/', $fiscalYear) !== 1) {
            throw new InvalidArgumentException("Not a fiscal year: {$fiscalYear}");
        }
    }

    public function firstDay(): string
    {
        return $this->fiscalYear.'-01-01';
    }

    /**
     * The last day of the year, which the closing vouchers are dated on.
     */
    public function lastDay(): string
    {
        return $this->fiscalYear.'-12-31';
    }
}
