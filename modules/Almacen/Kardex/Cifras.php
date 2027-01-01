<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

/**
 * Las cantidades y los valores se calculan en enteros, para no perder ni
 * inventar centavos: diezmilésimas de unidad y centavos.
 */
final class Cifras
{
    public const int CANTIDAD = 10_000;

    public const int VALOR = 100;

    public static function cantidad(string|int|float|null $cantidad): int
    {
        return (int) round((float) $cantidad * self::CANTIDAD);
    }

    public static function valor(string|int|float|null $valor): int
    {
        return (int) round((float) $valor * self::VALOR);
    }

    /**
     * Como lo guarda una columna DECIMAL.
     */
    public static function decimal(int $cifra, int $escala): string
    {
        return ($cifra < 0 ? '-' : '').intdiv(abs($cifra), $escala).'.'.str_pad((string) (abs($cifra) % $escala), strlen((string) $escala) - 1, '0', STR_PAD_LEFT);
    }

    /**
     * La cantidad como se lee, sin ceros de más: 1.5.
     */
    public static function leida(int $cantidad): string
    {
        return rtrim(rtrim(number_format($cantidad / self::CANTIDAD, 4), '0'), '.');
    }

    /**
     * @param  int  $decimales  los de la moneda, 0 a 2
     */
    public static function redondear(float $centavos, int $decimales): int
    {
        return (int) round($centavos, $decimales - 2);
    }
}
