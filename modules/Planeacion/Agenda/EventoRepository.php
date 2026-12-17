<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use App\Query;
use mysqli;

/**
 * Reads and writes the events of the legacy `agenda` table. Every method is
 * scoped to one user (`usrecibe`); events are created as sent by that same
 * user (`usremitente`).
 */
final class EventoRepository
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    public function find(string $user, string $date, string $startTime): ?Evento
    {
        $row = Query::select(
            $this->connection,
            'SELECT * FROM agenda WHERE usrecibe = ? AND fechaevento = ? AND horainicial = ? LIMIT 1',
            [$user, $date, $startTime],
        )[0] ?? null;

        return $row === null ? null : Evento::fromRow($row);
    }

    /**
     * @return list<Evento> ordered by start and end time
     */
    public function on(string $user, string $date): array
    {
        return $this->events(
            'SELECT * FROM agenda WHERE usrecibe = ? AND fechaevento = ? ORDER BY horainicial, horafinal',
            [$user, $date],
        );
    }

    /**
     * Pending events from $today on, soonest first.
     *
     * @return list<Evento>
     */
    public function upcoming(string $user, string $today): array
    {
        return $this->events(
            "SELECT * FROM agenda WHERE usrecibe = ? AND estado = 'A' AND fechaevento >= ? ORDER BY fechaevento, horainicial",
            [$user, $today],
        );
    }

    /**
     * The dates between $from and $to (inclusive) that have an event.
     *
     * @return list<string>
     */
    public function datesWithEvents(string $user, string $from, string $to): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT DISTINCT fechaevento FROM agenda WHERE usrecibe = ? AND fechaevento BETWEEN ? AND ?',
            [$user, $from, $to],
        );

        return array_map(fn (array $row): string => (string) $row['fechaevento'], $rows);
    }

    /**
     * @return array{total: int, overdue: int, pending: int} overdue and
     *                                                       pending count only the events not yet done
     */
    public function counts(string $user, string $today): array
    {
        $row = Query::select(
            $this->connection,
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(estado = 'A' AND fechaevento < ?), 0) AS overdue,
                    COALESCE(SUM(estado = 'A' AND fechaevento >= ?), 0) AS pending
             FROM agenda WHERE usrecibe = ?",
            [$today, $today, $user],
        )[0] ?? [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'overdue' => (int) ($row['overdue'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
        ];
    }

    public function create(string $user, Evento $event): void
    {
        Query::execute(
            $this->connection,
            "INSERT INTO agenda (usremitente, usrecibe, fechaevento, horainicial, horafinal, evento, descripcion, prioridad, tiempoalerta, frecuencia, fechaverificacion, estado)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', 'A')",
            [
                $user, $user, $event->date, $event->startTime, $event->endTime, $event->typeCode,
                $event->description, $event->priorityCode, $event->alertLead(), $event->reminderFrequency,
            ],
        );
    }

    /**
     * Replaces the event that starts on $date at $startTime; its state is kept.
     */
    public function update(string $user, string $date, string $startTime, Evento $event): void
    {
        Query::execute(
            $this->connection,
            'UPDATE agenda SET fechaevento = ?, horainicial = ?, horafinal = ?, evento = ?, descripcion = ?, prioridad = ?, tiempoalerta = ?, frecuencia = ?
             WHERE usrecibe = ? AND fechaevento = ? AND horainicial = ?',
            [
                $event->date, $event->startTime, $event->endTime, $event->typeCode, $event->description,
                $event->priorityCode, $event->alertLead(), $event->reminderFrequency, $user, $date, $startTime,
            ],
        );
    }

    public function delete(string $user, string $date, string $startTime): void
    {
        Query::execute(
            $this->connection,
            'DELETE FROM agenda WHERE usrecibe = ? AND fechaevento = ? AND horainicial = ?',
            [$user, $date, $startTime],
        );
    }

    /**
     * @param  list<scalar>  $parameters
     * @return list<Evento>
     */
    private function events(string $sql, array $parameters): array
    {
        return array_map(Evento::fromRow(...), Query::select($this->connection, $sql, $parameters));
    }
}
