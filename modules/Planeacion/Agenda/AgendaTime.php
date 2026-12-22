<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use DateTimeImmutable;

/**
 * Parsing and arithmetic for agenda dates ("Y-m-d") and times ("H:i:s").
 */
final class AgendaTime
{
    public const string TIME_ZONE = 'America/Bogota';

    /** 99 months, the longest the legacy form took. */
    public const int MAX_NOTICE_MINUTES = 99 * 30 * 1440;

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

    /**
     * The notice times the event form offers, in minutes before the start.
     *
     * @return array<int, string>
     */
    public static function noticeTimes(): array
    {
        return array_map(self::noticeLabel(...), array_combine($times = [0, 5, 10, 15, 30, 60, 120, 1440, 2880, 10080, 43200], $times));
    }

    /**
     * "15 minutos antes", "1 día antes" or "Al empezar".
     */
    public static function noticeLabel(int $minutes): string
    {
        [$amount, $one, $many] = match (true) {
            $minutes === 0 => [0, '', ''],
            $minutes % 1440 === 0 => [intdiv($minutes, 1440), 'día', 'días'],
            $minutes % 60 === 0 => [intdiv($minutes, 60), 'hora', 'horas'],
            default => [$minutes, 'minuto', 'minutos'],
        };

        return $amount === 0 ? 'Al empezar' : $amount.' '.($amount === 1 ? $one : $many).' antes';
    }
}
