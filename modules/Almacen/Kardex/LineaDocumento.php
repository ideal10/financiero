<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

/**
 * Un artículo de un documento.
 */
final readonly class LineaDocumento
{
    /**
     * @param  int  $cantidad  en diezmilésimas
     * @param  int  $unitario  el costo digitado, en centavos y sin impuesto
     * @param  float  $impuesto  el porcentaje
     * @param  int|null  $destino  la bodega que recibe un traslado
     * @param  int|null  $origen  el movimiento que devuelve una devolución
     */
    public function __construct(
        public int $articulo,
        public int $bodega,
        public int $cantidad,
        public int $unitario = 0,
        public float $impuesto = 0.0,
        public bool $sumaImpuesto = false,
        public ?int $destino = null,
        public ?int $origen = null,
    ) {
    }

    /**
     * @throws InvalidKardex
     */
    public static function fromInput(Input $read): self
    {
        $cantidad = $read->number('cantidad', 'la cantidad', Cifras::CANTIDAD, 2);
        $impuesto = $read->number('impuesto', 'el impuesto', Cifras::VALOR, 2) / Cifras::VALOR;

        return new self(
            $read->id('articulo') ?? throw new InvalidKardex('Hay una línea sin artículo.'),
            $read->id('bodega') ?? throw new InvalidKardex('Hay una línea sin bodega.'),
            $cantidad > 0 ? $cantidad : throw new InvalidKardex('La cantidad debe ser mayor que cero.'),
            $read->number('unitario', 'el costo unitario', Cifras::VALOR, 2),
            $impuesto <= 100 ? $impuesto : throw new InvalidKardex('El impuesto no puede pasar del 100 %.'),
            $read->flag('suma_impuesto'),
            $read->id('destino'),
            $read->id('origen'),
        );
    }

    /**
     * Lo que entra al kardex.
     */
    public function costo(Parametros $parametros): int
    {
        $suma = match ($parametros->impuesto) {
            'sumar' => true,
            'no_sumar' => false,
            default => $this->sumaImpuesto,
        };

        return Cifras::redondear($this->cantidad / Cifras::CANTIDAD * $this->unitario * ($suma ? 1 + $this->impuesto / 100 : 1), $parametros->decimales);
    }
}
