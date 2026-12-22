<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use DateTimeImmutable;

/**
 * A notice shown over any page of the system: an event that is coming, a
 * daily reminder or an invitation.
 */
final readonly class Aviso
{
    /**
     * @param  string  $target  the query of the agenda's URL that opens it
     */
    public function __construct(
        public string $kind,
        public string $title,
        public string $detail,
        public string $target,
    ) {
    }

    public static function event(Evento $event, DateTimeImmutable $now): self
    {
        return new self('evento', $event->description, self::when($event, $now).($event->place === '' ? '' : ' · '.$event->place), 'evento='.$event->id);
    }

    public static function invitation(Evento $event, string $owner): self
    {
        return new self('invitacion', $event->description, "{$owner} lo invita: ".self::date($event), 'evento='.$event->id);
    }

    public static function reminder(Recordatorio $reminder): self
    {
        return new self('recordatorio', $reminder->description, 'Recordatorio para el '.AgendaFormat::shortDate($reminder->eventDate), 'recordatorio='.$reminder->id);
    }

    /**
     * "En 15 minutos", "En curso" or, from two hours on, its date and time.
     */
    public static function when(Evento $event, DateTimeImmutable $now): string
    {
        $minutes = (int) ceil(($event->startsAt()->getTimestamp() - $now->getTimestamp()) / 60);

        return match (true) {
            $minutes < 0 => 'En curso desde las '.AgendaFormat::twelveHour($event->startTime),
            $minutes === 0 => 'Empieza ahora',
            $minutes === 1 => 'En 1 minuto',
            $minutes < 120 => "En {$minutes} minutos",
            default => self::date($event, $now),
        };
    }

    private static function date(Evento $event, ?DateTimeImmutable $now = null): string
    {
        $day = match ($event->date) {
            $now?->format('Y-m-d') => 'Hoy',
            $now?->modify('+1 day')->format('Y-m-d') => 'Mañana',
            default => AgendaFormat::shortDate($event->date),
        };

        return $day.' a las '.AgendaFormat::twelveHour($event->startTime);
    }
}
