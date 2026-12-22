<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Reads the daily reminders of the legacy `alertasdiarias` table, always of
 * one user (`usuario`). RecordatorioRecorder writes them.
 */
final readonly class RecordatorioRepository
{
    public function __construct(private Connection $db)
    {
    }

    public function find(string $user, string $id): ?Recordatorio
    {
        $row = $this->reminders($user)->where('codigo', $id)->first();

        return $row === null ? null : Recordatorio::fromRow((array) $row);
    }

    /**
     * Every reminder of the user: the active ones first, the closest event
     * first, and then the done ones, newest first.
     *
     * @return list<Recordatorio>
     */
    public function all(string $user): array
    {
        $reminders = $this->get($this->reminders($user)->orderBy('fechaevento')->orderBy('codigo'));

        return [
            ...array_filter($reminders, fn (Recordatorio $reminder): bool => $reminder->isActive),
            ...array_reverse(array_filter($reminders, fn (Recordatorio $reminder): bool => ! $reminder->isActive)),
        ];
    }

    /**
     * The active reminders that show up on $date: already started and whose
     * event is still ahead.
     *
     * @return list<Recordatorio>
     */
    public function activeOn(string $user, string $date): array
    {
        return $this->get($this->reminders($user)->where('estado', 'A')->whereDate('fechainicio', '<=', $date)->where('fechaevento', '>=', $date)->orderBy('fechainicio'));
    }

    private function reminders(string $user): Builder
    {
        return $this->db->table('alertasdiarias')->where('usuario', $user);
    }

    /**
     * @return list<Recordatorio>
     */
    private function get(Builder $query): array
    {
        return $query->get()->map(fn (object $row): Recordatorio => Recordatorio::fromRow((array) $row))->values()->all();
    }
}
