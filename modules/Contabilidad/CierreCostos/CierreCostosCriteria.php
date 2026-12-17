<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreCostos;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * What a cost closing covers, as the Cierre de Costos screen asks for it:
 * the fiscal year and the month it closes. Only that month's vouchers count
 * (the legacy screen called it "Mes Inicial", but it never read further).
 */
final readonly class CierreCostosCriteria
{
    public function __construct(
        public string $fiscalYear,
        public int $month,
    ) {
        if (preg_match('/^\d{4}$/', $fiscalYear) !== 1) {
            throw new InvalidArgumentException("Not a fiscal year: {$fiscalYear}");
        }
        if ($month < 1 || $month > 12) {
            throw new InvalidArgumentException("Not a month: {$month}");
        }
    }

    /**
     * The month with two digits, as the legacy screen wrote it in the
     * vouchers' concept ("VIGENCIA 2026 09").
     */
    public function period(): string
    {
        return sprintf('%02d', $this->month);
    }

    public function firstDay(): string
    {
        return "{$this->fiscalYear}-{$this->period()}-01";
    }

    /**
     * The last day of the month, which the closing vouchers are dated on.
     */
    public function lastDay(): string
    {
        return (new DateTimeImmutable($this->firstDay()))->format('Y-m-t');
    }
}
