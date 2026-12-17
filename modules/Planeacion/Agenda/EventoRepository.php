<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Reads and writes the events of the legacy `agenda` table. Every method is
 * scoped to one user (`usrecibe`); events are created as sent by that same
 * user (`usremitente`).
 */
final class EventoRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function find(string $user, string $date, string $startTime): ?Evento
    {
        $row = $this->event($user, $date, $startTime)->limit(1)->first();

        return $row === null ? null : Evento::fromRow((array) $row);
    }

    /**
     * @return list<Evento> ordered by start and end time
     */
    public function on(string $user, string $date): array
    {
        return $this->events($this->agenda($user)->where('fechaevento', $date)->orderBy('horainicial')->orderBy('horafinal'));
    }

    /**
     * Pending events from $today on, soonest first.
     *
     * @return list<Evento>
     */
    public function upcoming(string $user, string $today): array
    {
        return $this->events($this->agenda($user)->where('estado', 'A')->where('fechaevento', '>=', $today)->orderBy('fechaevento')->orderBy('horainicial'));
    }

    /**
     * The dates between $from and $to (inclusive) that have an event.
     *
     * @return list<string>
     */
    public function datesWithEvents(string $user, string $from, string $to): array
    {
        return $this->agenda($user)
            ->distinct()
            ->whereBetween('fechaevento', [$from, $to])
            ->pluck('fechaevento')
            ->map(fn (mixed $date): string => (string) $date)
            ->all();
    }

    /**
     * @return array{total: int, overdue: int, pending: int} overdue and
     *                                                       pending count only the events not yet done
     */
    public function counts(string $user, string $today): array
    {
        $row = (array) $this->agenda($user)
            ->selectRaw(
                "COUNT(*) AS total,
                 COALESCE(SUM(estado = 'A' AND fechaevento < ?), 0) AS overdue,
                 COALESCE(SUM(estado = 'A' AND fechaevento >= ?), 0) AS pending",
                [$today, $today],
            )
            ->first();

        return [
            'total' => (int) ($row['total'] ?? 0),
            'overdue' => (int) ($row['overdue'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
        ];
    }

    public function create(string $user, Evento $event): void
    {
        $this->db->table('agenda')->insert([
            'usremitente' => $user,
            'usrecibe' => $user,
            'fechaevento' => $event->date,
            'horainicial' => $event->startTime,
            'horafinal' => $event->endTime,
            'evento' => $event->typeCode,
            'descripcion' => $event->description,
            'prioridad' => $event->priorityCode,
            'tiempoalerta' => $event->alertLead(),
            'frecuencia' => $event->reminderFrequency,
            'fechaverificacion' => '',
            'estado' => 'A',
        ]);
    }

    /**
     * Replaces the event that starts on $date at $startTime; its state is kept.
     */
    public function update(string $user, string $date, string $startTime, Evento $event): void
    {
        $this->event($user, $date, $startTime)->update([
            'fechaevento' => $event->date,
            'horainicial' => $event->startTime,
            'horafinal' => $event->endTime,
            'evento' => $event->typeCode,
            'descripcion' => $event->description,
            'prioridad' => $event->priorityCode,
            'tiempoalerta' => $event->alertLead(),
            'frecuencia' => $event->reminderFrequency,
        ]);
    }

    public function delete(string $user, string $date, string $startTime): void
    {
        $this->event($user, $date, $startTime)->delete();
    }

    /**
     * The user's agenda (events they receive).
     */
    private function agenda(string $user): Builder
    {
        return $this->db->table('agenda')->where('usrecibe', $user);
    }

    /**
     * An event, by its user, date and start time.
     */
    private function event(string $user, string $date, string $startTime): Builder
    {
        return $this->agenda($user)->where('fechaevento', $date)->where('horainicial', $startTime);
    }

    /**
     * @return list<Evento>
     */
    private function events(Builder $query): array
    {
        return $query->get()->map(fn (object $row): Evento => Evento::fromRow((array) $row))->all();
    }
}
