<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

/** Lo que el empleado soportó para restar cada mes (artículo 387). */
final readonly class Deducciones
{
    /**
     * @param  float  $vivienda  intereses del crédito de vivienda, de un mes
     * @param  float  $medicina  medicina prepagada o seguro de salud, de un mes
     */
    public function __construct(public bool $dependientes = false, public float $vivienda = 0, public float $medicina = 0)
    {
    }
}
