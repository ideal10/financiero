<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use DateTimeImmutable;

/**
 * The month calendar of the agenda sidebar: whole weeks, Monday first, that
 * cover the month of the selected date.
 */
final readonly class MonthGrid
{
    public DateTimeImmutable $firstOfMonth;

    public DateTimeImmutable $start;

    public DateTimeImmutable $end;

    public function __construct(public DateTimeImmutable $selected)
    {
        $this->firstOfMonth = $selected->modify('first day of this month')->setTime(0, 0);
        $this->start = $this->firstOfMonth->modify('-'.((int) $this->firstOfMonth->format('N') - 1).' days');
        $lastOfMonth = $this->firstOfMonth->modify('last day of this month');
        $this->end = $lastOfMonth->modify('+'.(7 - (int) $lastOfMonth->format('N')).' days');
    }

    public static function for(string $date): self
    {
        return new self(new DateTimeImmutable($date));
    }

    /**
     * @return list<DateTimeImmutable> every day from $start to $end
     */
    public function days(): array
    {
        $days = [];
        for ($day = $this->start; $day <= $this->end; $day = $day->modify('+1 day')) {
            $days[] = $day;
        }

        return $days;
    }

    public function isInMonth(DateTimeImmutable $day): bool
    {
        return $day->format('Y-m') === $this->firstOfMonth->format('Y-m');
    }

    /**
     * The selected day of the month $monthsAhead months away, clamped to
     * that month's last day ("2026-01-31", +1 → "2026-02-28").
     */
    public function sameDayIn(int $monthsAhead): string
    {
        $month = $this->firstOfMonth->modify(sprintf('%+d months', $monthsAhead));
        $day = min((int) $this->selected->format('j'), (int) $month->format('t'));

        return $month->format('Y-m-').sprintf('%02d', $day);
    }
}
