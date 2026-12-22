<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use DateTimeImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Mipg\AtencionCiudadano\RadicacionCatalog;

/**
 * Reads the events of the legacy `agenda` table for one person: their own
 * (`usrecibe`) and those they were invited to (`agenda_invitados`) and have
 * not declined. EventoRecorder writes them.
 */
final readonly class EventoRepository
{
    /** An old row whose end time is before its start time ends when it starts. */
    private const string ENDS_AT = 'TIMESTAMP(a.fechaevento, GREATEST(a.horainicial, a.horafinal))';

    public function __construct(private Connection $db)
    {
    }

    /**
     * An event the person has or was invited to, one they declined included.
     */
    public function find(string $user, int $id): ?Evento
    {
        $row = $this->reachable($user)->where('a.id', $id)->first();

        return $row === null ? null : Evento::fromRow((array) $row);
    }

    /**
     * @return list<Evento> ordered by date, start and end time
     */
    public function between(string $user, string $from, string $to): array
    {
        return $this->events($this->agenda($user)->whereBetween('a.fechaevento', [$from, $to]));
    }

    /**
     * Pending events that have not ended at $now, soonest first. One in
     * progress is still listed.
     *
     * @return list<Evento>
     */
    public function upcoming(string $user, DateTimeImmutable $now): array
    {
        return $this->events($this->whereStatus($this->agenda($user), EstadoEvento::Pending, $now));
    }

    /**
     * The invitations to events that have not ended the person has not
     * answered.
     *
     * @return list<Evento>
     */
    public function invitations(string $user, DateTimeImmutable $now): array
    {
        return $this->events($this->whereStatus($this->agenda($user), EstadoEvento::Pending, $now)->where('i.respuesta', RespuestaInvitacion::Pending->value));
    }

    /**
     * @return array{pending: int, overdue: int}
     */
    public function counts(string $user, DateTimeImmutable $now): array
    {
        return [
            'pending' => $this->whereStatus($this->agenda($user), EstadoEvento::Pending, $now)->count(),
            'overdue' => $this->whereStatus($this->agenda($user), EstadoEvento::Overdue, $now)->count(),
        ];
    }

    /**
     * A page of the list: the pending ones soonest first, the rest newest
     * first.
     *
     * @return array{rows: list<Evento>, total: int}
     */
    public function search(string $user, EventoSearch $search, DateTimeImmutable $now): array
    {
        $query = $this->agenda($user)
            ->when($search->type !== '', fn (Builder $query): Builder => $query->where('a.evento', $search->type))
            ->when($search->priority !== '', fn (Builder $query): Builder => $query->where('a.prioridad', $search->priority))
            ->when($search->from !== '', fn (Builder $query): Builder => $query->where('a.fechaevento', '>=', $search->from))
            ->when($search->to !== '', fn (Builder $query): Builder => $query->where('a.fechaevento', '<=', $search->to));
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(fn (Builder $query): Builder => $query->where('a.descripcion', 'like', $like)->orWhere('a.lugar', 'like', $like));
        }
        if ($search->status !== null) {
            $this->whereStatus($query, $search->status, $now);
        }
        $total = $query->count();
        $order = $search->status === EstadoEvento::Pending ? 'asc' : 'desc';
        $rows = $query->orderBy('a.fechaevento', $order)->orderBy('a.horainicial', $order)->orderBy('a.id', $order)
            ->offset(($search->page - 1) * EventoSearch::PER_PAGE)->limit(EventoSearch::PER_PAGE)->get();

        return ['rows' => $rows->map(fn (object $row): Evento => Evento::fromRow((array) $row))->values()->all(), 'total' => $total];
    }

    /**
     * Who was invited to an event and what they answered.
     *
     * @return list<array{document: string, name: string, answer: RespuestaInvitacion}>
     */
    public function guests(int $id): array
    {
        $rows = $this->db->table('agenda_invitados')->select('documento', 'respuesta')->where('agenda_id', $id)->orderBy('id')->get()->all();
        $names = $this->names(array_map(fn (object $row): string => (string) $row->documento, $rows));

        return array_map(fn (object $row): array => [
            'document' => (string) $row->documento,
            'name' => $names[(string) $row->documento] ?? (string) $row->documento,
            'answer' => RespuestaInvitacion::from((string) $row->respuesta),
        ], $rows);
    }

    /**
     * @param  list<string>  $documents
     * @return array<array-key, string> document => name
     */
    public function names(array $documents): array
    {
        return $this->db->table('terceros as t')->select('t.cedulanit')->selectRaw(RadicacionCatalog::PERSON_NAME.' AS nombre')
            ->whereIn('t.cedulanit', array_values(array_unique($documents)))->get()
            ->mapWithKeys(fn (object $row): array => [(string) $row->cedulanit => trim((string) $row->nombre)])->all();
    }

    private function reachable(string $user): Builder
    {
        return $this->db->table('agenda as a')
            ->leftJoin('agenda_invitados as i', fn ($join) => $join->on('i.agenda_id', '=', 'a.id')->where('i.documento', '=', $user))
            ->select('a.*', 'i.respuesta')
            ->where(fn (Builder $query): Builder => $query->where('a.usrecibe', $user)->orWhereNotNull('i.id'));
    }

    private function agenda(string $user): Builder
    {
        return $this->reachable($user)
            ->where(fn (Builder $query): Builder => $query->whereNull('i.id')->orWhere('i.respuesta', '<>', RespuestaInvitacion::Declined->value));
    }

    /** The rule of Evento::status(), in SQL. */
    private function whereStatus(Builder $query, EstadoEvento $status, DateTimeImmutable $now): Builder
    {
        $at = $now->format('Y-m-d H:i:s');

        return match ($status) {
            EstadoEvento::Pending => $query->where('a.estado', 'A')->whereRaw(self::ENDS_AT.' > ?', [$at]),
            EstadoEvento::Overdue => $query->where('a.estado', 'A')->whereNull('i.id')->whereRaw(self::ENDS_AT.' <= ?', [$at]),
            EstadoEvento::Done => $query->where(fn (Builder $done): Builder => $done->where('a.estado', '<>', 'A')
                ->orWhere(fn (Builder $over): Builder => $over->whereNotNull('i.id')->whereRaw(self::ENDS_AT.' <= ?', [$at]))),
        };
    }

    /**
     * @return list<Evento>
     */
    private function events(Builder $query): array
    {
        return $query->orderBy('a.fechaevento')->orderBy('a.horainicial')->orderBy('a.horafinal')->orderBy('a.id')->get()
            ->map(fn (object $row): Evento => Evento::fromRow((array) $row))->values()->all();
    }
}
