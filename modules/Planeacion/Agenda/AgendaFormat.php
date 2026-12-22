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

        return self::weekday($day).' '.$day->format('j').' de '.self::monthName($day).' de '.$day->format('Y');
    }

    /**
     * "2026-11-17" → "17/11/2026".
     */
    public static function shortDate(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }

    /**
     * What a view shows: "Noviembre 2026", "16 al 22 de noviembre de 2026"
     * or the long date.
     */
    public static function periodTitle(VistaAgenda $view, DateTimeImmutable $selected): string
    {
        [$from, $to] = $view->range($selected);

        return match ($view) {
            VistaAgenda::Month => self::monthTitle($selected),
            VistaAgenda::Day => self::longDate($selected->format('Y-m-d')),
            VistaAgenda::Week => $from->format('j').($from->format('n') === $to->format('n') ? '' : ' de '.self::monthName($from)).($from->format('Y') === $to->format('Y') ? '' : ' de '.$from->format('Y'))
                .' al '.$to->format('j').' de '.self::monthName($to).' de '.$to->format('Y'),
        };
    }

    /**
     * "Noviembre 2026".
     */
    public static function monthTitle(DateTimeImmutable $month): string
    {
        return ucfirst(self::monthName($month)).' '.$month->format('Y');
    }

    public static function weekday(DateTimeImmutable $date): string
    {
        return self::WEEKDAYS[(int) $date->format('w')];
    }

    private static function monthName(DateTimeImmutable $date): string
    {
        return self::MONTHS[(int) $date->format('n') - 1];
    }
}
