<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Audit\AuditAction;
use Illuminate\Database\Connection;
use Modules\Presupuesto\DocumentosVecinos;

/**
 * Saves what the CDP screen (ccp-cdpVisualizar.php) lets users change, in
 * one transaction. It keeps the legacy rules:
 *
 * - the date of a 201 may not be earlier than that of the year's previous
 *   201 nor later than that of the next one, skipping annulled CDPs; a
 *   reversal's date is not checked;
 * - only the header row of the movement shown is updated;
 * - the future years are replaced: the agreement is saved only when it has
 *   lines, so an agreement without lines is dropped.
 *
 * New (the legacy page left no trace): the edit is audited, with what
 * changed, under the "Cdp" function.
 */
final readonly class EdicionCdpRecorder
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Las fechas que admite el movimiento al editarlo; la de una reversión no se revisa.
     *
     * @return array{fecha_minima: string|null, fecha_maxima: string|null} Y-m-d
     */
    public function dateRange(string $fiscalYear, int $number, string $movementType): array
    {
        return $movementType === '201'
            ? $this->neighbors($fiscalYear, $number)->range()
            : ['fecha_minima' => null, 'fecha_maxima' => null];
    }

    /**
     * @throws InvalidCdpBasico
     */
    public function update(EdicionCdp $edit, AuditoriaCdp $audit): void
    {
        $this->db->transaction(function () use ($edit, $audit): void {
            $exists = $this->db->table('ccpetcdp')
                ->where('vigencia', $edit->fiscalYear)
                ->where('consvigencia', $edit->number)
                ->where('tipo_mov', $edit->movementType)
                ->lockForUpdate()
                ->exists();
            if (! $exists) {
                throw new InvalidCdpBasico("El CDP {$edit->number} no existe.");
            }
            if ($edit->movementType === '201') {
                $this->assertDateBetweenNeighbors($edit);
            }
            $before = (new AuditoriaCdpDetalle($this->db))->snapshot($edit->fiscalYear, $edit->number);

            $this->replaceFutureYears($edit);

            $this->db->table('ccpetcdp')
                ->where('vigencia', $edit->fiscalYear)
                ->where('consvigencia', $edit->number)
                ->where('tipo_mov', $edit->movementType)
                ->update(['objeto' => $edit->purpose, 'solicita' => $edit->requestedBy, 'fecha' => $edit->date]);
            (new AuditoriaCdpLog($this->db))->record($audit, AuditAction::Edit, 'Editar', $edit->number, (new AuditoriaCdpDetalle($this->db))->changed($edit->fiscalYear, $edit->number, $before));
        });
    }

    /**
     * @throws InvalidCdpBasico
     */
    private function assertDateBetweenNeighbors(EdicionCdp $edit): void
    {
        $neighbors = $this->neighbors($edit->fiscalYear, $edit->number);
        [$previous, $next] = [$neighbors->previous, $neighbors->next];
        if ($previous !== null && $edit->date < $previous['date']) {
            throw new InvalidCdpBasico("La fecha del CDP no puede ser anterior a la del CDP Nº {$previous['number']} ({$previous['date']})");
        }
        if ($next !== null && $edit->date > $next['date']) {
            throw new InvalidCdpBasico("La fecha del CDP no puede ser posterior a la del CDP Nº {$next['number']} ({$next['date']})");
        }
    }

    private function neighbors(string $fiscalYear, int $number): DocumentosVecinos
    {
        return DocumentosVecinos::of(
            $this->db->table('ccpetcdp')->where('vigencia', $fiscalYear)->where('tipo_mov', '201')->where('estado', '!=', 'N'),
            'consvigencia',
            'fecha',
            $number,
        );
    }

    /**
     * The legacy page deleted the agreement before reading its id, so the
     * old lines stayed behind without one; here they go with it.
     */
    private function replaceFutureYears(EdicionCdp $edit): void
    {
        $agreements = $this->db->table('ccpetcdp_vigencias_futuras')
            ->where('vigencia', $edit->fiscalYear)
            ->where('consvigencia', $edit->number);
        $ids = (clone $agreements)->pluck('id')->all();
        if ($ids !== []) {
            $this->db->table('ccpetcdp_vigencias_futuras_det')->whereIn('idccpetcdp_vigencia_futura', $ids)->delete();
        }
        $agreements->delete();

        if ($edit->futureYears === []) {
            return;
        }

        $id = $this->db->table('ccpetcdp_vigencias_futuras')->insertGetId([
            'vigencia' => $edit->fiscalYear,
            'consvigencia' => $edit->number,
            'num_acuerdo' => $edit->agreementNumber,
            'objeto' => $edit->agreementPurpose,
        ]);
        foreach ($edit->futureYears as $line) {
            $this->db->table('ccpetcdp_vigencias_futuras_det')->insert([
                'idccpetcdp_vigencia_futura' => $id,
                'vigencia' => $line->year,
                'sector' => $line->sector,
                'fuente' => $line->source,
                'proyecto' => $line->project,
                'valor' => $line->value,
            ]);
        }
    }
}
