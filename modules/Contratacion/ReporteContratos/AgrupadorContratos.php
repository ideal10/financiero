<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

/**
 * Reúne cada contrato con sus adiciones:
 *
 * - la adición marcada va con el principal que se le escogió, o con el
 *   contrato de ese principal si él también es una adición;
 * - la que no se marcó se reconoce por tener el número, el contratista y la
 *   vigencia de otro contrato. El principal es el que inicia primero;
 * - si dice ser una adición y su contratista no coincide (una cédula mal
 *   escrita), va con el único contrato de ese número en la vigencia;
 * - un registro con el mismo CDP que otro del contrato no es una adición: es
 *   el mismo contrato registrado dos veces.
 */
final class AgrupadorContratos
{
    /**
     * @param  list<RegistroLeido>  $registros  sin los anulados
     * @return list<array{principal: RegistroLeido, adiciones: list<RegistroLeido>, repetidos: list<RegistroLeido>}>
     */
    public static function agrupar(array $registros): array
    {
        usort($registros, static fn (RegistroLeido $a, RegistroLeido $b): int => [$a->inicio ?: $a->fecha, $a->id] <=> [$b->inicio ?: $b->fecha, $b->id]);
        $porId = [];
        $contratos = [];
        foreach ($registros as $registro) {
            $porId[$registro->id] = $registro;
            $llave = self::llave($registro);
            if ($llave === '') {
                continue;
            }
            // Una adición solo queda de principal si no hay nada más con su número.
            $actual = $contratos[$llave] ?? null;
            if ($actual === null || (self::esAdicion($actual) && ! self::esAdicion($registro))) {
                $contratos[$llave] = $registro;
            }
        }

        $porNumero = [];
        foreach ($contratos as $contrato) {
            if (! self::esAdicion($contrato)) {
                $porNumero[self::numero($contrato)][] = $contrato;
            }
        }
        foreach ($contratos as $llave => $contrato) {
            $mismoNumero = $porNumero[self::numero($contrato)] ?? [];
            if (self::esAdicion($contrato) && count($mismoNumero) === 1) {
                $contratos[$llave] = $mismoNumero[0];
            }
        }

        $grupos = [];
        foreach ($registros as $registro) {
            $principal = self::principal($registro, $porId, $contratos);
            $grupos[$principal->id] ??= ['principal' => $principal, 'adiciones' => [], 'repetidos' => []];
            if ($principal->id === $registro->id) {
                continue;
            }
            $cdps = array_map(static fn (RegistroLeido $otro): string => $otro->vigencia.'|'.$otro->cdp, [$principal, ...$grupos[$principal->id]['adiciones']]);
            $grupos[$principal->id][in_array($registro->vigencia.'|'.$registro->cdp, $cdps, true) ? 'repetidos' : 'adiciones'][] = $registro;
        }

        return array_values($grupos);
    }

    /**
     * Los números de contrato, por "vigencia|número", que tienen más de un
     * contrato.
     *
     * @param  list<array{principal: RegistroLeido, adiciones: list<RegistroLeido>, repetidos: list<RegistroLeido>}>  $grupos
     * @return array<string, true>
     */
    public static function numerosRepetidos(array $grupos): array
    {
        $veces = array_count_values(array_map(
            static fn (array $grupo): string => self::numero($grupo['principal']),
            array_filter($grupos, static fn (array $grupo): bool => $grupo['principal']->contrato !== ''),
        ));

        return array_map(static fn (): bool => true, array_filter($veces, static fn (int $cantidad): bool => $cantidad > 1));
    }

    public static function esAdicion(RegistroLeido $registro): bool
    {
        return $registro->esAdicion || $registro->diceAdicion();
    }

    /**
     * @param  array<int, RegistroLeido>  $porId
     * @param  array<string, RegistroLeido>  $contratos
     */
    private static function principal(RegistroLeido $registro, array $porId, array $contratos): RegistroLeido
    {
        $visto = [];
        while ($registro->principal !== 0 && isset($porId[$registro->principal]) && ! isset($visto[$registro->id])) {
            $visto[$registro->id] = true;
            $registro = $porId[$registro->principal];
        }

        return $contratos[self::llave($registro)] ?? $registro;
    }

    private static function llave(RegistroLeido $registro): string
    {
        return trim($registro->contrato) === '' ? '' : self::numero($registro).'|'.$registro->documento;
    }

    public static function numero(RegistroLeido $registro): string
    {
        return $registro->vigencia.'|'.$registro->numero();
    }
}
