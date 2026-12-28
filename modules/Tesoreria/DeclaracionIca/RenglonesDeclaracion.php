<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionIca;

/**
 * Los renglones del formulario único de ICA, como los muestra Ver.
 *
 * @phpstan-type Renglon array{line: int, name: string, value: float, is_total: bool}
 */
final class RenglonesDeclaracion
{
    private const array BASE = [
        8 => 'Total ingresos en todo el país',
        9 => 'Menos ingresos fuera de este municipio',
        10 => 'Total ingresos en este municipio',
        11 => 'Menos devoluciones, rebajas y descuentos',
        12 => 'Menos exportaciones',
        13 => 'Menos venta de activos fijos',
        14 => 'Menos actividades excluidas o no sujetas y otros ingresos no gravados',
        15 => 'Menos otras actividades exentas en este municipio',
        16 => 'Total ingresos gravables',
        17 => 'Total impuesto de las actividades',
        18 => 'Generación de energía: capacidad instalada (kW)',
        19 => 'Impuesto Ley 56 de 1981',
    ];

    private const array BASE_TOTALS = [10, 16, 17];

    /**
     * La base gravable; vacía en las declaraciones anteriores a 2018, que no la
     * guardaban.
     *
     * @return list<Renglon>
     */
    public static function base(?object $row): array
    {
        return $row === null ? [] : array_map(
            static fn (int $line, string $name): array => self::line($line, $name, (float) ($row->{sprintf('formulario_id%02d', $line)} ?? 0), in_array($line, self::BASE_TOTALS, true)),
            array_keys(self::BASE),
            self::BASE,
        );
    }

    /**
     * La liquidación privada.
     *
     * @param  float  $toPay  lo que se cobró (`tesoindustria.valortotal`)
     * @return list<Renglon>
     */
    public static function settlement(?object $row, float $toPay): array
    {
        if ($row === null) {
            return [];
        }
        $value = static fn (string $column): float => (float) ($row->{$column} ?? 0);
        $amounts = ValoresDeclaracion::fromRow($row);

        return [
            self::line(20, 'Impuesto de industria y comercio', $value('industria')),
            self::line(21, 'Impuesto de avisos y tableros', $value('avisos')),
            self::line(22, 'Unidades comerciales adicionales del sector financiero', $value('formulario_id22')),
            self::line(23, 'Sobretasa bomberil', $value('bomberil')),
            self::line(24, 'Sobretasa de seguridad', $value('formulario_id24')),
            self::line(25, 'Total impuesto a cargo', $amounts->tax + $amounts->signs + $amounts->fire, true),
            self::line(26, 'Menos exención o exoneración sobre el impuesto', $value('formulario_id26')),
            self::line(27, 'Menos retenciones que le practicaron', $value('retenciones')),
            self::line(28, 'Menos autorretenciones', $value('formulario_id28')),
            self::line(29, 'Menos anticipo liquidado el año anterior', $value('antivigant')),
            self::line(30, 'Anticipo del año siguiente', $value('antivigact')),
            self::line(31, 'Sanciones', $value('sanciones')),
            self::line(32, 'Menos saldo a favor del periodo anterior', $value('formulario_id32')),
            // Se guarda en negativo.
            self::line(34, 'Total saldo a favor', abs($value('saldofavor'))),
            self::line(36, 'Menos descuento por pronto pago', $amounts->discounts),
            self::line(37, 'Intereses de mora', $amounts->interest),
            self::line(39, 'Pago voluntario', $value('formulario_id39')),
            self::line(40, 'Total a pagar', $toPay, true),
        ];
    }

    /**
     * @return Renglon
     */
    private static function line(int $line, string $name, float $value, bool $isTotal = false): array
    {
        return ['line' => $line, 'name' => $name, 'value' => $value, 'is_total' => $isTotal];
    }
}
