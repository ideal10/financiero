<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

/**
 * Validates the event form of plan-agendaevento.php.
 */
final class EventoInput
{
    public const int MAX_DESCRIPTION_LENGTH = 200;

    public const int MAX_ALERT_MONTHS = 99;

    public const int MAX_ALERT_DAYS = 31;

    /**
     * @param  array<string, mixed>  $input  the posted fields: date, start_time,
     *                                       end_time, type, priority, frequency, description, alert_months and
     *                                       alert_days
     * @param  array<string, DomainValue>  $eventTypes
     * @param  array<string, DomainValue>  $priorities
     *
     * @throws InvalidAgendaInput
     */
    public static function parse(array $input, array $eventTypes, array $priorities): Evento
    {
        $date = AgendaTime::date($input['date'] ?? null);
        $startTime = AgendaTime::time($input['start_time'] ?? null);
        $endTime = AgendaTime::time($input['end_time'] ?? null);
        $type = (string) ($input['type'] ?? '');
        $priority = (string) ($input['priority'] ?? '');
        $frequency = (string) ($input['frequency'] ?? '');
        $description = trim((string) ($input['description'] ?? ''));

        if ($date === null || $startTime === null || $endTime === null
            || ! isset($eventTypes[$type]) || ! isset($priorities[$priority])
            || ! in_array($frequency, AgendaTime::reminderFrequencies(), true) || $description === '') {
            throw new InvalidAgendaInput('Todos los campos son obligatorios.');
        }

        if (AgendaTime::minutes($endTime) < AgendaTime::minutes($startTime)) {
            throw new InvalidAgendaInput('La hora final no puede ser anterior a la hora de inicio.');
        }

        if (mb_strlen($description) > self::MAX_DESCRIPTION_LENGTH) {
            throw new InvalidAgendaInput('La descripción admite máximo '.self::MAX_DESCRIPTION_LENGTH.' caracteres.');
        }

        return new Evento(
            date: $date,
            startTime: $startTime,
            endTime: $endTime,
            typeCode: $type,
            priorityCode: $priority,
            description: $description,
            alertMonthsBefore: max(0, min(self::MAX_ALERT_MONTHS, (int) ($input['alert_months'] ?? 0))),
            alertDaysBefore: max(0, min(self::MAX_ALERT_DAYS, (int) ($input['alert_days'] ?? 0))),
            reminderFrequency: $frequency,
        );
    }
}
