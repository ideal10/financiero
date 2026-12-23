<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * A goods and services settlement to save. LiquidacionForm builds it from
 * what the screen posts.
 */
final readonly class Liquidacion
{
    public const string NO_CAUSATION = '2';

    /** The note the legacy screen put before the concept of a settlement without causation. */
    public const string NO_CAUSATION_NOTE = 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - ';

    /**
     * @param  string  $causation  1 Sí, 2 No
     * @param  string  $costCenter  el de todas las líneas, vacío si tienen varios
     * @param  list<LiquidacionLine>  $lines
     * @param  list<RetencionLiquidacion>  $withholdings
     */
    public function __construct(
        public string $date,
        public string $fiscalYear,
        public string $causation,
        public string $costCenter,
        public string $concept,
        public string $thirdParty,
        public array $lines,
        public array $withholdings,
    ) {
    }

    public function hasCausation(): bool
    {
        return $this->causation !== self::NO_CAUSATION;
    }

    /**
     * The concept as it is saved: in capitals (ASCII only, as strtoupper()
     * did) and, without causation, after the note that says so.
     */
    public function savedConcept(): string
    {
        return strtoupper(($this->hasCausation() ? '' : self::NO_CAUSATION_NOTE).$this->concept);
    }

    /**
     * The sum of the net values: the settlement's value and its voucher's
     * debits and credits.
     */
    public function netTotal(): float
    {
        return array_sum(array_map(fn (LiquidacionLine $line): float => $line->netValue, $this->lines));
    }
}
