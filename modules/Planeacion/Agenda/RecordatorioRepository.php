<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use App\Query;
use mysqli;

/**
 * Reads and writes the daily reminders of the legacy `alertasdiarias`
 * table, always scoped to one user (`usuario`).
 */
final class RecordatorioRepository
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    public function find(string $user, string $id): ?Recordatorio
    {
        $row = Query::select(
            $this->connection,
            'SELECT * FROM alertasdiarias WHERE codigo = ? AND usuario = ? LIMIT 1',
            [$id, $user],
        )[0] ?? null;

        return $row === null ? null : Recordatorio::fromRow($row);
    }

    /**
     * The active reminders that show up on $date: already started and whose
     * event is still ahead.
     *
     * @return list<Recordatorio>
     */
    public function activeOn(string $user, string $date): array
    {
        $rows = Query::select(
            $this->connection,
            "SELECT * FROM alertasdiarias
             WHERE usuario = ? AND estado = 'A' AND DATE(fechainicio) <= ? AND fechaevento >= ?
             ORDER BY fechainicio",
            [$user, $date, $date],
        );

        return array_map(Recordatorio::fromRow(...), $rows);
    }

    /**
     * Inserts the reminder with the next `codigo` and returns that id.
     */
    public function create(string $user, Recordatorio $reminder): string
    {
        $id = (string) ((int) (Query::select($this->connection, 'SELECT MAX(codigo) AS codigo FROM alertasdiarias')[0]['codigo'] ?? 0) + 1);

        Query::execute(
            $this->connection,
            "INSERT INTO alertasdiarias (codigo, usuario, fechaevento, fechainicio, frecuencia, descripcion, fechaverificacion, estado)
             VALUES (?, ?, ?, ?, ?, ?, '', 'A')",
            [$id, $user, $reminder->eventDate, $reminder->remindFrom(), $reminder->frequency, $reminder->description],
        );

        return $id;
    }

    public function update(string $user, string $id, Recordatorio $reminder): void
    {
        Query::execute(
            $this->connection,
            'UPDATE alertasdiarias SET fechaevento = ?, fechainicio = ?, frecuencia = ?, descripcion = ? WHERE codigo = ? AND usuario = ?',
            [$reminder->eventDate, $reminder->remindFrom(), $reminder->frequency, $reminder->description, $id, $user],
        );
    }
}
