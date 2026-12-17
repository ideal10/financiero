<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

/**
 * A daily reminder of a user (legacy table `alertasdiarias`): it shows up
 * every day from $remindFromDate at $remindFromHour until $eventDate.
 */
final readonly class Recordatorio
{
    public const int FIRST_HOUR = 8;

    public const int LAST_HOUR = 17;

    public function __construct(
        public string $eventDate,
        public string $remindFromDate,
        public int $remindFromHour,
        public string $frequency,
        public string $description,
        public ?string $id = null,
        public bool $isActive = true,
    ) {
    }

    /**
     * Maps an `alertasdiarias` row to a reminder.
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row): self
    {
        [$fromDate, $fromTime] = explode(' ', (string) ($row['fechainicio'] ?? '').' ');

        return new self(
            eventDate: (string) $row['fechaevento'],
            remindFromDate: $fromDate,
            remindFromHour: $fromTime !== '' ? (int) $fromTime : self::FIRST_HOUR,
            frequency: (string) ($row['frecuencia'] ?? ''),
            description: (string) ($row['descripcion'] ?? ''),
            id: (string) $row['codigo'],
            isActive: ($row['estado'] ?? '') === 'A',
        );
    }

    /**
     * The `fechainicio` column value ("Y-m-d H:00:00").
     */
    public function remindFrom(): string
    {
        return sprintf('%s %02d:00:00', $this->remindFromDate, $this->remindFromHour);
    }
}
