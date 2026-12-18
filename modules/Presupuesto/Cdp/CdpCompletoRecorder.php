<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use Illuminate\Database\Connection;

/**
 * Marks as complete (C) the active CDPs with nothing left, as the legacy
 * search did each time it listed them (updateStatusCompletado() of
 * presupuesto_ccpet/models/CertificadoDisponiblePresupuestalModel.php).
 * Other screens rely on it: CDPs in state C are no longer offered for RPs
 * or reversals. Kept as it was: only the CDPs the search lists get marked,
 * the balance must be exactly 0, and every active row of the CDP changes.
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
    public function markSpent(array $cdps): int
    {
        $changed = 0;
        foreach ($cdps as $cdp) {
            if (! $cdp->isSpent) {
                continue;
            }
            $changed += $this->db->table('ccpetcdp')
                ->where('consvigencia', $cdp->number)->where('vigencia', $cdp->fiscalYear)->where('estado', 'S')
                ->update(['estado' => 'C']);
        }

        return $changed;
    }
}
