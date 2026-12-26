<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CierreCaja;

/**
 * Reparte un recibo en sus ingresos, con los códigos que ya usaban los cierres
 * de caja (01-01, 02-04…). El reparto suma siempre lo que dice el recibo:
 *
 * - si la liquidación trae menos, la diferencia sale en una línea aparte;
 * - si trae más (una cuota de ICA, un descuento), se reparte en proporción.
 *
 * Diferencias deliberadas con teso-cierrecaja.php: leía predial e ICA solo si
 * `tesoingresos_det` tenía parametrizada la vigencia del usuario, y sin eso los
 * dejaba por fuera del detalle sin avisar; y redondeaba los intereses hacia
 * arriba, con lo que el detalle no cuadraba con el total.
 */
final class DesgloseRecibo
{
    /** La columna name de tesocierrecajadetalle. */
    private const int NAME_LENGTH = 100;

    /**
     * @param  array<string, mixed>|null  $settled  la suma de `tesoliquidapredial_det`, o null si no está
     * @return list<array{code: string, name: string, value: float}>
     */
    public static function propertyTax(float $value, ?array $settled): array
    {
        $amount = static fn (string $column): float => (float) ($settled[$column] ?? 0);
        // El descuento es sobre el predial y la bomberil, en proporción.
        $base = $amount('predial') + $amount('bomberil');
        $paid = $base > 0 ? max(0.0, 1 - $amount('descuentos') / $base) : 0.0;

        return self::fit($value, [
            ['01-01', 'IMPUESTO PREDIAL', $amount('predial') * $paid],
            ['01-02', 'SOBRETASA BOMBERIL', $amount('bomberil') * $paid],
            ['01-03', 'SOBRETASA AMBIENTAL', $amount('medioambiente')],
            ['01-PO2', 'INTERESES PREDIAL', $amount('intpredial')],
            ['01-PO4', 'INTERESES SOBRETASA BOMBERIL', $amount('intbomb')],
            ['01-PO7', 'INTERESES SOBRETASA AMBIENTAL', $amount('intmedioambiente')],
        ], ['01-OTR', 'OTROS VALORES DE LA FACTURA PREDIAL']);
    }

    /**
     * @param  array<string, mixed>|null  $settled  la fila de `tesoindustria_det`, o null si no está
     * @return list<array{code: string, name: string, value: float}>
     */
    public static function industryAndCommerce(float $value, ?array $settled): array
    {
        $amount = static fn (string $column): float => (float) ($settled[$column] ?? 0);

        return self::fit($value, [
            ['02-04', 'INDUSTRIA Y COMERCIO', max(0.0, $amount('industria') - $amount('retenciones') + $amount('sanciones') + $amount('intereses'))],
            ['02-05', 'AVISOS Y TABLEROS', $amount('avisos')],
            ['02-06', 'SOBRETASA BOMBERIL - ICA', $amount('bomberil')],
        ], ['02-OTR', 'OTROS VALORES DE INDUSTRIA Y COMERCIO']);
    }

    /**
     * Un recibo que ya trae sus ingresos.
     *
     * @param  list<array{0: string, 1: string, 2: float}>  $lines  código, nombre y valor
     * @return list<array{code: string, name: string, value: float}>
     */
    public static function own(float $value, array $lines): array
    {
        return self::fit($value, $lines, ['SIN-DET', 'VALOR SIN INGRESO EN EL RECIBO']);
    }

    /**
     * @param  list<array{0: string, 1: string, 2: float}>  $lines
     * @param  array{0: string, 1: string}  $rest  la línea para lo que falte
     * @return list<array{code: string, name: string, value: float}>
     */
    private static function fit(float $value, array $lines, array $rest): array
    {
        $lines = array_values(array_filter($lines, static fn (array $line): bool => round($line[2], 2) > 0));
        $sum = array_sum(array_column($lines, 2));
        $ratio = $sum > $value ? $value / $sum : 1.0;
        // Un recibo en pesos cerrados se reparte en pesos cerrados.
        $decimals = floor($value) === $value ? 0 : 2;

        $fitted = [];
        foreach ($lines as [$code, $name, $amount]) {
            $fitted[] = ['code' => mb_strtoupper(trim($code)), 'name' => mb_substr(trim($name), 0, self::NAME_LENGTH), 'value' => round($amount * $ratio, $decimals)];
        }

        $missing = round($value - array_sum(array_column($fitted, 'value')), 2);
        if ($missing === 0.0) {
            return $fitted;
        }
        // Lo que deja el redondeo va a la línea mayor; una diferencia de verdad, aparte.
        if ($fitted !== [] && ($missing < 0 || $missing < count($fitted))) {
            $largest = array_search(max(array_column($fitted, 'value')), array_column($fitted, 'value'), true);
            $fitted[$largest]['value'] = round($fitted[$largest]['value'] + $missing, 2);

            return $fitted;
        }

        return [...$fitted, ['code' => $rest[0], 'name' => $rest[1], 'value' => $missing]];
    }
}
