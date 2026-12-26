<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastos;

/**
 * Los rubros de un clasificador de gastos (`ccpet_clasificadorgastos_det`,
 * tipo C), para dejar en la ejecución solo los movimientos de esos rubros.
 *
 * Lee los dos formatos de `rubros`:
 * - el de la pantalla de clasificadores: `cuenta-fuente-dependencia-vigencia-medio`
 *   en funcionamiento (la cuenta puede tener auxiliar, `2.1.1.01-01-…`) y
 *   `programatico-bpin-[meta-]fuente-dependencia-vigencia-medio` en inversión;
 * - el viejo que comparaba la legacy: `cuenta-fuente` y `programatico-bpin-fuente`.
 * Un rubro solo compara las partes que tiene (la meta, que puede llevar
 * guiones, no se compara: la ejecución no la lleva). La legacy comparaba siempre como el formato viejo,
 * así que con el nuevo dejaba por fuera toda la inversión.
 */
final readonly class ClasificadorRubros
{
    /**
     * @param  list<array<string, string>>  $patrones
     */
    private function __construct(private array $patrones)
    {
    }

    /**
     * @param  list<string>  $rubros
     */
    public static function desde(array $rubros): self
    {
        $patrones = [];
        foreach ($rubros as $rubro) {
            $patron = self::patron(trim($rubro));
            if ($patron !== null) {
                $patrones[] = $patron;
            }
        }

        return new self($patrones);
    }

    public function incluye(Movimiento $movimiento): bool
    {
        $campos = [
            'clase' => $movimiento->clase,
            'cuenta' => $movimiento->cuenta,
            'programatico' => $movimiento->programatico,
            'bpim' => $movimiento->bpim,
            'fuente' => $movimiento->fuente,
            'seccion' => $movimiento->seccion,
            'vigencia_gasto' => $movimiento->vigenciaGasto,
            'medio_pago' => $movimiento->medioPago,
        ];
        foreach ($this->patrones as $patron) {
            if (array_intersect_key($campos, $patron) == $patron) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, string>|null
     */
    private static function patron(string $rubro): ?array
    {
        if ($rubro === '') {
            return null;
        }
        $partes = explode('-', $rubro);
        if (str_contains($partes[0], '.')) {
            if (count($partes) >= 5) {
                return [
                    'clase' => Movimiento::FUNCIONAMIENTO,
                    'cuenta' => implode('-', array_slice($partes, 0, -4)),
                    'fuente' => $partes[count($partes) - 4],
                    'seccion' => $partes[count($partes) - 3],
                    'vigencia_gasto' => $partes[count($partes) - 2],
                    'medio_pago' => $partes[count($partes) - 1],
                ];
            }

            return count($partes) >= 2
                ? ['clase' => Movimiento::FUNCIONAMIENTO, 'cuenta' => implode('-', array_slice($partes, 0, -1)), 'fuente' => $partes[count($partes) - 1]]
                : ['clase' => Movimiento::FUNCIONAMIENTO, 'cuenta' => $partes[0]];
        }
        if (count($partes) >= 6) {
            $fin = array_slice($partes, -4);

            return [
                'clase' => Movimiento::INVERSION,
                'programatico' => $partes[0],
                'bpim' => $partes[1],
                'fuente' => $fin[0],
                'seccion' => $fin[1],
                'vigencia_gasto' => $fin[2],
                'medio_pago' => $fin[3],
            ];
        }
        if (count($partes) === 3) {
            return ['clase' => Movimiento::INVERSION, 'programatico' => $partes[0], 'bpim' => $partes[1], 'fuente' => $partes[2]];
        }

        return null;
    }
}
