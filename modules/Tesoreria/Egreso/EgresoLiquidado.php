<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use Modules\Contabilidad\Comprobante\ComprobanteLine;

/**
 * Un egreso calculado, sin guardar: lo que muestra la revisión de Crear y lo que
 * después se escribe.
 */
final readonly class EgresoLiquidado
{
    /**
     * @param  FormaPago|null  $payment  null si todavía no se dijo con qué se paga
     * @param  list<ComprobanteLine>  $entries  las líneas del comprobante, si ya se puede armar
     * @param  string  $refusal  lo que impide guardarlo, o vacío
     */
    public function __construct(
        public OrdenPorPagar $order,
        public PagosAnteriores $previous,
        public PagoOrden $paid,
        public ?FormaPago $payment = null,
        public array $entries = [],
        public string $refusal = '',
    ) {
    }
}
