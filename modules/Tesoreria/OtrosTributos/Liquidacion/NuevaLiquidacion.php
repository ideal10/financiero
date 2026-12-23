<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos\Liquidacion;

/**
 * Lo que Crear y Ver mandan a guardar de una liquidación de otros tributos,
 * ya validado por LiquidacionForm.
 */
final readonly class NuevaLiquidacion
{
    /**
     * @param  string  $date  Y-m-d
     * @param  list<LiquidacionLine>  $lines
     */
    public function __construct(
        public string $date,
        public string $thirdParty,
        public string $concept,
        public array $lines,
    ) {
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
