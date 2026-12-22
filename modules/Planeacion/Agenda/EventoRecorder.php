<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Query;
use DateTimeImmutable;
use mysqli;

/**
 * Writes the events of the agenda (`agenda`) and their guests
 * (`agenda_invitados`). Only its owner changes an event; a guest accepts or
 * declines it. Every write is audited in its transaction.
 *
 * With $following a change also reaches the later pending events of its
 * series. Moving an event asks its guests again and lets it be announced
 * again.
 */
final readonly class EventoRecorder
{
    public const string AUDIT_FUNCTION = 'Agenda';

    public const string NOT_YOURS = 'El evento no existe o no es de su agenda.';

    private EscrituraAgenda $writer;

    public function __construct(private mysqli $connection, private AgendaCatalog $catalog)
    {
        $this->writer = new EscrituraAgenda($connection, self::AUDIT_FUNCTION);
    }

    /**
     * Saves the event and its repetitions.
     *
     * @return int the id of the first
     */
    public function create(string $user, EventoInput $input, AuditContext $audit): int
    {
        return $this->writer->transaction(function () use ($user, $input, $audit): int {
            $first = 0;
            foreach ($input->dates as $date) {
                Query::execute(
                    $this->connection,
                    "INSERT INTO agenda (usremitente, usrecibe, tiempoalerta, fechaverificacion, estado, serie, fechaevento, horainicial, horafinal, evento, prioridad, descripcion, lugar, enlace, aviso_minutos, frecuencia)
                     VALUES (?, ?, '', NULL, 'A', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$user, $user, $first ?: null, $date, ...self::values($input->event)],
                );
                $id = (int) $this->connection->insert_id;
                if ($first === 0) {
                    $first = $id;
                    if (count($input->dates) > 1) {
                        Query::execute($this->connection, 'UPDATE agenda SET serie = ? WHERE id = ?', [$id, $id]);
                    }
                }
                $this->invite($id, $input->guests);
            }
            $this->writer->audit($audit, AuditAction::Create, $first, new AuditDetail([
                'Evento' => (string) $first,
                ...$this->fields($first),
                'Se repite' => count($input->dates) > 1 ? count($input->dates).' eventos, hasta el '.$input->dates[count($input->dates) - 1] : 'No',
            ], $input->guests === [] ? [] : ['Invitado'], array_map(fn (string $guest): array => [$guest], $input->guests)));

            return $first;
        });
    }

    /**
     * @param  bool  $following  the later pending events of its series take the
     *                           same data and move by the same number of days
     *
     * @throws InvalidAgendaInput
     */
    public function update(string $user, int $id, EventoInput $input, bool $following, AuditContext $audit): void
    {
        $this->writer->transaction(function () use ($user, $id, $input, $following, $audit): void {
            $current = $this->locked($user, $id);
            $before = $this->fields($id);
            $guestsBefore = $this->guests($id);
            $days = (int) new DateTimeImmutable($current->date)->diff(new DateTimeImmutable($input->event->date))->format('%r%a');

            $targets = $following ? $this->following($current) : [$current];
            foreach ($targets as $event) {
                $date = (new DateTimeImmutable($event->date))->modify(sprintf('%+d days', $days))->format('Y-m-d');
                $isMoved = $date !== $event->date || $input->event->startTime !== $event->startTime;
                Query::execute(
                    $this->connection,
                    'UPDATE agenda SET fechaevento = ?, horainicial = ?, horafinal = ?, evento = ?, prioridad = ?, descripcion = ?, lugar = ?, enlace = ?, aviso_minutos = ?, frecuencia = ? WHERE id = ?',
                    [$date, ...self::values($input->event), $event->id],
                );
                if ($isMoved || $input->event->noticeMinutes !== $event->noticeMinutes) {
                    $this->announceAgain($event->id);
                }
                $guests = $this->guests($event->id);
                foreach (array_diff($guests, $input->guests) as $guest) {
                    Query::execute($this->connection, 'DELETE FROM agenda_invitados WHERE agenda_id = ? AND documento = ?', [$event->id, $guest]);
                }
                if ($isMoved) {
                    $this->askAgain($event->id);
                }
                $this->invite($event->id, array_values(array_diff($input->guests, $guests)));
            }
            $this->writer->audit($audit, AuditAction::Edit, $id, AuditDetail::changes(
                self::context($id, count($targets)),
                $before,
                $this->fields($id),
                ['Invitado'],
                array_map(fn (string $guest): array => [$guest], $guestsBefore),
                array_map(fn (string $guest): array => [$guest], $this->guests($id)),
            ));
        });
    }

    /**
     * Marks the event as done, or as pending again.
     *
     * @throws InvalidAgendaInput
     */
    public function setDone(string $user, int $id, bool $done, AuditContext $audit): void
    {
        $this->writer->transaction(function () use ($user, $id, $done, $audit): void {
            $this->locked($user, $id);
            $before = $this->fields($id);
            Query::execute($this->connection, 'UPDATE agenda SET estado = ? WHERE id = ?', [$done ? 'C' : 'A', $id]);
            $this->writer->audit($audit, AuditAction::Edit, $id, AuditDetail::changes([...self::context($id, 1), 'Descripción del evento' => $before['Descripción']], $before, $this->fields($id)));
        });
    }

    /**
     * Moves a pending event to later, with the same length.
     *
     * @throws InvalidAgendaInput
     */
    public function postpone(string $user, int $id, string $date, string $startTime, DateTimeImmutable $now, AuditContext $audit): void
    {
        $this->writer->transaction(function () use ($user, $id, $date, $startTime, $now, $audit): void {
            $event = $this->locked($user, $id);
            if (! $event->isPending) {
                throw new InvalidAgendaInput('El evento ya está cumplido. Ábralo de nuevo para aplazarlo.');
            }
            if ($date.' '.$startTime <= $now->format('Y-m-d H:i:s')) {
                throw new InvalidAgendaInput('La nueva hora debe ser posterior a la actual.');
            }
            $start = new DateTimeImmutable($date.' '.$startTime);
            $end = $start->modify('+'.max(0, $event->endMinutes() - $event->startMinutes()).' minutes');
            if ($end->format('Y-m-d') !== $date) {
                throw new InvalidAgendaInput('El evento terminaría al día siguiente. Escoja una hora más temprana.');
            }

            $before = $this->fields($id);
            Query::execute($this->connection, 'UPDATE agenda SET fechaevento = ?, horainicial = ?, horafinal = ? WHERE id = ?', [$date, $startTime, $end->format('H:i:s'), $id]);
            $this->announceAgain($id);
            $this->askAgain($id);
            $this->writer->audit($audit, AuditAction::Edit, $id, AuditDetail::changes([...self::context($id, 1), 'Descripción del evento' => $before['Descripción']], $before, $this->fields($id)));
        });
    }

    /**
     * @param  bool  $following  the later pending events of its series too
     *
     * @throws InvalidAgendaInput
     */
    public function delete(string $user, int $id, bool $following, AuditContext $audit): void
    {
        $this->writer->transaction(function () use ($user, $id, $following, $audit): void {
            $current = $this->locked($user, $id);
            $fields = $this->fields($id);
            $targets = $following ? $this->following($current) : [$current];
            foreach ($targets as $event) {
                Query::execute($this->connection, 'DELETE FROM agenda_invitados WHERE agenda_id = ?', [$event->id]);
                Query::execute($this->connection, 'DELETE FROM agenda WHERE id = ?', [$event->id]);
            }
            $this->writer->audit($audit, AuditAction::Delete, $id, new AuditDetail([...self::context($id, count($targets)), ...$fields]));
        });
    }

    /**
     * What a guest answers; they may change it until the event ends.
     *
     * @param  bool  $following  the later events of its series they were invited to, too
     *
     * @throws InvalidAgendaInput
     */
    public function answer(string $guest, int $id, bool $accepts, bool $following, DateTimeImmutable $now, AuditContext $audit): void
    {
        $this->writer->transaction(function () use ($guest, $id, $accepts, $following, $now, $audit): void {
            $row = $this->writer->one('SELECT a.*, i.respuesta FROM agenda a INNER JOIN agenda_invitados i ON i.agenda_id = a.id WHERE a.id = ? AND i.documento = ? FOR UPDATE', [$id, $guest])
                ?? throw new InvalidAgendaInput('La invitación no existe. Actualice la agenda.');
            $event = Evento::fromRow($row);
            if ($event->status($now) !== EstadoEvento::Pending) {
                throw new InvalidAgendaInput('El evento ya pasó.');
            }
            $answer = $accepts ? RespuestaInvitacion::Accepted : RespuestaInvitacion::Declined;
            $targets = $following ? $this->following($event) : [$event];
            foreach ($targets as $target) {
                Query::execute($this->connection, 'UPDATE agenda_invitados SET respuesta = ?, respondido = ? WHERE agenda_id = ? AND documento = ?', [$answer->value, $now->format('Y-m-d H:i:s'), $target->id, $guest]);
            }
            $this->writer->audit($audit, AuditAction::Edit, $id, AuditDetail::changes(
                [...self::context($id, count($targets)), 'Descripción' => $event->description, 'Invitado' => $guest],
                ['Respuesta' => $event->answer?->label() ?? ''],
                ['Respuesta' => $answer->label()],
            ));
        });
    }

    /**
     * horainicial, horafinal, evento, prioridad, descripcion, lugar, enlace,
     * aviso_minutos and frecuencia.
     *
     * @return list<string|int|null>
     */
    private static function values(Evento $event): array
    {
        return [$event->startTime, $event->endTime, $event->typeCode, $event->priorityCode, $event->description, $event->place, $event->link, $event->noticeMinutes, $event->noticeEvery];
    }

    /**
     * The owner's event, locked until the transaction ends.
     *
     * @throws InvalidAgendaInput
     */
    private function locked(string $user, int $id): Evento
    {
        $row = $this->writer->one('SELECT * FROM agenda WHERE id = ? AND usrecibe = ? FOR UPDATE', [$id, $user]);

        return $row === null ? throw new InvalidAgendaInput(self::NOT_YOURS) : Evento::fromRow($row);
    }

    /**
     * The event and the later pending ones of its series.
     *
     * @return non-empty-list<Evento>
     */
    private function following(Evento $event): array
    {
        $rows = $event->series === null ? [] : Query::select(
            $this->connection,
            "SELECT * FROM agenda WHERE serie = ? AND usrecibe = ? AND estado = 'A' AND id <> ? AND fechaevento > ? ORDER BY fechaevento, id FOR UPDATE",
            [$event->series, $event->owner, $event->id, $event->date],
        );

        return [$event, ...array_map(Evento::fromRow(...), $rows)];
    }

    /**
     * @param  list<string>  $guests
     */
    private function invite(int $id, array $guests): void
    {
        foreach ($guests as $guest) {
            Query::execute($this->connection, 'INSERT INTO agenda_invitados (agenda_id, documento) VALUES (?, ?)', [$id, $guest]);
        }
    }

    /**
     * @return list<string>
     */
    private function guests(int $id): array
    {
        return array_map(fn (array $row): string => (string) $row['documento'], Query::select($this->connection, 'SELECT documento FROM agenda_invitados WHERE agenda_id = ? ORDER BY id', [$id]));
    }

    private function announceAgain(int $id): void
    {
        Query::execute($this->connection, 'UPDATE agenda SET fechaverificacion = NULL WHERE id = ?', [$id]);
        Query::execute($this->connection, 'UPDATE agenda_invitados SET avisado = NULL WHERE agenda_id = ?', [$id]);
    }

    private function askAgain(int $id): void
    {
        Query::execute($this->connection, "UPDATE agenda_invitados SET respuesta = 'pendiente', respondido = NULL, invitacion_avisada = NULL WHERE agenda_id = ?", [$id]);
    }

    /**
     * @return array<string, string>
     */
    private static function context(int $id, int $events): array
    {
        return ['Evento' => (string) $id, ...($events > 1 ? ['Alcance' => "Este y los siguientes ({$events} eventos)"] : [])];
    }

    /**
     * @return array<string, string> label => value, as staff read them
     */
    private function fields(int $id): array
    {
        $event = Evento::fromRow($this->writer->one('SELECT * FROM agenda WHERE id = ?', [$id]) ?? []);

        return [
            'Fecha' => $event->date,
            'Hora inicial' => substr($event->startTime, 0, 5),
            'Hora final' => substr($event->endTime, 0, 5),
            'Tipo' => $this->catalog->eventTypes()[$event->typeCode]->label ?? $event->typeCode,
            'Prioridad' => $this->catalog->priorities()[$event->priorityCode]->label ?? $event->priorityCode,
            'Descripción' => $event->description,
            'Lugar' => $event->place,
            'Enlace' => $event->link,
            'Aviso' => $event->noticeMinutes === null ? 'No' : AgendaTime::noticeLabel($event->noticeMinutes).($event->noticeEvery === '' ? '' : ', cada '.$event->noticeEvery),
            'Estado' => $event->isPending ? 'Pendiente' : 'Cumplido',
        ];
    }
}
