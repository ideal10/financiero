<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

/**
 * One event of a user's agenda (legacy table `agenda`).
 *
 * The table has no id: an event is identified by the user who receives it,
 * its date and its start time.
 */
final readonly class Evento
{
    public function __construct(
        public string $date,
        public string $startTime,
        public string $endTime,
        public string $typeCode,
        public string $priorityCode,
        public string $description,
        public int $alertMonthsBefore,
        public int $alertDaysBefore,
        public string $reminderFrequency,
        public bool $isPending = true,
    ) {
    }

    /**
     * Maps an `agenda` row to an event.
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row): self
    {
        $alertLead = explode(':', (string) ($row['tiempoalerta'] ?? '').':0');

        return new self(
            date: (string) $row['fechaevento'],
            startTime: substr((string) $row['horainicial'], 0, 8),
            endTime: substr((string) $row['horafinal'], 0, 8),
            typeCode: (string) ($row['evento'] ?? ''),
            priorityCode: (string) ($row['prioridad'] ?? ''),
            description: (string) ($row['descripcion'] ?? ''),
            alertMonthsBefore: (int) $alertLead[0],
            alertDaysBefore: (int) $alertLead[1],
            reminderFrequency: (string) ($row['frecuencia'] ?? ''),
            isPending: ($row['estado'] ?? '') === 'A',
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

    /**
     * The `tiempoalerta` column value ("months:days").
     */
    public function alertLead(): string
    {
        return $this->alertMonthsBefore.':'.$this->alertDaysBefore;
    }
}
