<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoTerceros;

/**
 * Lo que se le debe al tercero por los conceptos elegidos en el periodo
 * (ver PagoTercerosLiquidacion).
 */
final readonly class LiquidacionPago
{
    /**
     * @param  list<PagoLinea>  $lines
     * @param  list<array{line: PagoLinea, payment: int}>  $alreadyPaid  lo que no se incluye porque otro pago activo ya lo tiene
     * @param  list<string>  $problems  lo que impide guardar: el pago quedaría incompleto
     * @param  list<string>  $notices  lo que el usuario debe revisar, sin impedirle guardar
     */
    public function __construct(
        public array $lines,
        public array $alreadyPaid = [],
        public array $problems = [],
        public array $notices = [],
    ) {
    }

    public function total(): float
    {
        return round(array_sum(array_map(static fn (PagoLinea $line): float => $line->value, $this->lines)), 2);
    }
}
