<?php

declare(strict_types=1);

namespace Modules\GestionHumana\DiferenciasAportes;

/** Empareja lo liquidado con lo recalculado, por empleado y aporte. */
final class ComparacionAportes
{
    /**
     * Suma los renglones del cálculo por empleado.
     *
     * @param  iterable<array<string, mixed>>  $renglones  con documento y los campos de Aporte; se saltan los de total
     * @param  list<Aporte>  $aportes
     * @return array<string, array<string, float>>  por 'd' y el documento, y el campo del aporte
     */
    public static function sumar(iterable $renglones, array $aportes): array
    {
        $sumas = [];
        foreach ($renglones as $renglon) {
            if (($renglon['type'] ?? '') === 'total') {
                continue;
            }
            $clave = 'd'.$renglon['documento'];
            foreach ($aportes as $aporte) {
                $sumas[$clave][$aporte->value] = ($sumas[$clave][$aporte->value] ?? 0.0) + (float) $renglon[$aporte->value];
            }
        }

        return $sumas;
    }

    /**
     * Solo los que cambian, por nombre y en el orden de los aportes. Un
     * empleado que falta en un lado cuenta como cero.
     *
     * @param  array<string, array<string, float>>  $liquidado
     * @param  array<string, array<string, float>>  $recalculado
     * @param  array<string, string>  $nombres  por 'd' y el documento
     * @param  bool  $conRedondeo  incluye las de 100 pesos o menos
     * @return list<Diferencia>
     */
    public static function comparar(int $mes, array $liquidado, array $recalculado, array $nombres, bool $conRedondeo): array
    {
        $documentos = array_keys($liquidado + $recalculado);
        usort($documentos, static fn (string $a, string $b): int => [$nombres[$a] ?? '', $a] <=> [$nombres[$b] ?? '', $b]);

        $diferencias = [];
        foreach ($documentos as $documento) {
            foreach (Aporte::cases() as $aporte) {
                $diferencia = new Diferencia($mes, substr($documento, 1), $nombres[$documento] ?? '', $aporte, $liquidado[$documento][$aporte->value] ?? 0.0, $recalculado[$documento][$aporte->value] ?? 0.0);
                if (abs($diferencia->valor()) >= 1 && ($conRedondeo || ! $diferencia->esDeRedondeo())) {
                    $diferencias[] = $diferencia;
                }
            }
        }

        return $diferencias;
    }
}
