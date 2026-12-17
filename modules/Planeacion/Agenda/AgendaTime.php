<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use DateTimeImmutable;

/**
 * Parsing and arithmetic for agenda dates ("Y-m-d") and times ("H:i:s").
 */
final class AgendaTime
{
    /**
     * Returns the date when it is a real "Y-m-d" date, else null.
     */
    public static function date(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }

    /**
     * Normalizes "9:00", "09:00" or "09:00:00" to "09:00:00"; null when the
     * value is not a valid time of day.
     */
    public static function time(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $value, $parts)) {
            return null;
        }

        if ((int) $parts[1] > 23 || (int) $parts[2] > 59) {
            return null;
        }

        return sprintf('%02d:%02d:00', $parts[1], $parts[2]);
    }

    /**
     * Minutes since midnight of an "H:i[:s]" time.
     */
    public static function minutes(string $time): int
    {
        [$hours, $minutes] = array_map(intval(...), explode(':', $time.':0'));

        return $hours * 60 + $minutes;
    }

    /**
     * The time one hour after the given one, wrapping past midnight.
     */
    public static function oneHourAfter(string $time): string
    {
        return (new DateTimeImmutable('2000-01-01 '.$time))->modify('+1 hour')->format('H:i:s');
    }

    /**
     * Reminder frequencies the agenda forms offer, as "HH:MM".
     *
     * @return list<string>
     */
    public static function reminderFrequencies(): array
    {
        $frequencies = ['00:15', '00:30', '00:45'];
        for ($hour = 1; $hour <= 12; $hour++) {
            $frequencies[] = sprintf('%02d:00', $hour);
        }

        return $frequencies;
    }
}
