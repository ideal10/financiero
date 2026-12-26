<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use App\Audit\AuditAction;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\AuditoriaCdpLog;
use Modules\Presupuesto\DocumentosVecinos;

/**
 * Saves what the RP screen (ccp-rpVisualizar.php) lets users change, in
 * one transaction. Kept from the legacy page:
 *
 * - only the header row of the movement shown is updated (contract, date,
 *   purpose and third party), so a reversal keeps the third
 *   party it had when the 201 changes;
 * - the bank account replaces the one in every `ccpetrp_banco` row of the RP;
 * - a bank account is required;
 * - the contract is cut to the column's 10 characters, as MySQL cut it;
 * - the date of a 201 may not be earlier than that of the previous RP nor
 *   later than that of the next one, skipping annulled and reversed RPs.
 *
 * Deliberate differences, each with a test:
 * - the date must be in the RP's fiscal year, and a reversal's date may not
 *   be earlier than its RP's (the legacy page compared it with the
 *   neighboring RPs instead);
 * - the previous and next RPs are the nearest 201s that are not annulled
 *   or reversed (the legacy page only looked at the numbers right before
 *   and after, and skipped the check when one of them was reversed);
 * - the third party must exist, and when the third party or the bank
 *   account changes, the account must be one of the third party's;
 * - an RP without a `ccpetrp_banco` row gets one (the legacy update left
 *   it without a bank account and said it was saved);
 * - the supervisor is not edited here: the screen shows the contract
 *   registration's, and the one an old RP has stored stays;
 * - every value is bound, and both audit logs record the edit.
 */
final readonly class EdicionRpRecorder
{
    public function __construct(private Connection $db, private RpBasicoQuery $rps)
    {
    }

    /**
     * Las fechas que admite el movimiento al editarlo: siempre de su vigencia;
     * un 201, entre sus vecinos, y una reversión, desde la fecha de su RP.
     *
     * @return array{fecha_minima: string, fecha_maxima: string} Y-m-d
     */
    public function dateRange(string $fiscalYear, int $number, string $movementType): array
    {
        $range = $movementType === '201'
            ? $this->neighbors($fiscalYear, $number)->range()
            : ['fecha_minima' => $this->rpDate($fiscalYear, $number), 'fecha_maxima' => null];

        return [
            'fecha_minima' => max("{$fiscalYear}-01-01", (string) $range['fecha_minima']),
            'fecha_maxima' => min("{$fiscalYear}-12-31", $range['fecha_maxima'] ?? "{$fiscalYear}-12-31"),
        ];
    }

    /**
     * @throws InvalidRpBasico
     */
    public function update(EdicionRp $edit, AuditoriaCdp $audit): void
    {
        $this->db->transaction(function () use ($edit, $audit): void {
            $header = $this->db->table('ccpetrp')
                ->where('vigencia', $edit->fiscalYear)
                ->where('consvigencia', $edit->number)
                ->where('tipo_mov', $edit->movementType)
                ->lockForUpdate()
                ->first();
            if ($header === null) {
                throw new InvalidRpBasico("El RP {$edit->number} no existe en la vigencia {$edit->fiscalYear}.");
            }
            if (substr($edit->date, 0, 4) !== $edit->fiscalYear) {
                throw new InvalidRpBasico("La fecha debe ser de la vigencia {$edit->fiscalYear}.");
            }
            if ($edit->movementType === '201') {
                $this->assertDateBetweenNeighbors($edit);
            } else {
                $this->assertReversalDate($edit);
            }
            $this->assertThirdPartyAndBank($edit, (string) $header->tercero);
            $before = (new AuditoriaRpDetalle($this->db))->snapshot($edit->fiscalYear, $edit->number);

            $this->db->table('ccpetrp')
                ->where('vigencia', $edit->fiscalYear)
                ->where('consvigencia', $edit->number)
                ->where('tipo_mov', $edit->movementType)
                ->update([
                    'contrato' => mb_substr($edit->contract, 0, 10),
                    'fecha' => $edit->date,
                    'detalle' => $edit->purpose,
                    'tercero' => $edit->thirdParty,
                ]);

            $banks = $this->banks($edit);
            if ($banks->exists()) {
                $banks->update(['banco' => $edit->bankAccount]);
            } else {
                $this->db->table('ccpetrp_banco')->insert([
                    'vigencia' => $edit->fiscalYear, 'consvigencia' => (string) $edit->number, 'banco' => $edit->bankAccount, 'estado' => 'S',
                ]);
            }

            (new AuditoriaCdpLog($this->db, AuditoriaCdpLog::RP))->record($audit, AuditAction::Edit, 'Editar', $edit->number, (new AuditoriaRpDetalle($this->db))->changed($edit->fiscalYear, $edit->number, $before));
        });
    }

    /**
     * @throws InvalidRpBasico
     */
    private function assertDateBetweenNeighbors(EdicionRp $edit): void
    {
        $neighbors = $this->neighbors($edit->fiscalYear, $edit->number);
        [$previous, $next] = [$neighbors->previous, $neighbors->next];
        if ($previous !== null && $edit->date < $previous['date']) {
            throw new InvalidRpBasico("La fecha del RP no puede ser anterior a la del RP Nº {$previous['number']} (".self::dmy($previous['date']).').');
        }
        if ($next !== null && $edit->date > $next['date']) {
            throw new InvalidRpBasico("La fecha del RP no puede ser posterior a la del RP Nº {$next['number']} (".self::dmy($next['date']).').');
        }
    }

    private function neighbors(string $fiscalYear, int $number): DocumentosVecinos
    {
        return DocumentosVecinos::of(
            $this->db->table('ccpetrp')->where('vigencia', $fiscalYear)->where('tipo_mov', '201')->whereNotIn('estado', ['N', 'R']),
            'consvigencia',
            'fecha',
            $number,
        );
    }

    /**
     * @throws InvalidRpBasico
     */
    private function assertReversalDate(EdicionRp $edit): void
    {
        $rpDate = $this->rpDate($edit->fiscalYear, $edit->number);
        if ($rpDate !== '' && $edit->date < $rpDate) {
            throw new InvalidRpBasico('La fecha de la reversión no puede ser anterior a la del rp ('.self::dmy($rpDate).').');
        }
    }

    private function rpDate(string $fiscalYear, int $number): string
    {
        return (string) $this->db->table('ccpetrp')
            ->where('vigencia', $fiscalYear)
            ->where('consvigencia', $number)
            ->where('tipo_mov', '201')
            ->value('fecha');
    }

    /**
     * @throws InvalidRpBasico
     */
    private function assertThirdPartyAndBank(EdicionRp $edit, string $storedThirdParty): void
    {
        if ($this->rps->thirdPartyName($edit->thirdParty) === null) {
            throw new InvalidRpBasico('El tercero no existe. Este tercero no esta creado en el sistema.');
        }

        $storedBank = (string) $this->banks($edit)->orderBy('id')->value('banco');
        if ($edit->thirdParty === $storedThirdParty && $edit->bankAccount === $storedBank) {
            return;
        }
        $owned = array_column($this->rps->bankAccounts($edit->thirdParty), 'number');
        if (! in_array($edit->bankAccount, $owned, true)) {
            throw new InvalidRpBasico("La cuenta bancaria {$edit->bankAccount} no pertenece al tercero.");
        }
    }

    private function banks(EdicionRp $edit): Builder
    {
        return $this->db->table('ccpetrp_banco')
            ->where('vigencia', $edit->fiscalYear)
            ->where('consvigencia', (string) $edit->number);
    }

    private static function dmy(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }
}
