<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoRp;

/**
 * Pone en las filas del reporte lo obligado o pagado de un RP. Las llaves son
 * "vigencia|número|cuenta|…", con los demás clasificadores del rubro (ver
 * LineaRubro). El reporte de disponibilidades lo usa igual con los CDP.
 *
 * Un valor va a la fila de su misma llave. Si el rubro del documento no es
 * ninguno de los del RP (pasa en nóminas sin fuente o sin BPIN), se reparte
 * entre las filas de ese RP que tengan pendiente, primero las de su cuenta; lo
 * que sobre queda en la primera de ellas, con el saldo negativo a la vista.
 * Lo de un RP sin filas no se reparte.
 */
final readonly class RepartoRubros
{
    /**
     * @param  array<string, float>  $valores  lo obligado o pagado, por llave
     * @param  array<string, float>  $topes  lo que admite cada fila (lo comprometido o lo obligado)
     * @return array<string, float> el valor de cada fila de `$topes`
     */
    public static function repartir(array $valores, array $topes): array
    {
        $filas = [];
        $filasDelRp = [];
        foreach ($topes as $llave => $tope) {
            $filas[$llave] = $valores[$llave] ?? 0.0;
            $filasDelRp[self::documento($llave)][] = $llave;
        }

        foreach (array_diff_key($valores, $topes) as $llave => $valor) {
            $candidatas = $filasDelRp[self::documento($llave)] ?? [];
            if ($candidatas === []) {
                continue;
            }
            $cuenta = explode('|', $llave)[2];
            usort($candidatas, static fn (string $a, string $b): int => (explode('|', $b)[2] === $cuenta) <=> (explode('|', $a)[2] === $cuenta));
            $resto = $valor;
            foreach ($candidatas as $fila) {
                $parte = min($resto, max(0.0, $topes[$fila] - $filas[$fila]));
                if ($parte > 0) {
                    $filas[$fila] += $parte;
                    $resto -= $parte;
                }
            }
            $filas[$candidatas[0]] += $resto;
        }

        return array_map(static fn (float $valor): float => round($valor, 2) + 0.0, $filas);
    }

    /** El "vigencia|número" de una llave. */
    public static function documento(string $llave): string
    {
        return implode('|', array_slice(explode('|', $llave), 0, 2));
    }
}
