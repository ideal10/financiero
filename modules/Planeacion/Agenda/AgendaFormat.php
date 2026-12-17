<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use DateTimeImmutable;

/**
 * Spanish, staff-facing renderings of agenda dates and times.
 */
final class AgendaFormat
{
    private const array WEEKDAYS = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

    private const array MONTHS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    /**
     * "14:30[:00]" → "2:30 pm".
     */
    public static function twelveHour(string $time): string
    {
        return (new DateTimeImmutable('2000-01-01 '.$time))->format('g:i a');
    }

    /**
     * "2026-11-17" → "Martes 17 de noviembre de 2026".
     */
    public static function longDate(string $date): string
    {
        $day = new DateTimeImmutable($date);

        return self::WEEKDAYS[(int) $day->format('w')].' '.$day->format('j').' de '.self::monthName($day).' de '.$day->format('Y');
    }

    /**
     * "Noviembre 2026".
     */
    public static function monthTitle(DateTimeImmutable $month): string
    {
        return ucfirst(self::monthName($month)).' '.$month->format('Y');
    }

    private static function monthName(DateTimeImmutable $date): string
    {
        return self::MONTHS[(int) $date->format('n') - 1];
    }
}
