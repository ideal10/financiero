<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionRetenciones;

/**
 * Lo que un documento retuvo, recaudó, descontó o pagó por un concepto.
 */
final readonly class Movimiento
{
    /**
     * @param  string  $date  Y-m-d
     * @param  string  $thirdParty  el documento del tercero
     * @param  float  $base  sobre lo que se retuvo; 0 en un pago
     */
    public function __construct(
        public ConceptoDeclarado $concept,
        public DocumentoOrigen $source,
        public int $number,
        public string $date,
        public string $thirdParty,
        public string $detail,
        public float $base,
        public float $value,
        public CuentaOrigen $account,
    ) {
    }
}
