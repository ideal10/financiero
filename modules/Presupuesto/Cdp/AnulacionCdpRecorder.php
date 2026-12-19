<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Audit\AuditAction;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Annuls a CDP from the CDP screen (the search until December 2026), as the anular action of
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
     * Why the CDP cannot be annulled, or null when it can: what the CDP
     * screen tells the user before asking to confirm.
     */
    public function refusal(string $fiscalYear, int $number): ?string
    {
        return $this->check($fiscalYear, $number, $this->header($fiscalYear, $number)->first());
    }

    /**
     * @throws InvalidCdpBasico
     */
    public function annul(string $fiscalYear, int $number, AuditoriaCdp $audit): void
    {
        $this->db->transaction(function () use ($fiscalYear, $number, $audit): void {
            $refusal = $this->check($fiscalYear, $number, $this->header($fiscalYear, $number)->lockForUpdate()->first());
            if ($refusal !== null) {
                throw new InvalidCdpBasico($refusal);
            }

            $before = (new AuditoriaCdpDetalle($this->db))->snapshot($fiscalYear, $number);
            $this->db->table('ccpetcdp')->where('consvigencia', $number)->where('vigencia', $fiscalYear)->update(['estado' => 'N']);
            $this->db->table('ccpetcdp_detalle')->where('consvigencia', $number)->where('vigencia', $fiscalYear)->update(['valor' => 0]);
            $this->db->table('hum_nom_cdp_rp')->where('cdp', $number)->where('vigencia', $fiscalYear)->update(['cdp' => 0]);
            (new AuditoriaCdpLog($this->db))->record($audit, AuditAction::Annul, 'Anular', $number, (new AuditoriaCdpDetalle($this->db))->changed($fiscalYear, $number, $before));

            $requestId = $this->db->table('ccpet_solicitud_cdp')->where('vigencia', $fiscalYear)->where('consecutivo', $number)->value('id_solicitud_cdp');
            if ($requestId !== null) {
                $this->db->table('plan_solicitud_cdp')->where('id', $requestId)->where('vigencia', $fiscalYear)->update(['estado' => 'S']);
            }
        });
    }

    private function header(string $fiscalYear, int $number): Builder
    {
        return $this->db->table('ccpetcdp')->where('vigencia', $fiscalYear)->where('consvigencia', $number)->where('tipo_mov', '201');
    }

    private function check(string $fiscalYear, int $number, ?object $header): ?string
    {
        if ($header === null) {
            return "El CDP {$number} no existe en la vigencia {$fiscalYear}.";
        }
        $balance = round($this->search->balance($fiscalYear, $number), 2);
        if ($header->estado !== 'S' || $balance <= 0 || round((float) $header->valor, 2) !== $balance) {
            return "El CDP {$number} no se puede anular: solo se anula un CDP activo que no tenga RP ni reversiones.";
        }

        return null;
    }
}
