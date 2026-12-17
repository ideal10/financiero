<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CatalogoCuentas;

use App\Audit\AuditContext;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * The levels of the NICSP chart (`nivelesctasing`), which tell how many
 * digits the codes of each level have.
 */
final class AccountLevelRepository
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The stored levels, active or not, in level order.
     *
     * @return list<AccountLevel>
     */
    public function all(): array
    {
        return array_map(
            AccountLevel::fromRow(...),
            Query::select($this->connection, 'SELECT id_nivel, digitos, posiciones, estado FROM nivelesctasing ORDER BY id_nivel'),
        );
    }

    /**
     * Replaces the stored levels with these, all active, as the legacy screen
     * did, in one transaction.
     */
    public function save(AccountLevels $levels, ?AuditContext $audit = null): void
    {
        $this->connection->begin_transaction();
        try {
            Query::execute($this->connection, 'DELETE FROM nivelesctasing');
            foreach ($levels->levels as $level) {
                Query::execute(
                    $this->connection,
                    "INSERT INTO nivelesctasing (id_nivel, digitos, estado, posiciones) VALUES (?, ?, 'S', ?)",
                    [$level->level, $level->digits, $level->positions],
                );
            }
            if ($audit !== null) {
                (new AuditLog($this->connection))->record(AccountLevelsAudit::edited($audit, $levels));
            }
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();
            throw $e;
        }
    }
}
