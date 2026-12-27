<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

/**
 * Lo que un egreso paga de un rubro de la obligación.
 */
final readonly class PagoRubro
{
    /**
     * @param  float  $previous  lo que ya habían pagado otros egresos
     * @param  float  $gross  lo que paga este, sin descontar las retenciones
     * @param  array<string, float>  $withheld  id de la retención => lo que se le descuenta
     */
    public function __construct(
        public OrdenPorPagarLinea $line,
        public float $previous,
        public float $gross,
        public array $withheld,
    ) {
    }

    /** Lo que se podía pagar antes de este egreso. */
    public function balance(): float
    {
        return round(max(0.0, $this->line->value - $this->previous), 2);
    }

    public function withheldTotal(): float
    {
        return round(array_sum($this->withheld), 2);
    }

    public function net(): float
    {
        return round($this->gross - $this->withheldTotal(), 2);
    }
}
