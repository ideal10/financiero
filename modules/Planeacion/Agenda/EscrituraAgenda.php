<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use Closure;
use mysqli;
use Throwable;

/**
 * What the recorders of the agenda share: a transaction with its audit entry
 * in it.
 */
final readonly class EscrituraAgenda
{
    public function __construct(private mysqli $connection, private string $functionName)
    {
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $write
     * @return T
     */
    public function transaction(Closure $write): mixed
    {
        $this->connection->begin_transaction();
        try {
            $result = $write();
            $this->connection->commit();

            return $result;
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }

    public function audit(AuditContext $audit, AuditAction $action, int $id, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, $this->functionName, (string) $id, $detail));
    }

    /**
     * @param  list<scalar|null>  $parameters
     * @return array<string, mixed>|null
     */
    public function one(string $sql, array $parameters = []): ?array
    {
        return Query::select($this->connection, $sql, $parameters)[0] ?? null;
    }
}
