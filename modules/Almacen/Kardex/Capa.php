<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

/**
 * Unidades con su valor: lo que queda de una entrada, o la parte de ella que
 * tomó una salida.
 */
final readonly class Capa
{
    /**
     * @param  int|null  $entrada  el movimiento que las trajo; null en promedio o si no había existencia
     * @param  int  $cantidad  en diezmilésimas
     * @param  int  $valor  en centavos
     * @param  bool  $isProvisional  salieron sin existencia: falta su costo real
     */
    public function __construct(public ?int $entrada, public int $cantidad, public int $valor, public bool $isProvisional = false)
    {
    }

    /**
     * Lo que cuestan esas unidades de la capa. Las últimas se llevan el resto,
     * para que no queden centavos sin unidades.
     */
    public function costoDe(int $cantidad, int $decimales): int
    {
        return $cantidad === $this->cantidad ? $this->valor : Cifras::redondear($this->valor * ($cantidad / $this->cantidad), $decimales);
    }

    /**
     * Toma unidades de las capas, en el orden en que vienen. En eso está toda
     * la diferencia entre los métodos: PEPS da primero la más antigua, UEPS la
     * más reciente y promedio tiene una sola.
     *
     * @param  list<self>  $capas
     * @return list<self> lo tomado de cada una; suma menos que lo pedido si no alcanza
     */
    public static function tomar(array $capas, int $cantidad, int $decimales): array
    {
        $tomadas = [];
        foreach ($capas as $capa) {
            $parte = min($cantidad, $capa->cantidad);
            if ($parte <= 0) {
                break;
            }
            $tomadas[] = new self($capa->entrada, $parte, $capa->costoDe($parte, $decimales), $capa->isProvisional);
            $cantidad -= $parte;
        }

        return $tomadas;
    }

    /**
     * @param  list<self>  $capas
     */
    public static function cantidadDe(array $capas): int
    {
        return array_sum(array_map(static fn (self $capa): int => $capa->cantidad, $capas));
    }

    /**
     * @param  list<self>  $capas
     */
    public static function valorDe(array $capas): int
    {
        return array_sum(array_map(static fn (self $capa): int => $capa->valor, $capas));
    }
}
