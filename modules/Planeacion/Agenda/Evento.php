<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use DateTimeImmutable;
use DateTimeZone;

/**
 * One event of the legacy table `agenda`, as one person sees it: their own,
 * or one they were invited to ($answer).
 */
final readonly class Evento
{
    /**
     * @param  int|null  $noticeMinutes  how long before the start it is announced; null for never
     * @param  string  $noticeEvery  "HH:MM", how often it is announced again until it ends; '' for once
     * @param  string  $owner  document of whose agenda it is (`usrecibe`)
     * @param  int|null  $series  what the events of one repetition share
     * @param  RespuestaInvitacion|null  $answer  null when it is the person's own
     */
    public function __construct(
        public string $date,
        public string $startTime,
        public string $endTime,
        public string $typeCode,
        public string $priorityCode,
        public string $description,
        public string $place = '',
        public string $link = '',
        public ?int $noticeMinutes = null,
        public string $noticeEvery = '',
        public bool $isPending = true,
        public int $id = 0,
        public string $owner = '',
        public ?int $series = null,
        public ?RespuestaInvitacion $answer = null,
    ) {
    }

    /**
     * Maps an `agenda` row, with the `respuesta` of the guest who reads it.
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            date: (string) $row['fechaevento'],
            startTime: substr((string) $row['horainicial'], 0, 8),
            endTime: substr((string) $row['horafinal'], 0, 8),
            typeCode: (string) ($row['evento'] ?? ''),
            priorityCode: (string) ($row['prioridad'] ?? ''),
            description: (string) ($row['descripcion'] ?? ''),
            place: (string) ($row['lugar'] ?? ''),
            link: (string) ($row['enlace'] ?? ''),
            noticeMinutes: isset($row['aviso_minutos']) ? (int) $row['aviso_minutos'] : null,
            noticeEvery: (string) ($row['frecuencia'] ?? ''),
            isPending: ($row['estado'] ?? '') === 'A',
            id: (int) ($row['id'] ?? 0),
            owner: (string) ($row['usrecibe'] ?? ''),
            series: isset($row['serie']) ? (int) $row['serie'] : null,
            answer: RespuestaInvitacion::tryFrom((string) ($row['respuesta'] ?? '')),
        );
    }

    public function startMinutes(): int
    {
        return AgendaTime::minutes($this->startTime);
    }

    public function endMinutes(): int
    {
        return AgendaTime::minutes($this->endTime);
    }

    public function startsAt(): DateTimeImmutable
    {
        return new DateTimeImmutable($this->date.' '.$this->startTime, new DateTimeZone(AgendaTime::TIME_ZONE));
    }

    /**
     * When the event is over, in Colombian time. An old row whose end time
     * is before its start time ends when it starts.
     */
    public function endsAt(): DateTimeImmutable
    {
        return new DateTimeImmutable($this->date.' '.max($this->startTime, $this->endTime), new DateTimeZone(AgendaTime::TIME_ZONE));
    }

    public function isOwn(): bool
    {
        return $this->answer === null;
    }

    public function status(DateTimeImmutable $now): EstadoEvento
    {
        return match (true) {
            ! $this->isPending => EstadoEvento::Done,
            $this->endsAt() > $now => EstadoEvento::Pending,
            default => $this->isOwn() ? EstadoEvento::Overdue : EstadoEvento::Done,
        };
    }
}
