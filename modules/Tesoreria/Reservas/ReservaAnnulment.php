<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Anula una reserva activa: la cabecera queda en N y sus líneas no se tocan.
 * Deja de sumar en la ejecución de ingresos y sus ingresos quedan otra vez por
 * recaudar.
 */
final class ReservaAnnulment
{
    public const string NOT_ACTIVE = 'Solo se pueden anular las reservas activas.';

    public function __construct(private readonly mysqli $connection, private readonly FechaReserva $dates)
    {
    }

    /**
     * @throws InvalidReserva si no existe, no está activa o su fecha está en un periodo cerrado
     */
    public function annul(int $number, AuditContext $audit): void
    {
        $this->connection->begin_transaction();
        try {
            $row = Query::select($this->connection, 'SELECT fecha, concepto, valor, estado FROM tesoreservas WHERE id = ? FOR UPDATE', [(string) $number])[0] ?? null;
            if ($row === null) {
                throw new InvalidReserva("La reserva {$number} no existe.");
            }
            if ($row['estado'] !== ReservaDetail::ACTIVE) {
                throw new InvalidReserva(self::NOT_ACTIVE);
            }
            if (! $this->dates->isOpen((string) $row['fecha'])) {
                throw new InvalidReserva(FechaReserva::CLOSED);
            }
            Query::execute($this->connection, "UPDATE tesoreservas SET estado = 'N' WHERE id = ?", [(string) $number]);
            (new AuditLog($this->connection))->record(new AuditEntry(
                $audit,
                AuditAction::Annul,
                ReservaRecorder::AUDIT_FUNCTION,
                (string) $number,
                new AuditDetail([
                    'Reserva' => (string) $number,
                    'Fecha' => (string) $row['fecha'],
                    'Concepto' => (string) $row['concepto'],
                    'Valor' => number_format((float) $row['valor'], 2),
                    'Estado' => 'Activa → Anulada',
                ]),
            ));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
