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
 * Annuls a reserve collection as the switch of teso-buscaReservas-ccpet.php
 * did: the header gets estado N and its lines stay as they are. The legacy
 * switch could also turn it back on, but the search only listed active
 * ones, so that was never reachable and is not ported. New: Anular is on
 * Ver, only an active collection is annulled, and an audit entry "anular"
 * is written.
 */
final class ReservaAnnulment
{
    public const string NOT_ACTIVE = 'Solo se pueden anular las reservas activas.';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @throws InvalidReserva when it does not exist or is not active
     */
    public function annul(int $number, AuditContext $audit): void
    {
        $row = Query::select($this->connection, 'SELECT id_acuerdo, concepto, valor, estado FROM tesoreservas WHERE id = ?', [(string) $number])[0] ?? null;
        if ($row === null) {
            throw new InvalidReserva("La reserva {$number} no existe.");
        }
        if ($row['estado'] !== 'S') {
            throw new InvalidReserva(self::NOT_ACTIVE);
        }

        $this->connection->begin_transaction();
        try {
            Query::execute($this->connection, "UPDATE tesoreservas SET estado = 'N' WHERE id = ?", [(string) $number]);
            (new AuditLog($this->connection))->record(new AuditEntry(
                $audit,
                AuditAction::Annul,
                ReservaRecorder::AUDIT_FUNCTION,
                (string) $number,
                new AuditDetail([
                    'Reserva' => (string) $number,
                    'Acuerdo' => (string) $row['id_acuerdo'],
                    'Concepto' => (string) $row['concepto'],
                    'Valor' => number_format((float) $row['valor'], 2),
                    'Estado' => 'Activo → Anulado',
                ]),
            ));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
