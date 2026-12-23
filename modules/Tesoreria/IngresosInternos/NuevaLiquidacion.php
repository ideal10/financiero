<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

/**
 * Lo que Crear y Ver mandan a guardar de una liquidación de ingresos
 * internos, ya validado por LiquidacionForm. El concepto va sin el aviso de
 * "no requiere causación": ese lo pone storedConcept().
 */
final readonly class NuevaLiquidacion
{
    /**
     * @param  string  $date  Y-m-d
     * @param  bool  $accounted  si lleva causación contable
     * @param  bool  $withFunds  con situación de fondos (CSF) o sin ella (SSF)
     * @param  list<LiquidacionLine>  $lines
     */
    public function __construct(
        public string $date,
        public string $thirdParty,
        public bool $accounted,
        public bool $withFunds,
        public string $concept,
        public array $lines,
    ) {
    }

    /**
     * El concepto como queda en la tabla. Que no lleva causación solo se
     * guarda ahí: no hay una columna para eso.
     */
    public function storedConcept(): string
    {
        return ($this->accounted ? '' : Liquidacion::NO_ACCOUNTING_PREFIX).$this->concept;
    }

    public function fiscalYear(): string
    {
        return substr($this->date, 0, 4);
    }

    /**
     * La suma de las líneas, redondeada a centavos.
     */
    public function total(): float
    {
        return round(array_sum(array_map(static fn (LiquidacionLine $line): float => (float) $line->value, $this->lines)), 2);
    }
}
