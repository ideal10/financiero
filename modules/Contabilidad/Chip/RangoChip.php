<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip;

use DateTimeImmutable;
use Modules\Contabilidad\VariacionesRelativas\PeriodoChip;

/**
 * The dates of a CHIP period in a fiscal year, as the legacy screens built
 * them, and the quarter whose CHIP balances they compare with.
 */
final readonly class RangoChip
{
    /** The movements before the period are added up from this day. */
    public const string HISTORY_FROM = '2018-01-01';

    public function __construct(public int $year, public PeriodoChip $period)
    {
    }

    public function from(): string
    {
        return sprintf('%04d-%02d-01', $this->year, $this->period->firstMonth());
    }

    /**
     * Day 31 of the last month, whatever the month: the legacy screens asked
     * for the days of January 1970 (`date('t', $month)`). The database reads
     * "31 June" as the end of the month, so nothing changes.
     */
    public function to(): string
    {
        return sprintf('%04d-%02d-31', $this->year, $this->period->lastMonth());
    }

    /** The real last day, which the Variaciones used for the year before. */
    public function lastDay(): string
    {
        return (new DateTimeImmutable(sprintf('%04d-%02d-01', $this->year, $this->period->lastMonth())))->format('Y-m-t');
    }

    public function dayBefore(): string
    {
        return (new DateTimeImmutable($this->from()))->modify('-1 day')->format('Y-m-d');
    }

    /** Whether there are movements since 2018 before the period to add up. */
    public function hasHistory(): bool
    {
        return $this->dayBefore() >= self::HISTORY_FROM;
    }

    public function previousYear(): self
    {
        return new self($this->year - 1, $this->period);
    }

    /**
     * The quarter before the period: its number in `cuentasaldos` and its year.
     * The period's number is its `chip_periodos` id.
     *
     * @return array{quarter: int, year: int}
     */
    public function previousQuarter(): array
    {
        return $this->period->id > 1
            ? ['quarter' => $this->period->id - 1, 'year' => $this->year]
            : ['quarter' => 4, 'year' => $this->year - 1];
    }

    /** "Ene-Mar" and the like, blank for a quarter out of 1 to 4. */
    public static function quarterName(int $quarter): string
    {
        return ['', 'Ene-Mar', 'Abr-Jun', 'Jul-Sep', 'Oct-Dic'][$quarter] ?? '';
    }
}
