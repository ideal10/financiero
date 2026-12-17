<?php

declare(strict_types=1);

namespace Modules\Contabilidad\VariacionesRelativas;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * The fiscal year and the CHIP period of the Variaciones relativas report,
 * and the dates the legacy screen derived from them.
 */
final readonly class RelativeVariationsCriteria
{
    public function __construct(
        public int $fiscalYear,
        public ReportingPeriod $period,
    ) {
        if ($fiscalYear < 1900 || $fiscalYear > 9999) {
            throw new InvalidArgumentException('La vigencia no es válida.');
        }
        if (! $period->hasValidMonths()) {
            throw new InvalidArgumentException('El periodo no es válido.');
        }
    }

    /**
     * The period's first day in the fiscal year.
     */
    public function dateFrom(): string
    {
        return self::firstDay($this->fiscalYear, $this->period->firstMonth());
    }

    /**
     * The period's last day in the fiscal year. The legacy screen wrote day
     * 31 for every month ("2025-06-31"); MariaDB compares the fecha column
     * against it as against the month's last day, which this is.
     */
    public function dateTo(): string
    {
        return self::lastDay($this->fiscalYear, $this->period->lastMonth());
    }

    public function previousDateFrom(): string
    {
        return self::firstDay($this->fiscalYear - 1, $this->period->firstMonth());
    }

    public function previousDateTo(): string
    {
        return self::lastDay($this->fiscalYear - 1, $this->period->lastMonth());
    }

    private static function firstDay(int $year, int $month): string
    {
        return sprintf('%04d-%02d-01', $year, $month);
    }

    private static function lastDay(int $year, int $month): string
    {
        return (new DateTimeImmutable(self::firstDay($year, $month)))->format('Y-m-t');
    }
}
