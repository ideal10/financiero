<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Ingresos;

/**
 * A property tax income code (`tesoingresos_predial`) as Buscar lists it.
 *
 * The codes AMS posts property tax receipts under (01–04, see
 * ContabilizacionReciboCaja::incomeCode()) live here; their accounting comes
 * from `tesoingresos_predial_det`, which this screen only reads.
 */
final readonly class IngresoPredial
{
    /**
     * Codes whose state cannot be switched: the legacy screen showed a padlock
     * instead of the switch for them. It compared with `==`, so a numeric
     * code equal to one of them ("1", "001") is locked too; isLocked() keeps
     * that loose comparison.
     */
    public const array LOCKED_CODES = ['01', '02', '03', 'P07', 'P64'];

    /** `tipoIngreso` values with their own label; anything else is NORMAL. */
    public const array INCOME_TYPES = ['salud' => 'SALUD', 'sgr' => 'SGR', 'sgp' => 'SGP', 'educacion' => 'EDUCACION'];

    /**
     * @param  string  $budgetAccount  `cuentapres` of the code's first active module 4 line (see IngresoPredialRepository)
     * @param  string  $concept  `concepto` of that same line
     */
    public function __construct(
        public string $code,
        public string $name,
        public string $budgetAccount,
        public string $concept,
        public string $incomeType,
        public string $status,
    ) {
    }

    /**
     * @param  object  $row  a `tesoingresos_predial` row (codigo, nombre, estado, tipoIngreso)
     * @param  object|null  $line  its first `tesoingresos_predial_det` line (concepto, cuentapres), if any
     */
    public static function fromRow(object $row, ?object $line): self
    {
        return new self(
            (string) $row->codigo,
            (string) $row->nombre,
            $line === null ? '' : (string) $line->cuentapres,
            $line === null ? '' : (string) $line->concepto,
            self::incomeTypeLabel((string) $row->tipoIngreso),
            (string) $row->estado,
        );
    }

    /**
     * The legacy label: exact, case-sensitive match, NORMAL otherwise.
     */
    public static function incomeTypeLabel(string $incomeType): string
    {
        return self::INCOME_TYPES[$incomeType] ?? 'NORMAL';
    }

    public static function isLockedCode(string $code): bool
    {
        // Loose on purpose: the legacy page compared with ==.
        return in_array($code, self::LOCKED_CODES, false);
    }

    public function isActive(): bool
    {
        return $this->status === 'S';
    }

    /**
     * @return array{code: string, name: string, budget_account: string, concept: string, income_type: string, status: string, locked: bool}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'budget_account' => $this->budgetAccount,
            'concept' => $this->concept,
            'income_type' => $this->incomeType,
            'status' => $this->status,
            'locked' => self::isLockedCode($this->code),
        ];
    }
}
