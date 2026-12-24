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
 * Anula un superávit activo: la cabecera queda en N y sus líneas no se tocan.
 * Deja de sumar en la ejecución de ingresos y sus ingresos quedan otra vez por
 * recaudar.
 */
final class SuperavitAnnulment
{
    public const string NOT_ACTIVE = 'Solo se pueden anular los superávit activos.';

    public function __construct(private readonly mysqli $connection, private readonly FechaSuperavit $dates)
    {
    }

    /**
     * @throws InvalidSuperavit si no existe, no está activo o su fecha está en un periodo cerrado
     */
    public function annul(int $number, AuditContext $audit): void
    {
        $this->connection->begin_transaction();
        try {
            $row = Query::select($this->connection, 'SELECT fecha, concepto, valor, estado FROM tesosuperavit WHERE id = ? FOR UPDATE', [(string) $number])[0] ?? null;
            if ($row === null) {
                throw new InvalidSuperavit("El superávit {$number} no existe.");
            }
            if ($row['estado'] !== SuperavitDetail::ACTIVE) {
                throw new InvalidSuperavit(self::NOT_ACTIVE);
            }
            if (! $this->dates->isOpen((string) $row['fecha'])) {
                throw new InvalidSuperavit(FechaSuperavit::CLOSED);
            }
            Query::execute($this->connection, "UPDATE tesosuperavit SET estado = 'N' WHERE id = ?", [(string) $number]);
            (new AuditLog($this->connection))->record(new AuditEntry(
                $audit,
                AuditAction::Annul,
                SuperavitRecorder::AUDIT_FUNCTION,
                (string) $number,
                new AuditDetail([
                    'Superávit' => (string) $number,
                    'Fecha' => (string) $row['fecha'],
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
