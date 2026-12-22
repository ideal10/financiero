<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Events for other calendars: an iCalendar file (RFC 5545), which Google
 * Calendar, Outlook and phones import, and the links that open one event in
 * Google Calendar or Outlook, ready to be saved there.
 */
final readonly class EventoCalendario
{
    public const string FILE_NAME = 'agenda.ics';

    private const string UTC = 'Ymd\THis\Z';

    /**
     * @param  string  $host  what makes the ids of this entity's events unique
     */
    public function __construct(private string $host)
    {
    }

    /**
     * @param  list<Evento>  $events
     */
    public function ics(array $events, DateTimeImmutable $now): string
    {
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//IDEAL 10//Agenda//ES', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH'];
        foreach ($events as $event) {
            $lines = [
                ...$lines,
                'BEGIN:VEVENT',
                "UID:agenda-{$event->id}@{$this->host}",
                'DTSTAMP:'.self::utc($now),
                'DTSTART:'.self::utc($event->startsAt()),
                'DTEND:'.self::utc($event->endsAt()),
                'SUMMARY:'.self::text($event->description),
                ...($event->place === '' ? [] : ['LOCATION:'.self::text($event->place)]),
                ...($event->link === '' ? [] : ['DESCRIPTION:'.self::text($event->link), 'URL:'.str_replace(["\r", "\n"], '', $event->link)]),
                ...($event->noticeMinutes === null ? [] : ['BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:'.self::text($event->description), "TRIGGER:-PT{$event->noticeMinutes}M", 'END:VALARM']),
                'END:VEVENT',
            ];
        }

        return implode("\r\n", array_map(self::fold(...), [...$lines, 'END:VCALENDAR']))."\r\n";
    }

    public static function googleUrl(Evento $event): string
    {
        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $event->description,
            'dates' => self::utc($event->startsAt()).'/'.self::utc($event->endsAt()),
            'location' => $event->place,
            'details' => $event->link,
        ]);
    }

    public static function outlookUrl(Evento $event): string
    {
        return 'https://outlook.office.com/calendar/0/deeplink/compose?'.http_build_query([
            'path' => '/calendar/action/compose',
            'rru' => 'addevent',
            'subject' => $event->description,
            'startdt' => $event->startsAt()->format('c'),
            'enddt' => $event->endsAt()->format('c'),
            'location' => $event->place,
            'body' => $event->link,
        ], encoding_type: PHP_QUERY_RFC3986);
    }

    private static function utc(DateTimeImmutable $time): string
    {
        return $time->setTimezone(new DateTimeZone('UTC'))->format(self::UTC);
    }

    private static function text(string $value): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\\;', '\\,', '\\n', '\\n', ''], $value);
    }

    /** A line has at most 75 bytes; the rest goes on in lines that start with a space. */
    private static function fold(string $line): string
    {
        $folded = '';
        while (strlen($line) > 74) {
            $part = mb_strcut($line, 0, 74, 'UTF-8');
            $folded .= $part."\r\n ";
            $line = substr($line, strlen($part));
        }

        return $folded.$line;
    }
}
