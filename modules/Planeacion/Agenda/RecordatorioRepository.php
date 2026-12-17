<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Reads and writes the daily reminders of the legacy `alertasdiarias`
 * table, always scoped to one user (`usuario`).
 */
final class RecordatorioRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function find(string $user, string $id): ?Recordatorio
    {
        $row = $this->reminder($user, $id)->limit(1)->first();

        return $row === null ? null : Recordatorio::fromRow((array) $row);
    }

    /**
     * The active reminders that show up on $date: already started and whose
     * event is still ahead.
     *
     * @return list<Recordatorio>
     */
    public function activeOn(string $user, string $date): array
    {
        return $this->db->table('alertasdiarias')
            ->where('usuario', $user)
            ->where('estado', 'A')
            ->whereDate('fechainicio', '<=', $date)
            ->where('fechaevento', '>=', $date)
            ->orderBy('fechainicio')
            ->get()
            ->map(fn (object $row): Recordatorio => Recordatorio::fromRow((array) $row))
            ->all();
    }

    /**
     * Inserts the reminder with the next `codigo` and returns that id.
     */
    public function create(string $user, Recordatorio $reminder): string
    {
        $id = (string) ((int) ($this->db->table('alertasdiarias')->max('codigo') ?? 0) + 1);

        $this->db->table('alertasdiarias')->insert([
            'codigo' => $id,
            'usuario' => $user,
            'fechaevento' => $reminder->eventDate,
            'fechainicio' => $reminder->remindFrom(),
            'frecuencia' => $reminder->frequency,
            'descripcion' => $reminder->description,
            'fechaverificacion' => '',
            'estado' => 'A',
        ]);

        return $id;
    }

    public function update(string $user, string $id, Recordatorio $reminder): void
    {
        $this->reminder($user, $id)->update([
            'fechaevento' => $reminder->eventDate,
            'fechainicio' => $reminder->remindFrom(),
            'frecuencia' => $reminder->frequency,
            'descripcion' => $reminder->description,
        ]);
    }

    /**
     * A reminder, by its code and user.
     */
    private function reminder(string $user, string $id): Builder
    {
        return $this->db->table('alertasdiarias')->where('codigo', $id)->where('usuario', $user);
    }
}
