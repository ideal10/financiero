<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoCdp;

/**
 * Una fila del reporte de disponibilidades: un CDP en un rubro (y un CPC), con
 * lo disponible neto de reversiones y lo que sus RP comprometieron, obligaron
 * y pagaron en el rango. `expedido` es el valor inicial, sin las reversiones.
 */
final readonly class FilaConsolidadoCdp
{
    public function __construct(
        public string $cdp,
        public string $vigencia,
        public string $fecha,
        public string $rubro,
        public string $descripcion,
        public string $solicitante,
        public string $objeto,
        public float $expedido,
        public float $disponibilidad,
        public float $compromiso,
        public float $obligacion,
        public float $pago,
        public string $fuente = '',
    ) {
    }

    /** Lo disponible que no se ha comprometido, sin el -0.0 que deja una resta. */
    public function saldo(): float
    {
        return round($this->disponibilidad - $this->compromiso, 2) + 0.0;
    }

    public function fechaMostrada(): string
    {
        return implode('/', array_reverse(explode('-', substr($this->fecha, 0, 10))));
    }

    /**
     * @return array<string, string|float>
     */
    public function toArray(): array
    {
        return [
            'cdp' => $this->cdp,
            'vigencia' => $this->vigencia,
            'fecha' => $this->fechaMostrada(),
            'rubro' => $this->rubro,
            'descripcion' => $this->descripcion,
            'solicitante' => $this->solicitante,
            'objeto' => $this->objeto,
            'disponibilidad' => $this->disponibilidad,
            'compromiso' => $this->compromiso,
            'saldo' => $this->saldo(),
            'obligacion' => $this->obligacion,
            'pago' => $this->pago,
        ];
    }
}
