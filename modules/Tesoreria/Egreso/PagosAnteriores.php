<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

/**
 * Lo que ya pagaron los egresos vigentes de una obligación, por rubro.
 */
final readonly class PagosAnteriores
{
    /**
     * @param  list<array{number: int, date: string, gross: float, withheld: float, net: float}>  $payments  los egresos vigentes, del primero al último
     * @param  array<int, float>  $gross  id de la línea => lo pagado, sin descontar retenciones
     * @param  array<int, array<string, float>>  $withheld  id de la línea => id de la retención => lo retenido
     */
    public function __construct(
        public array $payments = [],
        public array $gross = [],
        public array $withheld = [],
    ) {
    }

    public function grossOf(OrdenPorPagarLinea $line): float
    {
        return $this->gross[$line->id] ?? 0.0;
    }

    public function withheldOf(OrdenPorPagarLinea $line, RetencionOrden $withholding): float
    {
        return $this->withheld[$line->id][$withholding->id] ?? 0.0;
    }
}
