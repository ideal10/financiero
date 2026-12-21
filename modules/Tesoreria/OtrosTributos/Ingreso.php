<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

/**
 * An income code of "otros tributos" (`tesoingresos`) as Buscar lists it.
 *
 * Its accounting lines live in `tesoingresos_det`; the cash receipts, the
 * unclassified collections and the liquidations post with the lines of the
 * code's latest `vigencia` (ContabilizacionOtrosRecaudos, RecaudoRecorder).
 *
 * The columns keep the legacy labels:
 *   - Tipo: S is "Simple", anything else "Compuesto";
 *   - Presupuesto and Concepto only for simple codes; a compound one shows
 *     no account and "-" as concept;
 *   - Destino/Tercero: the destination (`terceros`: '' OTROS, D, M, N; any
 *     other value shows nothing) and "TERCEROS" when `is_tercero` is 1,
 *     "PROPIO" otherwise;
 *   - Afecta presupuesto, only for simple codes: `is_cuenta` 1 is "No", 2
 *     "Si", anything else (NULL, 0) nothing;
 *   - Tipo ingreso: `tipoIngreso` upper-cased.
 */
final readonly class Ingreso
{
    public const array DESTINATIONS = ['' => 'OTROS', 'D' => 'DEPARTAMENTAL', 'M' => 'MUNICIPAL', 'N' => 'NACIONAL'];

    /** The account of a code that posts to the budget is empty ("Cuenta sin asignar"). */
    public const string ACCOUNT_MISSING = 'sin_cuenta';

    /** The account of a simple code is not among the selected income accounts ("Cuenta no habilitada"). */
    public const string ACCOUNT_DISABLED = 'no_habilitada';

    /**
     * @param  string  $budgetAccount  the simple code's account ('' for a compound one)
     * @param  string  $concept  "code-name" of the simple code's concept, "-" for a compound one
     * @param  string  $accountState  '', ACCOUNT_MISSING or ACCOUNT_DISABLED
     */
    public function __construct(
        public string $code,
        public string $name,
        public string $type,
        public string $budgetAccount,
        public string $destination,
        public string $affectsBudget,
        public string $concept,
        public string $incomeType,
        public string $accountState,
        public ?IngresoDiagnostico $diagnosis = null,
    ) {
    }

    /**
     * @param  object  $row  a `tesoingresos` row (codigo, nombre, tipo, terceros, tipoIngreso, is_tercero, is_cuenta)
     * @param  list<object>  $lines  its module 4 lines of its latest year (concepto, cuentapres), in `id_det` order
     * @param  string|null  $conceptName  the name of the first line's concept, null when it has none
     * @param  bool  $accountEnabled  whether the first line's account is a selected income account
     * @param  IngresoDiagnostico|null  $diagnosis  what is wrong with its parametrization, null when not checked
     */
    public static function fromRow(object $row, array $lines, ?string $conceptName, bool $accountEnabled, ?IngresoDiagnostico $diagnosis = null): self
    {
        $simple = (string) $row->tipo === 'S';
        $first = $lines[0] ?? null;
        $postsToBudget = (int) $row->is_tercero === 2 && (int) $row->is_cuenta === 2;

        $accountState = '';
        if ($postsToBudget && $simple) {
            if ($first === null || (string) $first->cuentapres === '') {
                $accountState = self::ACCOUNT_MISSING;
            } elseif (! $accountEnabled) {
                $accountState = self::ACCOUNT_DISABLED;
            }
        } elseif ($postsToBudget && array_filter($lines, static fn (object $line): bool => (string) $line->cuentapres === '') !== []) {
            $accountState = self::ACCOUNT_MISSING;
        }

        return new self(
            (string) $row->codigo,
            (string) $row->nombre,
            (string) $row->tipo,
            $simple && $first !== null ? (string) $first->cuentapres : '',
            self::destinationLabel((string) $row->terceros, (int) $row->is_tercero === 1),
            $simple ? self::affectsBudgetLabel($row->is_cuenta) : '',
            $simple ? ($first === null ? '' : (string) $first->concepto).'-'.($conceptName ?? '') : '-',
            mb_strtoupper((string) $row->tipoIngreso),
            $accountState,
            $diagnosis,
        );
    }

    public static function destinationLabel(string $destination, bool $thirdParty): string
    {
        return (self::DESTINATIONS[$destination] ?? '').'-'.($thirdParty ? 'TERCEROS' : 'PROPIO');
    }

    public static function affectsBudgetLabel(mixed $isCuenta): string
    {
        return match ((string) $isCuenta) {
            '1' => 'No',
            '2' => 'Si',
            default => '',
        };
    }

    public function typeLabel(): string
    {
        return $this->type === 'S' ? 'Simple' : 'Compuesto';
    }

    /**
     * @return array{code: string, name: string, type: string, type_label: string, budget_account: string, destination: string, affects_budget: string, concept: string, income_type: string, account_state: string}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type,
            'type_label' => $this->typeLabel(),
            'budget_account' => $this->budgetAccount,
            'destination' => $this->destination,
            'affects_budget' => $this->affectsBudget,
            'concept' => $this->concept,
            'income_type' => $this->incomeType,
            'account_state' => $this->accountState,
            'problems' => $this->diagnosis->errors ?? [],
            'warnings' => $this->diagnosis->warnings ?? [],
        ];
    }
}
