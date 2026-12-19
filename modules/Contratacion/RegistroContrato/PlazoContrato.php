<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use DateTimeImmutable;

/**
 * The end date of a contract from its start and its term, as the legacy
 * screen's calcularFechaFinal() worked it out: the whole months are added
 * to the start (a day the month lacks rolls into the next one, as
 * JavaScript's setMonth() does), the fraction of a month counts as
 * round(fraction × 30.44) days, and the term ends the day before.
 *
 * Deliberate difference: the legacy screen worked in the browser's local
 * time on a date read as UTC, so in Colombia a start on the 1st of a month
 * ended days early (1 March plus one month gave 28 March); here the dates
 * are plain calendar days.
 */
final class PlazoContrato
{
    /** The average days of a month the legacy screen used for a fraction of one. */
    private const float DAYS_PER_MONTH = 30.44;

    /**
     * @param  string  $start  Y-m-d
     * @return string|null Y-m-d, or null when the start is not a date
     */
    public static function endDate(string $start, float $months, int $days): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $start);
        if ($date === false || $date->format('Y-m-d') !== $start) {
            return null;
        }

        $wholeMonths = (int) floor($months);
        $extraDays = (int) round(($months - $wholeMonths) * self::DAYS_PER_MONTH) + $days - 1;
        $withMonths = $date->setDate((int) $date->format('Y'), (int) $date->format('n') + $wholeMonths, (int) $date->format('j'));

        return $withMonths->modify(sprintf('%+d days', $extraDays))->format('Y-m-d');
    }
}
