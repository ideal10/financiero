<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Audit\AuditAction;
use Illuminate\Database\Connection;

/**
 * Annuls a CDP from the search, as the anular action of
 * presupuesto_ccpet/controllers/CertificadoDisponiblePresupuestalController.php
 * did, in one transaction.
 *
 * Kept, each with a test: every `ccpetcdp` row of the CDP gets state N,
 * every line gets value 0 (its balance is left as it was), payroll links
 * (`hum_nom_cdp_rp.cdp`) to it are set to 0, the 'Anular' audit entries
 * are written, and the CDP request it came from (`ccpet_solicitud_cdp`)
 * goes back to state S in `plan_solicitud_cdp`.
 *
 * Deliberate differences, each with a test: the CDP must be an active 201
 * whose balance equals its value (the legacy server trusted the browser,
 * which only offered the button then), and the second request update the
 * legacy controller made is dropped: it matched `plan_solicitud_cdp` by
 * consecutivo against the request's id, so it reopened another request.
 */
final readonly class AnulacionCdpRecorder
{
    public function __construct(private Connection $db, private BusquedaCdpQuery $search)
    {
    }

    /**
     * @throws InvalidCdpBasico
     */
    public function annul(string $fiscalYear, int $number, AuditoriaCdp $audit): void
    {
        $this->db->transaction(function () use ($fiscalYear, $number, $audit): void {
            $header = $this->db->table('ccpetcdp')
                ->where('vigencia', $fiscalYear)->where('consvigencia', $number)->where('tipo_mov', '201')
                ->lockForUpdate()->first();
            if ($header === null) {
                throw new InvalidCdpBasico("El CDP {$number} no existe en la vigencia {$fiscalYear}.");
            }
            $balance = round($this->search->balance($fiscalYear, $number), 2);
            if ($header->estado !== 'S' || $balance <= 0 || round((float) $header->valor, 2) !== $balance) {
                throw new InvalidCdpBasico("El CDP {$number} no se puede anular: solo se anula un CDP activo que no tenga RP ni reversiones.");
            }

            $this->db->table('ccpetcdp')->where('consvigencia', $number)->where('vigencia', $fiscalYear)->update(['estado' => 'N']);
            $this->db->table('ccpetcdp_detalle')->where('consvigencia', $number)->where('vigencia', $fiscalYear)->update(['valor' => 0]);
            $this->db->table('hum_nom_cdp_rp')->where('cdp', $number)->where('vigencia', $fiscalYear)->update(['cdp' => 0]);
            (new AuditoriaCdpLog($this->db))->record($audit, AuditAction::Annul, 'Anular', $number);

            $requestId = $this->db->table('ccpet_solicitud_cdp')->where('vigencia', $fiscalYear)->where('consecutivo', $number)->value('id_solicitud_cdp');
            if ($requestId !== null) {
                $this->db->table('plan_solicitud_cdp')->where('id', $requestId)->where('vigencia', $fiscalYear)->update(['estado' => 'S']);
            }
        });
    }
}
