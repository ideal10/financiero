<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Certificado;

/**
 * A limit in UVT of the declaration of form 220, with its pesos of the year.
 *
 * The values are the DIAN's. admfiscales.uvt is not used: several entities have
 * it empty or with the value of another year.
 */
final class TopeUvt
{
    /** @var array<string, int> pesos of one UVT, by year */
    private const array VALUES = ['2022' => 38004, '2023' => 42412, '2024' => 47065, '2025' => 49799, '2026' => 52374];

    /** "1.400 UVT ($53.206.000)", rounded to thousands; without pesos in a year not listed. */
    public static function label(int $units, string $year): string
    {
        $label = number_format($units, 0, ',', '.').' UVT';
        $value = self::VALUES[$year] ?? null;

        return $value === null ? $label : $label.' ($'.number_format(round($units * $value, -3), 0, ',', '.').')';
    }
}
