<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

/** Lo que una fuente pone en una meta, dentro de un proyecto. */
final readonly class FuenteDeMeta
{
    /**
     * @param  float  $cantidad  su parte de la cantidad certificada, según el valor certificado de cada fuente
     * @param  bool  $repartido  si comparte presupuesto con otra meta del mismo proyecto
     * @param  array{banco: float, definitivo: float, certificado: float, cdp: float, rp: float, cxp: float, egreso: float}  $valores
     */
    public function __construct(
        public string $codigo,
        public string $nombre,
        public string $medioPago,
        public float $cantidad,
        public bool $repartido,
        public array $valores,
    ) {
    }

    /** La cantidad que equivale a lo ejecutado, al costo por unidad de lo certificado. */
    public function cantidadDe(string $campo): float
    {
        return $this->valores['certificado'] > 0.0 ? round($this->cantidad * $this->valores[$campo] / $this->valores['certificado'], 2) : 0.0;
    }
}
