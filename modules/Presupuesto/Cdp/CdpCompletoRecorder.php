<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use Illuminate\Database\Connection;

/**
 * Keeps the state of the CDPs the search lists in step with their balance,
 * as the legacy search did each time it listed them (updateStatusCompletado()
 * and, since master's hotfix, updateStatusDisponible() of
 * presupuesto_ccpet/models/CertificadoDisponiblePresupuestalModel.php).
 * Other screens rely on it: CDPs in state C are no longer offered for RPs
 * or reversals.
 *
 * Kept as it was: only the CDPs the search lists change, and the balance
 * must be exactly 0 for an active CDP to become complete (C). As master's
 * hotfix does, only the CDP's 201 row changes, and a complete CDP with a
 * balance again (an RP of it was reversed) goes back to S.
 */
final readonly class CdpCompletoRecorder
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  list<CdpEncontrado>  $cdps
     * @return int the rows changed
     */
    public function syncStatus(array $cdps): int
    {
        $changed = 0;
        foreach ($cdps as $cdp) {
            [$from, $to] = match (true) {
                $cdp->isSpent => ['S', 'C'],
                $cdp->balance > 0 && $cdp->status === 'C' => ['C', 'S'],
                default => [null, null],
            };
            if ($from === null) {
                continue;
            }
            $changed += $this->db->table('ccpetcdp')
                ->where('consvigencia', $cdp->number)->where('vigencia', $cdp->fiscalYear)
                ->where('tipo_mov', '201')->where('estado', $from)
                ->update(['estado' => $to]);
        }

        return $changed;
    }
}
