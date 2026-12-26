<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

use Modules\Presupuesto\EjecucionGastos\ClasificadorRubros;
use Modules\Presupuesto\EjecucionGastos\Movimiento;

/**
 * Los rubros de los clasificadores elegidos (`ccpet_clasificadorgastos_det`,
 * tipo C), como los comparaba setCuentaDatos() de la legacy:
 * - funcionamiento: `cuenta-fuente-dependencia-vigencia-medio`;
 * - inversión con meta: `programatico-bpin-meta-fuente-dependencia-vigencia-medio`;
 * - inversión sin meta: `programatico-bpin-fuente-dependencia-vigencia-medio`,
 *   que incluye el rubro con cualquier meta.
 *
 * Diferencias deliberadas: una cuenta con auxiliar (`2.1.1.01-01-…`) se lee
 * completa (la legacy tomaba solo lo que iba antes del primer guion y no la
 * encontraba nunca); los códigos viejos, sin dependencia, vigencia ni medio
 * (`cuenta-fuente`, `programatico-bpin-fuente`), valen para todos, como en la
 * ejecución general (la legacy los ignoraba aquí).
 */
final readonly class ClasificadorDependencia
{
    /**
     * @param  array<string, true>  $rubros  la llave de cada rubro completo (ver RubroDependencia::llave()); uno de inversión sin meta vale para todas
     * @param  ClasificadorRubros  $viejos  los códigos sin todas sus partes
     */
    private function __construct(private array $rubros, private ClasificadorRubros $viejos)
    {
    }

    /**
     * @param  list<string>  $rubros
     */
    public static function desde(array $rubros): self
    {
        $llaves = [];
        $viejos = [];
        foreach ($rubros as $texto) {
            $rubro = RubroDependencia::desdeCodigo($texto);
            if ($rubro === null) {
                $viejos[] = $texto;
            } else {
                $llaves[$rubro->llave()] = true;
            }
        }

        return new self($llaves, ClasificadorRubros::desde($viejos));
    }

    public function incluye(RubroDependencia $rubro): bool
    {
        return isset($this->rubros[$rubro->llave()])
            || isset($this->rubros[$rubro->sinMeta()->llave()])
            || $this->viejos->incluye($rubro->clase === RubroDependencia::INVERSION
                ? Movimiento::inversion('', 0.0, $rubro->programatico, $rubro->bpim, $rubro->fuente, $rubro->dependencia, $rubro->vigenciaGasto, $rubro->medioPago)
                : Movimiento::funcionamiento('', 0.0, $rubro->cuenta, $rubro->fuente, $rubro->dependencia, $rubro->vigenciaGasto, $rubro->medioPago));
    }
}
