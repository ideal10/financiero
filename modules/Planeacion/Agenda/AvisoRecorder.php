<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use DateTimeImmutable;
use Illuminate\Database\Connection;

/**
 * The notices waiting for a person at a given time. Handing one over marks
 * it as shown, so another tab does not repeat it; it comes back with its
 * frequency. It does what alertas.php meant to, from every page.
 *
 * An event is announced from its notice time until it ends, and a reminder
 * every day between its hour and LAST_HOUR, until the day of its event.
 */
final readonly class AvisoRecorder
{
    /** Daily reminders stop at this time, as in alertas.php. */
    private const string LAST_HOUR = '20:00:00';

    public function __construct(private Connection $db, private EventoRepository $events)
    {
    }

    /**
     * @return list<Aviso>
     */
    public function take(string $user, DateTimeImmutable $now): array
    {
        return $user === '' ? [] : [...$this->invitations($user, $now), ...$this->upcoming($user, $now), ...$this->reminders($user, $now)];
    }

    /**
     * @return list<Aviso>
     */
    private function invitations(string $user, DateTimeImmutable $now): array
    {
        $pending = array_column($this->events->invitations($user, $now), null, 'id');
        $fresh = $this->db->table('agenda_invitados')->whereIn('agenda_id', array_keys($pending))->where('documento', $user)->whereNull('invitacion_avisada')->pluck('agenda_id')->all();
        $names = $fresh === [] ? [] : $this->events->names(array_values(array_map(fn (Evento $event): string => $event->owner, $pending)));

        $notices = [];
        $announced = [];
        foreach (array_map(intval(...), $fresh) as $id) {
            $this->db->table('agenda_invitados')->where('agenda_id', $id)->where('documento', $user)->update(['invitacion_avisada' => $now->format('Y-m-d H:i:s')]);
            $event = $pending[$id];
            // One notice for a whole series.
            if ($event->series === null || ! isset($announced[$event->series])) {
                $notices[] = Aviso::invitation($event, $names[$event->owner] ?? $event->owner);
                $announced[$event->series ?? 0] = true;
            }
        }

        return $notices;
    }

    /**
     * @return list<Aviso>
     */
    private function upcoming(string $user, DateTimeImmutable $now): array
    {
        $notices = [];
        foreach ($this->events->upcoming($user, $now) as $event) {
            if ($event->noticeMinutes === null || $event->startsAt()->modify("-{$event->noticeMinutes} minutes") > $now) {
                continue;
            }
            $query = $event->isOwn()
                ? $this->db->table('agenda')->where('id', $event->id)
                : $this->db->table('agenda_invitados')->where('agenda_id', $event->id)->where('documento', $user);
            $column = $event->isOwn() ? 'fechaverificacion' : 'avisado';
            $last = $query->clone()->value($column);
            if ($last !== null && ! self::isTimeAgain((string) $last, $event->noticeEvery, $now)) {
                continue;
            }
            if ($query->where($column, $last)->update([$column => $now->format('Y-m-d H:i:s')]) === 1) {
                $notices[] = Aviso::event($event, $now);
            }
        }

        return $notices;
    }

    /**
     * @return list<Aviso>
     */
    private function reminders(string $user, DateTimeImmutable $now): array
    {
        $time = $now->format('H:i:s');
        $today = $now->format('Y-m-d');
        $rows = $this->db->table('alertasdiarias')->where('usuario', $user)->where('estado', 'A')
            ->where('fechainicio', '<=', $now->format('Y-m-d H:i:s'))->where('fechaevento', '>=', $today)
            ->whereRaw('TIME(fechainicio) <= ?', [$time])->orderBy('fechainicio')->get();

        $notices = [];
        foreach ($time > self::LAST_HOUR ? [] : $rows as $row) {
            $last = $row->fechaverificacion;
            if ($last !== null && str_starts_with((string) $last, $today) && ! self::isTimeAgain((string) $last, (string) $row->frecuencia, $now)) {
                continue;
            }
            $marked = $this->db->table('alertasdiarias')->where('codigo', $row->codigo)->where('usuario', $user)->where('fechaverificacion', $last)
                ->update(['fechaverificacion' => $now->format('Y-m-d H:i:s')]);
            if ($marked === 1) {
                $notices[] = Aviso::reminder(Recordatorio::fromRow((array) $row));
            }
        }

        return $notices;
    }

    private static function isTimeAgain(string $last, string $every, DateTimeImmutable $now): bool
    {
        return $every !== '' && AgendaTime::minutes($every) > 0 && $now >= (new DateTimeImmutable($last, $now->getTimezone()))->modify('+'.AgendaTime::minutes($every).' minutes');
    }
}
