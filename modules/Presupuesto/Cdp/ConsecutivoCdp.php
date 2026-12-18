<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use Illuminate\Database\Connection;
use LogicException;

/**
 * Takes the number of a new CDP (201): the year's highest one plus one,
 * read with FOR UPDATE so two users saving at once never get the same one.
 *
 * The read locks the rows it scans (`ccpetcdp` has no index on the year, so
 * every row) and the gap after them until the transaction ends: another
 * save waits on the same read and then sees the committed CDP. It must be
 * the transaction's first statement: under REPEATABLE READ a transaction's
 * plain reads see the snapshot taken by its first one, so a balance read
 * before the lock would miss the CDP the other user had just saved.
 *
 * Legacy pages that still create CDPs (ccp-cdp.php, ccp-cdpnomina2022.php,
 * CdpNominaModel) read the maximum without locking, so they can still
 * collide with each other; while a save here is open their inserts wait.
 */
final readonly class ConsecutivoCdp
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @throws LogicException outside a transaction, where the lock would not last until the insert
     */
    public function reserve(string $fiscalYear): int
    {
        if ($this->db->transactionLevel() === 0) {
            throw new LogicException('A CDP number can only be reserved inside a transaction.');
        }

        return 1 + (int) $this->db->table('ccpetcdp')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->lockForUpdate()
            ->max('consvigencia');
    }
}
