<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Liquidacion;

/** Lo que un empleado ya cotizó en las otras liquidaciones del mismo mes. */
final readonly class AportesDelMes
{
    /**
     * @param  float  $base  la que cuenta para la tarifa del fondo y el tope
     * @param  float  $baseVacaciones  la parte de $base que son vacaciones ya aportadas al pagarlas
     * @param  float  $fondo  lo descontado para el fondo de solidaridad
     */
    public function __construct(
        public float $base = 0,
        public float $baseVacaciones = 0,
        public float $fondo = 0,
    ) {
    }
}
