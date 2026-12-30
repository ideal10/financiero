<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

/** Los números de la cuenta, escritos como en Preliquidación: puntos de miles y coma decimal. */
final class Pesos
{
    public static function escribir(float $valor): string
    {
        return '$'.number_format($valor, 0, ',', '.');
    }

    /** Con decimales solo si los tiene. */
    public static function numero(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 2, ',', '.'), '0'), ',');
    }
}
