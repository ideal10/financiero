<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

/**
 * Validates the reminder form of plan-agendarecordatorio.php.
 */
final class RecordatorioInput
{
    public const int MAX_DESCRIPTION_LENGTH = 200;

    /**
     * @param  array<string, mixed>  $input  the posted fields: event_date,
     *                                       remind_from_date, remind_from_hour, frequency and description
     *
     * @throws InvalidAgendaInput
     */
    public static function parse(array $input): Recordatorio
    {
        $eventDate = AgendaTime::date($input['event_date'] ?? null);
        $remindFromDate = AgendaTime::date($input['remind_from_date'] ?? null);
        $remindFromHour = (int) ($input['remind_from_hour'] ?? 0);
        $frequency = (string) ($input['frequency'] ?? '');
        $description = trim((string) ($input['description'] ?? ''));

        if ($eventDate === null || $remindFromDate === null
            || $remindFromHour < Recordatorio::FIRST_HOUR || $remindFromHour > Recordatorio::LAST_HOUR
            || ! in_array($frequency, AgendaTime::reminderFrequencies(), true) || $description === '') {
            throw new InvalidAgendaInput('Todos los campos son obligatorios.');
        }

        if ($remindFromDate > $eventDate) {
            throw new InvalidAgendaInput('La fecha desde la que se recuerda no puede ser posterior a la fecha del evento.');
        }

        if (mb_strlen($description) > self::MAX_DESCRIPTION_LENGTH) {
            throw new InvalidAgendaInput('La descripción admite máximo '.self::MAX_DESCRIPTION_LENGTH.' caracteres.');
        }

        return new Recordatorio(
            eventDate: $eventDate,
            remindFromDate: $remindFromDate,
            remindFromHour: $remindFromHour,
            frequency: $frequency,
            description: $description,
        );
    }
}
