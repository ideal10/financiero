<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use App\Audit\AuditAction;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\AuditoriaCdpLog;

/**
 * Annuls an RP from the RP screen (the search until December 2026), as the anular action of
 * presupuesto_ccpet/controllers/RegistroPresupuestalController.php
 * (updateStatus() of its model) did, in one transaction.
 *
 * Kept, each with a test: an RP with an active purchase destination
 * (`ccpetdc`) is refused; every `ccpetrp` row of the RP gets state N, every
 * line of every movement gets value 0, and its CDP's rows in state C go
 * back to S.
 *
 * Deliberate differences, each with a test: the RP must be an active 201,
 * not linked to an active payroll (`hum_nom_cdp_rp`), whose balance not yet
 * obliged (SaldoRpQuery) is its whole value, so an RP with obligations,
 * payroll or reversals is refused (the legacy server annulled it and left
 * them pointing at an annulled RP); and both audit
 * logs are written under the RP function (the legacy entry named function
 * 41, which does not exist).
 */
final readonly class AnulacionRpRecorder
{
    public function __construct(private Connection $db, private SaldoRpQuery $balances)
    {
    }

    /**
     * Why the RP cannot be annulled, or null when it can: what the RP screen
     * tells the user before asking to confirm.
     */
    public function refusal(string $fiscalYear, int $number): ?string
    {
        return $this->check($fiscalYear, $number, $this->header($fiscalYear, $number)->first());
    }

    /**
     * @throws InvalidRpBasico
     */
    public function annul(string $fiscalYear, int $number, AuditoriaCdp $audit): void
    {
        $this->db->transaction(function () use ($fiscalYear, $number, $audit): void {
            $header = $this->header($fiscalYear, $number)->lockForUpdate()->first();
            $refusal = $this->check($fiscalYear, $number, $header);
            if ($refusal !== null) {
                throw new InvalidRpBasico($refusal);
            }

            $before = (new AuditoriaRpDetalle($this->db))->snapshot($fiscalYear, $number);
            $this->db->table('ccpetrp')->where('consvigencia', $number)->where('vigencia', $fiscalYear)->update(['estado' => 'N']);
            $this->db->table('ccpetrp_detalle')->where('consvigencia', $number)->where('vigencia', $fiscalYear)->update(['valor' => 0]);
            $this->db->table('ccpetcdp')
                ->where('consvigencia', $header->idcdp)->where('vigencia', $fiscalYear)->where('estado', 'C')
                ->update(['estado' => 'S']);
            (new AuditoriaCdpLog($this->db, AuditoriaCdpLog::RP))->record($audit, AuditAction::Annul, 'Anular', $number, (new AuditoriaRpDetalle($this->db))->changed($fiscalYear, $number, $before));
        });
    }

    private function header(string $fiscalYear, int $number): Builder
    {
        return $this->db->table('ccpetrp')->where('vigencia', $fiscalYear)->where('consvigencia', $number)->where('tipo_mov', '201');
    }

    private function check(string $fiscalYear, int $number, ?object $header): ?string
    {
        if ($header === null) {
            return "El RP {$number} no existe en la vigencia {$fiscalYear}.";
        }
        if ($header->estado !== 'S') {
            return "El RP {$number} no se puede anular: solo se anula un RP activo.";
        }
        $hasPurchaseDestination = $this->db->table('ccpetdc')
            ->where('vigencia', $fiscalYear)->where('consvigencia', $number)->where('estado', 'S')->exists();
        if ($hasPurchaseDestination) {
            return "El RP {$number} no se puede anular: tiene un destino de compra radicado.";
        }
        $payroll = $this->db->table('hum_nom_cdp_rp')
            ->where('vigencia', $fiscalYear)->where('rp', $number)->whereNotIn('estado', ['N', 'R'])->value('nomina');
        if ($payroll !== null) {
            return "El RP {$number} no se puede anular: está ligado a la nómina {$payroll}.";
        }
        $registered = round((float) $this->db->table('ccpetrp_detalle')
            ->where('vigencia', $fiscalYear)->where('consvigencia', $number)->where('tipo_mov', '201')->where('valor', '>', 0)
            ->sum('valor'), 2);
        if ($this->balances->balance($number, $fiscalYear) !== $registered) {
            return "El RP {$number} no se puede anular: tiene obligaciones, nómina o reversiones.";
        }

        return null;
    }
}
