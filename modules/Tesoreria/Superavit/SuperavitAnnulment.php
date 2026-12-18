<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Annuls a surplus as the switch of teso-buscaSuperavit-ccpet.php did: the
 * header gets estado N and its lines stay as they are. The legacy switch
 * could also turn it back on, but the search only listed active ones, so
 * that was never reachable and is not ported. New: only an active surplus
 * is annulled, and an audit entry "anular" is written.
 */
final class SuperavitAnnulment
{
    public const string NOT_ACTIVE = 'Solo se pueden anular los superávit activos.';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @throws InvalidSuperavit when it does not exist or is not active
     */
    public function annul(int $number, AuditContext $audit): void
    {
        $row = Query::select($this->connection, 'SELECT id_acuerdo, concepto, valor, estado FROM tesosuperavit WHERE id = ?', [(string) $number])[0] ?? null;
        if ($row === null) {
            throw new InvalidSuperavit("El superávit {$number} no existe.");
        }
        if ($row['estado'] !== 'S') {
            throw new InvalidSuperavit(self::NOT_ACTIVE);
        }

        $this->connection->begin_transaction();
        try {
            Query::execute($this->connection, "UPDATE tesosuperavit SET estado = 'N' WHERE id = ?", [(string) $number]);
            (new AuditLog($this->connection))->record(new AuditEntry(
                $audit,
                AuditAction::Annul,
                SuperavitRecorder::AUDIT_FUNCTION,
                (string) $number,
                new AuditDetail([
                    'Superávit' => (string) $number,
                    'Acuerdo' => (string) $row['id_acuerdo'],
                    'Concepto' => (string) $row['concepto'],
                    'Valor' => number_format((float) $row['valor'], 2),
                ]),
            ));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
