<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionCuipo;

use Modules\Presupuesto\EjecucionGastos\FiltrosEjecucion;
use Modules\Presupuesto\EjecucionGastos\InvalidEjecucionGastos;

/**
 * Los filtros de la ejecución CUIPO: los de la ejecución general, siempre de
 * inversión (2.3) y sin clasificador, y cómo se agrupan las filas.
 */
final readonly class FiltrosCuipo
{
    /** Cada proyecto con su presupuesto y, debajo, su ejecución por cuenta CCPET. */
    public const string POR_PROYECTO = 'proyecto';

    /** El árbol de cuentas CCPET y, debajo de cada cuenta, los proyectos que la ejecutaron. */
    public const string POR_CUENTA = 'cuenta';

    public const array NOMBRES_AGRUPACION = [self::POR_PROYECTO => 'Por proyecto', self::POR_CUENTA => 'Por cuenta CCPET'];

    public function __construct(
        public FiltrosEjecucion $ejecucion,
        public string $agrupar = self::POR_PROYECTO,
    ) {
    }

    /**
     * Los filtros del formulario: los de FiltrosEjecucion::desde() más `agrupar`.
     *
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidEjecucionGastos
     */
    public static function desde(array $entrada): self
    {
        $agrupar = is_scalar($entrada['agrupar'] ?? null) ? trim((string) $entrada['agrupar']) : '';
        $agrupar = $agrupar === '' ? self::POR_PROYECTO : $agrupar;
        if (! isset(self::NOMBRES_AGRUPACION[$agrupar])) {
            throw new InvalidEjecucionGastos('Revise los filtros.', ['agrupar' => ['La agrupación no es válida.']]);
        }

        return new self(FiltrosEjecucion::desde(['tipo_gasto' => '2.3', 'clasificador' => ''] + $entrada), $agrupar);
    }
}
