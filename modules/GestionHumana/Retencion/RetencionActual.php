<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

use Modules\GestionHumana\Prestacion\Pesos;

/**
 * Lo que se calcula hoy, con lo que ya se había escogido o escrito. La retención que era la
 * calculada sigue al cálculo; la que se escribió se conserva.
 */
final class RetencionActual
{
    /**
     * @param  list<FilaRetencion>  $calculadas
     * @param  list<array<string, mixed>>  $anteriores  de cada persona: documento, nombre, calculada, retencion y tipo_pago
     * @return array{filas: list<array<string, mixed>>, cambios: list<string>}  las de FilaRetencion::toArray(); cambios, en qué difieren
     */
    public static function de(array $calculadas, array $anteriores): array
    {
        $porDocumento = array_column(array_map(static fn (array $fila): array => ['llave' => 'd'.($fila['documento'] ?? '')] + $fila, $anteriores), null, 'llave');
        $filas = [];
        $cambios = [];
        foreach ($calculadas as $calculada) {
            $fila = $calculada->toArray();
            $antes = $porDocumento['d'.$calculada->documento] ?? null;
            unset($porDocumento['d'.$calculada->documento]);
            if ($antes === null) {
                $filas[] = $fila;
                $cambios[] = "{$calculada->nombre} no estaba y ahora tiene pagos.";

                continue;
            }
            $sigue = self::sigueAlCalculo($antes);
            $filas[] = [
                ...$fila,
                'retencion' => $sigue ? $calculada->calculada : ($antes['retencion'] ?? null),
                'tipo_pago' => in_array((string) ($antes['tipo_pago'] ?? ''), array_column($calculada->variables, 'codigo'), true) ? (string) $antes['tipo_pago'] : $fila['tipo_pago'],
            ];
            if (is_numeric($antes['calculada'] ?? null) && (int) $antes['calculada'] !== $calculada->calculada) {
                $cambios[] = "{$calculada->nombre}: la retención calculada pasa de ".Pesos::escribir((float) $antes['calculada']).' a '.Pesos::escribir($calculada->calculada)
                    .($sigue ? '.' : '. Se conserva la que se escribió, '.Pesos::escribir((float) $antes['retencion']).'.');
            }
        }
        foreach ($porDocumento as $antes) {
            $cambios[] = ($antes['nombre'] ?? $antes['documento']).' ya no tiene pagos en la preliquidación.';
        }

        return ['filas' => $filas, 'cambios' => $cambios];
    }

    /** @param  array<string, mixed>  $antes  las guardadas antes de que existiera el cálculo no tienen `calculada` */
    private static function sigueAlCalculo(array $antes): bool
    {
        return is_numeric($antes['calculada'] ?? null) && is_numeric($antes['retencion'] ?? null) && (float) $antes['calculada'] === (float) $antes['retencion'];
    }
}
