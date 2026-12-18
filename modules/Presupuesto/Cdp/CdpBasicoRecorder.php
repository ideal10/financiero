<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Audit\AuditAction;
use Illuminate\Database\Connection;

/**
 * Saves a CDP básico (201) and reverses one (401, 402), as the guardarCdp
 * action of vue/presupuesto_ccp/ccp-cdpbasico.php did, in one transaction
 * with the audit entries.
 *
 * Kept quirks, each with a test:
 * - the number is the year's highest 201 number plus one, read when saving;
 * - with `configbasica.restriccion_fechas = 'S'` the date may not be
 *   earlier than the year's latest 201 CDP in state S or C;
 * - a line stores the expense type's name, cut to the column's 15
 *   characters, not its id;
 * - a reversal sets state R on every `ccpetcdp` row of the CDP, the 201
 *   one included, even when it is partial;
 * - a reversal header is written only when the CDP has none yet (value
 *   and balance 0, the CDP's requester); a later partial reversal only
 *   adds lines;
 * - a reversal writes every line of the CDP, those reversing 0 included;
 * - the general audit log names the menu option with ucfirst(strtolower()),
 *   which leaves accented capitals as they are ("Cdp bÁsico").
 *
 * Deliberate differences, each with a test: every value is bound, the
 * whole save is one transaction, and the balance of each line is checked
 * here (the legacy screen only checked it in the browser).
 */
final readonly class CdpBasicoRecorder
{
    /** `ccpet_funciones.nombre` of the CDP. */
    private const string AUDIT_FUNCTION = 'Cdp';

    public function __construct(
        private Connection $db,
        private SaldoRubroQuery $budgetBalances,
        private SaldoCdpQuery $cdpBalances,
        private CdpBasicoCatalog $catalog,
    ) {
    }

    /**
     * @return int the CDP's number
     *
     * @throws InvalidCdpBasico
     */
    public function create(CdpBasico $cdp, string $userLogin, AuditoriaCdp $audit): int
    {
        return $this->db->transaction(function () use ($cdp, $userLogin, $audit): int {
            $fiscalYear = $cdp->fiscalYear();
            $this->assertDateAllowed($cdp);
            $expenseTypes = array_column($this->catalog->expenseTypes(), 'name', 'id');
            $this->assertLines($cdp, $expenseTypes);

            $number = 1 + (int) $this->db->table('ccpetcdp')
                ->where('vigencia', $fiscalYear)
                ->where('tipo_mov', '201')
                ->lockForUpdate()
                ->max('consvigencia');

            $total = $cdp->total();
            $this->db->table('ccpetcdp')->insert([
                'vigencia' => $fiscalYear, 'consvigencia' => $number, 'fecha' => $cdp->date, 'valor' => $total,
                'estado' => 'S', 'solicita' => $cdp->requestedBy, 'objeto' => $cdp->purpose, 'saldo' => $total,
                'tipo_mov' => '201', 'user' => $userLogin,
            ]);
            foreach ($cdp->lines as $line) {
                $this->insertLine($fiscalYear, $number, '201', 'S', $line->value, [
                    'cuenta' => $line->account,
                    'productoservicio' => $line->cpc,
                    'fuente' => $line->source,
                    'indicador_producto' => $line->program,
                    'medio_pago' => $line->paymentMethod,
                    'codigo_vigenciag' => $line->expenseValidity,
                    'bpim' => $line->project,
                    'seccion_presupuestal' => $line->budgetSection,
                    'tipo_gasto' => mb_substr($expenseTypes[$line->expenseType] ?? '', 0, 15),
                    'divipola' => $line->divipola,
                    'chip' => $line->chip,
                ]);
            }
            $this->audit($audit, AuditAction::Create, 'Crear', $number);

            return $number;
        });
    }

    /**
     * @throws InvalidCdpBasico
     */
    public function reverse(ReversionCdp $reversal, string $userLogin, AuditoriaCdp $audit): void
    {
        $this->db->transaction(function () use ($reversal, $userLogin, $audit): void {
            $fiscalYear = $reversal->fiscalYear();
            $yearEnd = CdpReversibleQuery::yearEnd($fiscalYear);
            $header = $this->db->table('ccpetcdp')
                ->where('vigencia', $fiscalYear)
                ->where('tipo_mov', '201')
                ->where('consvigencia', $reversal->cdpNumber)
                ->lockForUpdate()
                ->first();
            if ($header === null || $this->cdpBalances->balance($reversal->cdpNumber, $fiscalYear, $yearEnd) <= 0) {
                throw new InvalidCdpBasico('Sin saldo. No tiene saldo en este cdp.');
            }

            $lines = $this->db->table('ccpetcdp_detalle')
                ->where('vigencia', $fiscalYear)
                ->where('tipo_mov', '201')
                ->where('consvigencia', $reversal->cdpNumber)
                ->orderByDesc('cuenta')
                ->get()
                ->map(fn ($row): LineaCdp => LineaCdp::fromRow((array) $row))
                ->all();

            $values = [];
            foreach ($lines as $line) {
                $balance = $this->cdpBalances->balance($reversal->cdpNumber, $fiscalYear, $yearEnd, $line);
                $value = $reversal->values[$line->id] ?? $balance;
                if ($value < 0) {
                    throw new InvalidCdpBasico('Valor inválido. El valor a reversar no puede ser menor a cero');
                }
                if (round($value, 2) > round($balance, 2)) {
                    throw new InvalidCdpBasico('Valor inválido. El valor a reversar no puede ser mayor al valor original ('.number_format($balance, 2, ',', '.').')');
                }
                $values[$line->id] = $value;
            }

            $this->db->table('ccpetcdp')
                ->where('consvigencia', $reversal->cdpNumber)
                ->where('vigencia', $fiscalYear)
                ->update(['estado' => 'R']);

            $hasReversal = $this->db->table('ccpetcdp')
                ->where('consvigencia', $reversal->cdpNumber)
                ->where('vigencia', $fiscalYear)
                ->where('tipo_mov', 'like', '4%')
                ->exists();
            if (! $hasReversal) {
                $this->db->table('ccpetcdp')->insert([
                    'vigencia' => $fiscalYear, 'consvigencia' => $reversal->cdpNumber, 'fecha' => $reversal->date, 'valor' => 0,
                    'estado' => 'R', 'solicita' => (string) $header->solicita, 'objeto' => $reversal->description, 'saldo' => 0,
                    'tipo_mov' => $reversal->movementType, 'user' => $userLogin,
                ]);
            }

            foreach ($lines as $line) {
                $this->insertLine($fiscalYear, $reversal->cdpNumber, $reversal->movementType, 'R', $values[$line->id], [
                    'cuenta' => trim($line->account),
                    'productoservicio' => trim($line->productOrService),
                    'fuente' => trim($line->source),
                    'indicador_producto' => trim($line->program),
                    'medio_pago' => $line->paymentMethod,
                    'codigo_vigenciag' => $line->expenseValidity,
                    'bpim' => trim($line->project),
                    'seccion_presupuestal' => $line->budgetSection,
                    'tipo_gasto' => $line->expenseType,
                    'divipola' => $line->divipola,
                    'chip' => $line->chip,
                ]);
            }
            $this->audit($audit, AuditAction::Reverse, 'Reversar', $reversal->cdpNumber);
        });
    }

    /**
     * @throws InvalidCdpBasico
     */
    private function assertDateAllowed(CdpBasico $cdp): void
    {
        if ($this->db->table('configbasica')->value('restriccion_fechas') !== 'S') {
            return;
        }

        $latest = $this->db->table('ccpetcdp')
            ->where('vigencia', $cdp->fiscalYear())
            ->whereIn('estado', ['S', 'C'])
            ->where('tipo_mov', '201')
            ->max('fecha');
        if ($latest !== null && $cdp->date < (string) $latest) {
            throw new InvalidCdpBasico("La fecha del nuevo CDP basico no puede ser anterior a la del último CDP basico creado ({$latest})");
        }
    }

    /**
     * Each line needs a known expense type, a CPC when its account takes
     * one (of the account's family, from its last digit), and a value no
     * higher than its budget line's balance less the lines before it on
     * the same budget line.
     *
     * @param  array<string, string>  $expenseTypes  name by id
     *
     * @throws InvalidCdpBasico
     */
    private function assertLines(CdpBasico $cdp, array $expenseTypes): void
    {
        $used = [];
        foreach ($cdp->lines as $line) {
            if (! isset($expenseTypes[$line->expenseType])) {
                throw new InvalidCdpBasico('Falta escoger el tipo de gasto.');
            }
            $classifier = $this->catalog->cpcClassifier($line->account);
            if ($classifier !== '' && $line->cpc === '') {
                throw new InvalidCdpBasico('Falta escoger el código CPC.');
            }
            if ($line->cpc !== '' && ($line->cpc[0] !== substr($line->account, -1) || $this->catalog->cpcName($line->cpc) === null)) {
                throw new InvalidCdpBasico('Código CPC equivocado. Este código no pertenece a esta cuenta ccpet.');
            }

            $filters = $line->balanceFilters($cdp->fiscalYear());
            $key = $filters->key();
            $used[$key] = ($used[$key] ?? 0.0) + $line->value;
            $balance = $this->budgetBalances->balance($filters);
            if (round($used[$key], 2) > round($balance, 2)) {
                throw new InvalidCdpBasico('No tiene este saldo disponible. El valor no puede ser mayor al saldo disponible ('.number_format($balance, 2, ',', '.').') de la cuenta '.$line->account.'.');
            }
        }
    }

    /**
     * Writes a `ccpetcdp_detalle` row. The columns the legacy INSERT left
     * out get the empty values the server filled in.
     *
     * @param  array<string, string>  $classifiers
     */
    private function insertLine(string $fiscalYear, int $number, string $movementType, string $state, float $value, array $classifiers): void
    {
        $this->db->table('ccpetcdp_detalle')->insert([
            'vigencia' => $fiscalYear, 'consvigencia' => $number, 'valor' => $value, 'estado' => $state, 'saldo' => $value,
            'saldo_liberado' => 0, 'tipo_mov' => $movementType, 'codigo_politicap' => '', 'meta' => '',
            ...$classifiers,
        ]);
    }

    private function audit(AuditoriaCdp $audit, AuditAction $action, string $legacyAction, int $number): void
    {
        $functionId = (int) ($this->db->table('ccpet_funciones')->where('nombre', self::AUDIT_FUNCTION)->value('id') ?? 0);
        $this->db->table('ccpet_auditoria')->insert([
            'ccpet_funciones_id' => $functionId, 'nombre' => '', 'accion' => $legacyAction,
            'cedula' => $audit->userDocument, 'usuario' => mb_substr($audit->userName, 0, 25),
            'ip' => $audit->context->ipAddress, 'consecutivo' => (string) $number,
        ]);

        $context = $audit->context;
        if ($context->moduleId === 0) {
            return;
        }
        $this->db->table('auditoria')->insert([
            'modulo_id' => $context->moduleId, 'opcion_id' => $context->optionId, 'usuario_id' => $context->userId,
            'accion' => $action->value, 'ip' => $context->ipAddress, 'nombre_funcion' => ucfirst(strtolower($audit->optionName)),
            'fecha' => $context->recordedAt, 'consecutivo' => (string) $number, 'detalle' => '',
        ]);
    }
}
