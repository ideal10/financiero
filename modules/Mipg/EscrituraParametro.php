<?php

declare(strict_types=1);

namespace Modules\Mipg;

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
 * How the recorders of the MIPG settings write one table: in a transaction,
 * with the audit entry in it, and the switch of its `estado` column.
 */
final readonly class EscrituraParametro
{
    /** The longest name the tables keep. */
    public const int NAME_LENGTH = 100;

    /**
     * @param  string  $table  the table written; a constant of the recorder, never a request value
     * @param  string  $key  its key column
     * @param  string  $functionName  the name the audit report lists
     * @param  string  $record  the record as messages name it, e.g. "El área"
     */
    public function __construct(
        private mysqli $connection,
        private string $table,
        private string $key,
        private string $functionName,
        private string $record,
    ) {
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

    public function audit(AuditContext $audit, AuditAction $action, string $code, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, $this->functionName, $code, $detail));
    }

    /**
     * The code of a new record, taken inside the transaction.
     */
    public function nextCode(): int
    {
        return (int) ($this->one("SELECT COALESCE(MAX({$this->key}), 0) + 1 AS siguiente FROM {$this->table} FOR UPDATE")['siguiente'] ?? 1);
    }

    /**
     * The record, locked until the transaction ends.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidParametroMipg
     */
    public function locked(string $code): array
    {
        return $this->one("SELECT * FROM {$this->table} WHERE {$this->key} = ? FOR UPDATE", [$code])
            ?? throw new InvalidParametroMipg("{$this->record} {$code} no existe.");
    }

    /**
     * @param  Closure(array<string, mixed>): array<string, string>  $describe  what identifies the record in the audit, label => value
     *
     * @throws InvalidParametroMipg
     */
    public function changeStatus(string $code, bool $active, Closure $describe, AuditContext $audit): void
    {
        $this->transaction(function () use ($code, $active, $describe, $audit): void {
            $current = $this->locked($code);
            Query::execute($this->connection, "UPDATE {$this->table} SET estado = ? WHERE {$this->key} = ?", [self::status($active), $code]);
            $this->audit($audit, AuditAction::Edit, $code, AuditDetail::changes(
                ['Código' => $code, ...$describe($current)],
                ['Estado' => self::statusLabel((string) $current['estado'])],
                ['Estado' => self::statusLabel(self::status($active))],
            ));
        });
    }

    /**
     * @throws InvalidParametroMipg
     */
    public static function assertName(string $name): void
    {
        if ($name === '') {
            throw new InvalidParametroMipg('Falta el nombre.');
        }
        if (mb_strlen($name) > self::NAME_LENGTH) {
            throw new InvalidParametroMipg('El nombre no puede tener más de '.self::NAME_LENGTH.' caracteres.');
        }
    }

    public static function status(bool $active): string
    {
        return $active ? 'S' : 'N';
    }

    public static function statusLabel(string $status): string
    {
        return $status === 'S' ? 'Activo' : 'Inactivo';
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
