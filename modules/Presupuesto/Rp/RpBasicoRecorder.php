<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use App\Audit\AuditAction;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\AuditoriaCdpLog;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\LineaCdp;
use Modules\Presupuesto\Cdp\SaldoCdpQuery;

/**
 * Saves an RP básico (201) and reverses one (401, 402), as the guardarRp
 * action of vue/presupuesto_ccp/ccp-rppbasico.php did, in one transaction
 * with the audit entries.
 *
 * Kept quirks, each with a test:
 * - with `configbasica.restriccion_fechas = 'S'` the date may not be
 *   earlier than the year's latest 201 RP not in state N or R;
 * - a line copies every classifier of the CDP line it registers, its
 *   sectoral detail, area and goal included; the contract is cut to the
 *   column's 10 characters;
 * - a CDP line with no CPC whose account takes one is split among the CPC
 *   codes the user chose, one RP line each;
 * - the bank account goes to `ccpetrp_banco`, the contract registration
 *   turns to state A and, when payroll was approved on the CDP, every
 *   `hum_nom_cdp_rp` row of the CDP points to the new RP;
 * - a reversal sets state R on every `ccpetrp` row of the RP, the 201 one
 *   included, even when it is partial, and its header has value 0.
 *
 * Deliberate differences, each with a test:
 * - the number is taken here, with the year's rows locked, as the save's
 *   first statement, so a save waiting on another one checks the date and
 *   the CDP balance with that RP in (the legacy screen read the number in
 *   the browser before saving, so two users could take the same one);
 * - every value is bound, the whole save is one transaction and the CDP
 *   lines are read here, not taken from the browser;
 * - each value may not exceed its CDP line's balance on the RP's date, and
 *   each reversed value its RP line's balance (the legacy page checked
 *   neither on the server);
 * - the third party must exist and the bank account must be one of its
 *   own; the contract registration must exist and not be annulled. It may
 *   be of another CDP or year: an addition to a contract brings its own CDP,
 *   and a contract with future-year funds was registered in an earlier year;
 * - a CPC is required for every origin (the legacy page asked for it only
 *   with a contract registration), and the split must add up to the line;
 * - an RP whose value is not its contract registration's is only saved
 *   when the user accepted the difference, and the decision gets its own
 *   audit entry (the legacy page did not compare them);
 * - lines registering or reversing 0 are not written;
 * - a total reversal (401) takes every line's whole balance and a partial
 *   one (402) the values the user writes (the legacy page reversed the
 *   whole balance in both); a later partial reversal adds lines under the
 *   first reversal's header instead of failing on the duplicate key;
 * - a reversal may not predate the RP, writes no empty bank account row
 *   and leaves the payroll links alone;
 * - a reversal puts the CDP back in state S when it is left with a
 *   balance (master's hotfix; the legacy screen left it in C).
 */
final readonly class RpBasicoRecorder
{
    /** An account that never takes a CPC, whatever its programming says (verificarCpc). */
    private const string ACCOUNT_WITHOUT_CPC = '2.1.1.01.01.001.10';

    /** Lo que se agrega al nombre de la opción en la entrada de la diferencia aceptada. */
    private const string ACCEPTED_DIFFERENCE = ' - diferencia con el contrato aceptada';

    public function __construct(
        private Connection $db,
        private SaldoCdpQuery $cdpBalances,
        private SaldoRpQuery $rpBalances,
        private CdpBasicoCatalog $catalog,
    ) {
    }

    /**
     * @return int the RP's number
     *
     * @throws InvalidRpBasico
     */
    public function create(RpBasico $rp, string $userLogin, AuditoriaCdp $audit): int
    {
        return $this->db->transaction(function () use ($rp, $userLogin, $audit): int {
            $fiscalYear = $rp->fiscalYear();
            $number = (new ConsecutivoRp($this->db))->reserve($fiscalYear);
            $this->assertDateAllowed($rp);

            $cdp = $this->db->table('ccpetcdp')
                ->where('vigencia', $fiscalYear)
                ->where('tipo_mov', '201')
                ->where('consvigencia', $rp->cdpNumber)
                ->where('estado', '!=', 'C')
                ->lockForUpdate()
                ->first();
            if ($cdp === null) {
                throw new InvalidRpBasico('El cdp no tiene saldo. Este cdp no existe o no tiene saldo.');
            }
            $this->assertThirdParty($rp);
            $registration = $this->contractRegistration($rp);

            $rows = $this->rows($rp, $fiscalYear);
            $total = round(array_sum(array_column($rows, 'valor')), 2);
            if ($total <= 0) {
                throw new InvalidRpBasico('El rp no tiene valor. Escriba el valor de al menos una cuenta.');
            }

            $isDifferent = $registration !== null && $this->differsFromContract($rp, $total, (float) $registration->valor);

            $this->db->table('ccpetrp')->insert([
                'vigencia' => $fiscalYear, 'consvigencia' => $number, 'idcdp' => $rp->cdpNumber, 'estado' => 'S', 'fecha' => $rp->date,
                'tercero' => $rp->thirdParty, 'valor' => $total, 'saldo' => $total, 'contrato' => mb_substr($rp->contract, 0, 10),
                'vigenciacdp' => $fiscalYear, 'tipo_mov' => '201', 'detalle' => $rp->purpose, 'user' => $userLogin, 'supervisor' => '',
            ]);
            foreach ($rows as $row) {
                $this->insertLine($fiscalYear, $number, '201', 'S', $row);
            }
            $this->db->table('ccpetrp_banco')->insert([
                'vigencia' => $fiscalYear, 'consvigencia' => (string) $number, 'banco' => $rp->bankAccount, 'estado' => 'S',
            ]);
            if ($rp->contractRegistration !== null) {
                $this->db->table('ccp_registro_contrato')->where('codigo', $rp->contractRegistration)->update(['estado' => 'A']);
            }
            $this->db->table('hum_nom_cdp_rp')->where('cdp', $rp->cdpNumber)->where('vigencia', $fiscalYear)->update(['rp' => $number]);
            (new AuditoriaCdpLog($this->db, AuditoriaCdpLog::RP))->record($audit, AuditAction::Create, 'Crear', $number, (new AuditoriaRpDetalle($this->db))->created($fiscalYear, $number));
            if ($isDifferent) {
                $this->recordAcceptedDifference($registration, $fiscalYear, $number, $total, $audit);
            }

            return $number;
        });
    }

    /**
     * @throws InvalidRpBasico
     */
    public function reverse(ReversionRp $reversal, string $userLogin, AuditoriaCdp $audit): void
    {
        $this->db->transaction(function () use ($reversal, $userLogin, $audit): void {
            $fiscalYear = $reversal->fiscalYear();
            $number = $reversal->rpNumber;
            $header = $this->db->table('ccpetrp')
                ->where('vigencia', $fiscalYear)
                ->where('tipo_mov', '201')
                ->where('consvigencia', $number)
                ->lockForUpdate()
                ->first();
            if ($header === null || $this->rpBalances->balance($number, $fiscalYear) <= 0) {
                throw new InvalidRpBasico('Sin saldo. No tiene saldo en este rp.');
            }
            if ($reversal->date < (string) $header->fecha) {
                throw new InvalidRpBasico('La fecha de la reversión no puede ser anterior a la del rp ('.self::dmy((string) $header->fecha).').');
            }

            $lines = $this->db->table('ccpetrp_detalle')
                ->where('vigencia', $fiscalYear)
                ->where('tipo_mov', '201')
                ->where('consvigencia', $number)
                ->orderByDesc('cuenta')
                ->get()
                ->map(fn ($row): LineaRp => LineaRp::fromRow((array) $row))
                ->all();
            $known = array_map(static fn (LineaRp $line): int => $line->id, $lines);
            if (array_diff(array_keys($reversal->values), $known) !== []) {
                throw new InvalidRpBasico('Una de las cuentas no pertenece a este rp. Vuelva a cargar el rp.');
            }

            $values = [];
            foreach ($lines as $line) {
                $balance = max(0.0, $this->rpBalances->lineBalance($number, $fiscalYear, $line));
                $value = $reversal->isTotal() ? $balance : ($reversal->values[$line->id] ?? 0.0);
                if ($value < 0) {
                    throw new InvalidRpBasico('Valor inválido. El valor a reversar no puede ser menor a cero.');
                }
                if (round($value, 2) > round($balance, 2)) {
                    throw new InvalidRpBasico('Valor inválido. El valor a reversar de la cuenta '.$line->account.' no puede ser mayor a su saldo ('.self::money($balance).').');
                }
                $values[$line->id] = $value;
            }
            if (round(array_sum($values), 2) <= 0) {
                throw new InvalidRpBasico('No hay valor para reversar. Escriba el valor de al menos una cuenta.');
            }

            $before = (new AuditoriaRpDetalle($this->db))->snapshot($fiscalYear, $number);
            $this->db->table('ccpetrp')->where('consvigencia', $number)->where('vigencia', $fiscalYear)->update(['estado' => 'R']);
            $hasReversal = $this->db->table('ccpetrp')
                ->where('consvigencia', $number)
                ->where('vigencia', $fiscalYear)
                ->whereIn('tipo_mov', [ReversionRp::TOTAL, ReversionRp::PARTIAL])
                ->exists();
            if (! $hasReversal) {
                $this->db->table('ccpetrp')->insert([
                    'vigencia' => $fiscalYear, 'consvigencia' => $number, 'idcdp' => (int) $header->idcdp, 'estado' => 'R',
                    'fecha' => $reversal->date, 'tercero' => (string) $header->tercero, 'valor' => 0, 'saldo' => 0, 'contrato' => '',
                    'vigenciacdp' => $fiscalYear, 'tipo_mov' => $reversal->movementType, 'detalle' => $reversal->description,
                    'user' => $userLogin, 'supervisor' => '',
                ]);
            }
            foreach ($lines as $line) {
                if ($values[$line->id] <= 0) {
                    continue;
                }
                $this->insertLine($fiscalYear, $number, $reversal->movementType, 'R', [
                    'valor' => $values[$line->id],
                    'cuenta' => $line->account,
                    'productoservicio' => $line->productOrService,
                    'fuente' => $line->source,
                    'indicador_producto' => $line->program,
                    'medio_pago' => $line->paymentMethod,
                    'codigo_vigenciag' => $line->expenseValidity,
                    'bpim' => $line->project,
                    'seccion_presupuestal' => $line->budgetSection,
                    'tipo_gasto' => $line->expenseType,
                    'divipola' => $line->divipola,
                    'chip' => $line->chip,
                    'area' => $line->area,
                    'detalle_sectorial' => $line->sectoralDetail,
                    'meta' => $line->goal,
                ]);
            }
            $this->releaseCdp((int) $header->idcdp, $fiscalYear);
            (new AuditoriaCdpLog($this->db, AuditoriaCdpLog::RP))->record($audit, AuditAction::Reverse, 'Reversar', $number, (new AuditoriaRpDetalle($this->db))->changed($fiscalYear, $number, $before));
        });
    }

    /**
     * Puts the RP's CDP back in state S when the reversal leaves it with a
     * balance, so the CDP search and the RP screen offer it again, as
     * master's ReversionCdpRpService::liberarCdpSiTieneSaldo() does.
     */
    private function releaseCdp(int $cdpNumber, string $fiscalYear): void
    {
        if ($this->cdpBalances->balance($cdpNumber, $fiscalYear, $fiscalYear.'-12-31') <= 0) {
            return;
        }

        $this->db->table('ccpetcdp')
            ->where('consvigencia', $cdpNumber)
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->where('estado', 'C')
            ->update(['estado' => 'S']);
    }

    /**
     * The RP lines to write, in the CDP's line order: one per CDP line with
     * a value, or one per CPC of its split.
     *
     * @return list<array<string, string|float|null>>
     *
     * @throws InvalidRpBasico
     */
    private function rows(RpBasico $rp, string $fiscalYear): array
    {
        $cdpLines = $this->db->table('ccpetcdp_detalle')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->where('consvigencia', $rp->cdpNumber)
            ->orderByDesc('cuenta')
            ->get()
            ->map(fn ($row): LineaCdp => LineaCdp::fromRow((array) $row))
            ->all();

        $requested = [];
        foreach ($rp->lines as $line) {
            $requested[$line->cdpLineId] = $line;
        }
        $known = array_map(static fn (LineaCdp $line): int => $line->id, $cdpLines);
        if (array_diff(array_keys($requested), $known) !== []) {
            throw new InvalidRpBasico('Una de las cuentas no pertenece a este cdp. Vuelva a cargar el cdp.');
        }

        $rows = [];
        foreach ($cdpLines as $cdpLine) {
            $line = $requested[$cdpLine->id] ?? null;
            if ($line === null || $line->value == 0.0) {
                continue;
            }
            if ($line->value < 0) {
                throw new InvalidRpBasico('Valor inválido. El valor de la cuenta '.$cdpLine->account.' no puede ser menor a cero.');
            }
            $balance = $this->cdpBalances->balance($rp->cdpNumber, $fiscalYear, $rp->date, $cdpLine);
            if (round($line->value, 2) > round($balance, 2)) {
                throw new InvalidRpBasico('El valor no puede ser mayor al disponible. La cuenta '.$cdpLine->account.' tiene un saldo de '.self::money($balance).' en el cdp.');
            }

            foreach ($this->cpcSplit($cdpLine, $line) as $cpc => $value) {
                $rows[] = [
                    'valor' => $value,
                    'cuenta' => $cdpLine->account,
                    'productoservicio' => $cpc,
                    'fuente' => $cdpLine->source,
                    'indicador_producto' => $cdpLine->program,
                    'medio_pago' => $cdpLine->paymentMethod,
                    'codigo_vigenciag' => $cdpLine->expenseValidity,
                    'bpim' => $cdpLine->project,
                    'seccion_presupuestal' => $cdpLine->budgetSection,
                    'tipo_gasto' => $cdpLine->expenseType,
                    'divipola' => $cdpLine->divipola,
                    'chip' => $cdpLine->chip,
                    'area' => $cdpLine->area,
                    'detalle_sectorial' => $cdpLine->sectoralDetail,
                    'meta' => $cdpLine->goal,
                ];
            }
        }

        return $rows;
    }

    /**
     * The value by CPC an RP line is written with: the CDP line's own CPC
     * when it has one or its account takes none, else the user's split,
     * which must use codes of the account's family and add up to the line.
     *
     * @return array<string, float>
     *
     * @throws InvalidRpBasico
     */
    private function cpcSplit(LineaCdp $cdpLine, RpBasicoLine $line): array
    {
        $classifier = $cdpLine->account === self::ACCOUNT_WITHOUT_CPC ? '' : $this->catalog->cpcClassifier($cdpLine->account);
        if ($cdpLine->productOrService !== '' || $classifier === '') {
            return [$cdpLine->productOrService => $line->value];
        }

        $split = array_filter($line->cpcs, static fn (float $value): bool => $value != 0.0);
        if ($split === []) {
            throw new InvalidRpBasico('Falta agregar CPC. La cuenta '.$cdpLine->account.' requiere el código CPC.');
        }
        foreach ($split as $code => $value) {
            $code = (string) $code;
            if ($value < 0 || ! CdpBasicoCatalog::isSelectableCpc($classifier, $code) || $code[0] !== substr($cdpLine->account, -1)
                || $this->catalog->cpcName($code) === null) {
                throw new InvalidRpBasico('Código CPC equivocado. El código '.$code.' no pertenece a la cuenta '.$cdpLine->account.'.');
            }
        }
        if (round(array_sum($split), 2) !== round($line->value, 2)) {
            throw new InvalidRpBasico('El valor total de los códigos CPC de la cuenta '.$cdpLine->account.' no coincide con el valor del rubro.');
        }

        return array_map('floatval', $split);
    }

    /**
     * @throws InvalidRpBasico
     */
    private function assertDateAllowed(RpBasico $rp): void
    {
        if ($this->db->table('configbasica')->value('restriccion_fechas') !== 'S') {
            return;
        }

        $latest = $this->db->table('ccpetrp')
            ->where('vigencia', $rp->fiscalYear())
            ->where('tipo_mov', '201')
            ->whereNotIn('estado', ['N', 'R'])
            ->max('fecha');
        if ($latest !== null && $rp->date < (string) $latest) {
            throw new InvalidRpBasico('La fecha no puede ser menor a la fecha de la RP anterior ('.self::dmy((string) $latest).').');
        }
    }

    /**
     * @throws InvalidRpBasico
     */
    private function assertThirdParty(RpBasico $rp): void
    {
        $thirdParty = $this->db->table('terceros')->where('cedulanit', $rp->thirdParty)->value('id_tercero');
        if ($thirdParty === null) {
            throw new InvalidRpBasico('El tercero no existe. Este tercero no esta creado en el sistema.');
        }

        $ownsAccount = $this->db->table('teso_cuentas_terceros')
            ->where('id_tercero', $thirdParty)
            ->where('numero_cuenta', $rp->bankAccount)
            ->exists();
        if (! $ownsAccount) {
            throw new InvalidRpBasico('La cuenta bancaria '.$rp->bankAccount.' no pertenece al tercero.');
        }
    }

    /**
     * The contract registration the RP comes from, null when it comes
     * straight from a CDP. Its number starts again each year: the one of
     * the RP's year goes first, then the most recent.
     *
     * @throws InvalidRpBasico
     */
    private function contractRegistration(RpBasico $rp): ?object
    {
        if ($rp->contractRegistration === null) {
            return null;
        }

        $registration = $this->db->table('ccp_registro_contrato')
            ->where('codigo', $rp->contractRegistration)
            ->where('estado', '!=', 'N')
            ->orderByRaw('vigencia = ? desc', [$rp->fiscalYear()])
            ->orderByDesc('vigencia')
            ->first();
        if ($registration === null) {
            throw new InvalidRpBasico('El registro de contrato no existe o está anulado.');
        }

        return $registration;
    }

    /**
     * Si el valor del RP no es el del registro de contrato. Solo deja
     * seguir cuando el usuario aceptó la diferencia, y sobre el valor del
     * contrato que hay ahora, no uno que cambió después de leer la alerta.
     *
     * @throws InvalidRpBasico
     */
    private function differsFromContract(RpBasico $rp, float $total, float $contractValue): bool
    {
        if ($rp->contractValue !== null && round($rp->contractValue, 2) !== round($contractValue, 2)) {
            throw new InvalidRpBasico('El valor del registro de contrato '.$rp->contractRegistration.' cambió a '.self::money($contractValue).'. Vuelva a escoger el contrato.');
        }
        if (round($contractValue, 2) === $total) {
            return false;
        }
        if (! $rp->differenceAccepted) {
            throw new InvalidRpBasico('El valor del rp ('.self::money($total).') es diferente al del registro de contrato '.$rp->contractRegistration.' ('.self::money($contractValue).'). Debe aceptar la diferencia para continuar.');
        }

        return true;
    }

    /**
     * La decisión de guardar un RP con un valor distinto al del contrato, en
     * una entrada aparte de la de crear, con un nombre que se puede buscar.
     */
    private function recordAcceptedDifference(object $registration, string $fiscalYear, int $number, float $total, AuditoriaCdp $audit): void
    {
        $contractValue = (float) $registration->valor;
        (new AuditoriaCdpLog($this->db, AuditoriaCdpLog::RP))->record(
            new AuditoriaCdp($audit->context, $audit->userDocument, $audit->userName, $audit->optionName.self::ACCEPTED_DIFFERENCE),
            AuditAction::Create,
            'Aceptar diferencia con el contrato',
            $number,
            new AuditDetail([
                'RP' => "{$number} de {$fiscalYear}",
                'Registro de contrato' => "{$registration->codigo} de {$registration->vigencia}",
                'Contrato' => (string) $registration->contrato,
                'Valor del registro de contrato' => AuditDetail::amount($contractValue),
                'Valor del RP' => AuditDetail::amount($total),
                'Diferencia (RP - contrato)' => AuditDetail::amount($total - $contractValue),
                'Decisión' => 'Leyó la alerta de que los valores son diferentes y aceptó continuar',
            ]),
        );
    }

    /**
     * Writes a `ccpetrp_detalle` row; saldo is the value, as the legacy page
     * wrote it.
     *
     * @param  array<string, string|float|null>  $row
     */
    private function insertLine(string $fiscalYear, int $number, string $movementType, string $state, array $row): void
    {
        $this->db->table('ccpetrp_detalle')->insert([
            'vigencia' => $fiscalYear, 'consvigencia' => $number, 'estado' => $state, 'saldo' => $row['valor'],
            'saldo_liberado' => 0, 'tipo_mov' => $movementType, 'codigo_politicap' => '',
            ...$row,
        ]);
    }

    private static function money(float $value): string
    {
        return '$'.number_format($value, 2, ',', '.');
    }

    private static function dmy(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }
}
