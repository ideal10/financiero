<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use DateTimeImmutable;

/**
 * The month of the calendar: whole weeks, Monday first, that
 * cover the month of the selected date.
 */
final readonly class MesGrid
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
