<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

/**
 * Cantidades y valores como enteros, para que ninguna cuenta pierda un
 * centavo: una cantidad son diezmilésimas y un valor, centavos. El servidor no
 * tiene BCMath.
 */
final class Decimales
{
    public const int CANTIDAD = 4;

    public const int VALOR = 2;

    /** Cifras enteras que caben en las columnas DECIMAL(18, …) y en un entero. */
    private const int CIFRAS = 14;

    /**
     * @param  int  $escala  CANTIDAD o VALOR
     * @return int|null null si no es un número con hasta esas cifras decimales
     */
    public static function leer(string $texto, int $escala): ?int
    {
        if (preg_match('/^(-?)(\d{1,'.self::CIFRAS.'})(?:\.(\d+))?$/', trim($texto), $partes) !== 1) {
            return null;
        }
        $decimales = rtrim($partes[3] ?? '', '0');
        if (strlen($decimales) > $escala) {
            return null;
        }
        $entero = (int) ($partes[2].str_pad($decimales, $escala, '0'));

        return $partes[1] === '-' ? -$entero : $entero;
    }

    /**
     * Como lo guarda la base: "-12.5000".
     */
    public static function texto(int $numero, int $escala): string
    {
        $cifras = str_pad((string) abs($numero), $escala + 1, '0', STR_PAD_LEFT);

        return ($numero < 0 ? '-' : '').substr($cifras, 0, -$escala).'.'.substr($cifras, -$escala);
    }

    /**
     * Una cantidad como se le dice a una persona: "12.5".
     */
    public static function cantidad(int $numero): string
    {
        return rtrim(rtrim(self::texto($numero, self::CANTIDAD), '0'), '.');
    }

    /**
     * El costo de una parte: $costo × $parte ÷ $total, al centavo más cercano.
     * Si sale todo, es todo el costo: así no quedan centavos sin unidades.
     *
     * El producto no cabe en un entero, así que se divide cifra por cifra.
     */
    public static function proporcion(int $costo, int $parte, int $total): int
    {
        if ($parte === $total) {
            return $costo;
        }
        $cociente = 0;
        $residuo = 0;
        foreach (str_split(decbin($parte)) as $bit) {
            $cociente *= 2;
            $residuo *= 2;
            if ($bit === '1') {
                $cociente += intdiv($costo, $total);
                $residuo += $costo % $total;
            }
            $cociente += intdiv($residuo, $total);
            $residuo %= $total;
        }

        return $residuo * 2 >= $total ? $cociente + 1 : $cociente;
    }

    /**
     * El costo de una unidad, en centavos; 0 si no hay ninguna.
     */
    public static function unitario(int $costo, int $cantidad): int
    {
        if ($cantidad === 0) {
            return 0;
        }
        $unidad = 10 ** self::CANTIDAD;
        $entero = intdiv($costo, $cantidad) * $unidad;
        $residuo = $costo % $cantidad;

        // De a una cifra: $residuo × 10.000 podría no caber.
        for ($peso = intdiv($unidad, 10); $peso >= 1; $peso = intdiv($peso, 10)) {
            $residuo *= 10;
            $entero += intdiv($residuo, $cantidad) * $peso;
            $residuo %= $cantidad;
        }

        return $residuo * 2 >= $cantidad ? $entero + 1 : $entero;
    }
}
