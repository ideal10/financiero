<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Query;
use mysqli;

/**
 * Writes the daily reminders (`alertasdiarias`), each only by its user: the
 * legacy searches finished and deleted them by their code alone.
 */
final readonly class RecordatorioRecorder
{
    public const string AUDIT_FUNCTION = 'Recordatorios de la agenda';

    private EscrituraAgenda $writer;

    public function __construct(private mysqli $connection)
    {
        $this->writer = new EscrituraAgenda($connection, self::AUDIT_FUNCTION);
    }

    /**
     * @return string its code
     */
    public function create(string $user, Recordatorio $reminder, AuditContext $audit): string
    {
        return $this->writer->transaction(function () use ($user, $reminder, $audit): string {
            $id = (string) ($this->writer->one('SELECT COALESCE(MAX(codigo), 0) + 1 AS siguiente FROM alertasdiarias FOR UPDATE')['siguiente'] ?? 1);
            Query::execute(
                $this->connection,
                "INSERT INTO alertasdiarias (codigo, usuario, fechaevento, fechainicio, frecuencia, descripcion, fechaverificacion, estado) VALUES (?, ?, ?, ?, ?, ?, NULL, 'A')",
                [$id, $user, $reminder->eventDate, $reminder->remindFrom(), $reminder->frequency, $reminder->description],
            );
            $this->writer->audit($audit, AuditAction::Create, (int) $id, new AuditDetail(['Recordatorio' => $id, ...$this->fields($user, $id)]));

            return $id;
        });
    }

    /**
     * @throws InvalidAgendaInput
     */
    public function update(string $user, string $id, Recordatorio $reminder, AuditContext $audit): void
    {
        $this->change($user, $id, $audit, fn () => Query::execute(
            $this->connection,
            'UPDATE alertasdiarias SET fechaevento = ?, fechainicio = ?, frecuencia = ?, descripcion = ?, fechaverificacion = NULL WHERE codigo = ? AND usuario = ?',
            [$reminder->eventDate, $reminder->remindFrom(), $reminder->frequency, $reminder->description, $id, $user],
        ));
    }

    /**
     * Marks it as done, or as active again.
     *
     * @throws InvalidAgendaInput
     */
    public function setDone(string $user, string $id, bool $done, AuditContext $audit): void
    {
        $this->change($user, $id, $audit, fn () => Query::execute($this->connection, 'UPDATE alertasdiarias SET estado = ? WHERE codigo = ? AND usuario = ?', [$done ? 'C' : 'A', $id, $user]));
    }

    /**
     * @throws InvalidAgendaInput
     */
    public function delete(string $user, string $id, AuditContext $audit): void
    {
        $this->writer->transaction(function () use ($user, $id, $audit): void {
            $fields = $this->fields($user, $id);
            Query::execute($this->connection, 'DELETE FROM alertasdiarias WHERE codigo = ? AND usuario = ?', [$id, $user]);
            $this->writer->audit($audit, AuditAction::Delete, (int) $id, new AuditDetail(['Recordatorio' => $id, ...$fields]));
        });
    }

    /**
     * @param  callable(): mixed  $write
     */
    private function change(string $user, string $id, AuditContext $audit, callable $write): void
    {
        $this->writer->transaction(function () use ($user, $id, $audit, $write): void {
            $before = $this->fields($user, $id);
            $write();
            $this->writer->audit($audit, AuditAction::Edit, (int) $id, AuditDetail::changes(['Recordatorio' => $id], $before, $this->fields($user, $id)));
        });
    }

    /**
     * @return array<string, string>
     *
     * @throws InvalidAgendaInput when it is not the user's
     */
    private function fields(string $user, string $id): array
    {
        $row = $this->writer->one('SELECT * FROM alertasdiarias WHERE codigo = ? AND usuario = ? FOR UPDATE', [$id, $user])
            ?? throw new InvalidAgendaInput('El recordatorio no existe o no es suyo.');
        $reminder = Recordatorio::fromRow($row);

        return [
            'Fecha del evento' => $reminder->eventDate,
            'Recordar desde' => substr($reminder->remindFrom(), 0, 16),
            'Cada' => $reminder->frequency,
            'Descripción' => $reminder->description,
            'Estado' => $reminder->isActive ? 'Activo' : 'Cumplido',
        ];
    }
}
