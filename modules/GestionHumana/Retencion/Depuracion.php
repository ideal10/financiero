<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

/** De lo pagado a la base sobre la que se retiene, en pesos. */
final readonly class Depuracion
{
    /**
     * @param  float  $exenta  la parte exenta del 25 %
     * @param  float  $aceptado  lo que se resta de deducciones y parte exenta, después del tope
     */
    public function __construct(
        public float $ingresos,
        public float $aportes,
        public float $dependientes,
        public float $vivienda,
        public float $medicina,
        public float $exenta,
        public float $aceptado,
    ) {
    }

    public function neto(): float
    {
        return max(0.0, $this->ingresos - $this->aportes);
    }

    public function pedido(): float
    {
        return $this->dependientes + $this->vivienda + $this->medicina + $this->exenta;
    }

    public function base(): float
    {
        return max(0.0, $this->neto() - $this->aceptado);
    }
}
