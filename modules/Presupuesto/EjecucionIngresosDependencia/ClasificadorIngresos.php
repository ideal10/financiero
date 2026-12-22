<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresosDependencia;

use Modules\Presupuesto\EjecucionIngresos\MovimientoIngreso;

/**
 * Los rubros de los clasificadores de ingresos elegidos
 * (`ccpet_clasificadoringresos_det`, tipo C). Se guardan completos
 * (`cuenta-fuente-dependencia-vigencia-medio`) o, los más viejos, como
 * `cuenta-fuente`, que vale para cualquier dependencia, vigencia y medio.
 *
 * Diferencias deliberadas: la legacy solo encontraba los completos (con los
 * otros la tabla salía vacía) y partía mal las cuentas con auxiliar
 * (`1.1.02-01-…`).
 */
final readonly class ClasificadorIngresos
{
    /**
     * @param  array<string, true>  $rubros
     */
    private function __construct(private array $rubros)
    {
    }

    /**
     * @param  list<string>  $rubros
     */
    public static function desde(array $rubros): self
    {
        return new self(array_fill_keys(array_map(trim(...), $rubros), true));
    }

    public function incluye(MovimientoIngreso $movimiento): bool
    {
        $corto = $movimiento->cuenta.'-'.$movimiento->fuente;

        return isset($this->rubros[$corto]) || isset($this->rubros[implode('-', [$corto, $movimiento->seccion, $movimiento->vigenciaGasto, $movimiento->medioPago])]);
    }
}
