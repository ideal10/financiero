<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

/**
 * Un artículo de un documento por registrar.
 */
final readonly class LineaBorrador
{
    /**
     * @param  int  $cantidad  en diezmilésimas (Decimales::CANTIDAD)
     * @param  int|null  $costo  en centavos; null en lo que sale, porque se calcula
     * @param  string  $referencia  la serie o el lote de lo que entra
     * @param  int|null  $capaId  de cuál entrada sale, en identificación específica
     * @param  string  $cuenta  la contrapartida
     */
    public function __construct(
        public int $articuloId,
        public int $cantidad,
        public ?int $costo = null,
        public string $referencia = '',
        public ?int $capaId = null,
        public string $centroCosto = '',
        public string $cuenta = '',
    ) {
    }
}
