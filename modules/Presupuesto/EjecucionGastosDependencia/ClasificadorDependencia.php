<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

/**
 * Los rubros de los clasificadores elegidos (`ccpet_clasificadorgastos_det`,
 * tipo C), como los comparaba setCuentaDatos() de la legacy:
 * - funcionamiento: `cuenta-fuente-dependencia-vigencia-medio`;
 * - inversión con meta: `programatico-bpin-meta-fuente-dependencia-vigencia-medio`;
 * - inversión sin meta: `programatico-bpin-fuente-dependencia-vigencia-medio`,
 *   que incluye el rubro con cualquier meta.
 *
 * Diferencia deliberada: una cuenta con auxiliar (`2.1.1.01-01-…`) se lee
 * completa; la legacy tomaba solo lo que iba antes del primer guion y no la
 * encontraba nunca.
 */
final readonly class ClasificadorDependencia
{
    /**
     * @param  array<string, true>  $rubros  la llave de cada rubro con meta o de funcionamiento (ver RubroDependencia::llave())
     * @param  array<string, true>  $sinMeta  la llave, con la meta vacía, de cada rubro de inversión escrito sin meta
     */
    private function __construct(private array $rubros, private array $sinMeta)
    {
    }

    /**
     * @param  list<string>  $rubros
     */
    public static function desde(array $rubros): self
    {
        $llaves = [];
        $sinMeta = [];
        foreach ($rubros as $texto) {
            $partes = explode('-', trim($texto));
            $cantidad = count($partes);
            if ($cantidad >= 5 && str_contains($partes[0], '.')) {
                [$fuente, $dependencia, $vigencia, $medio] = array_slice($partes, -4);
                $llaves[RubroDependencia::funcionamiento(implode('-', array_slice($partes, 0, -4)), $fuente, $dependencia, $vigencia, $medio)->llave()] = true;
            } elseif ($cantidad === 7) {
                $llaves[RubroDependencia::inversion(...$partes)->llave()] = true;
            } elseif ($cantidad === 6) {
                $sinMeta[RubroDependencia::inversion($partes[0], $partes[1], '', $partes[2], $partes[3], $partes[4], $partes[5])->llave()] = true;
            }
        }

        return new self($llaves, $sinMeta);
    }

    public function incluye(RubroDependencia $rubro): bool
    {
        if (isset($this->rubros[$rubro->llave()])) {
            return true;
        }

        return $rubro->clase === RubroDependencia::INVERSION
            && isset($this->sinMeta[RubroDependencia::inversion($rubro->programatico, $rubro->bpim, '', $rubro->fuente, $rubro->dependencia, $rubro->vigenciaGasto, $rubro->medioPago)->llave()]);
    }
}
