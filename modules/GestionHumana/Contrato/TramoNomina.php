<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

/** Los días de un mes que se pagan con el salario de un cargo. */
final readonly class TramoNomina
{
    /**
     * @param  string  $desde  Y-m-d
     * @param  string  $hasta  Y-m-d
     * @param  int  $dias  de sueldo: el mes de la nómina tiene 30
     * @param  int  $vacaciones  los que quitan sus vacaciones
     * @param  int  $incapacidad  los que quitan sus incapacidades y licencias
     */
    public function __construct(
        public int $cargo,
        public string $nombreCargo,
        public float $salario,
        public string $desde,
        public string $hasta,
        public int $dias,
        public int $vacaciones = 0,
        public int $incapacidad = 0,
    ) {
    }
}
