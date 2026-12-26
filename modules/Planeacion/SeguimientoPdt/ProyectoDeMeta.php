<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

/** La parte de un proyecto en una meta. */
final readonly class ProyectoDeMeta
{
    /**
     * @param  string  $vigencia  la última en la que tiene recursos en la meta
     * @param  float  $certificado  la cantidad de la meta en sus certificados
     * @param  bool  $repartido  si comparte presupuesto con otra meta del mismo proyecto
     * @param  array{banco: float, definitivo: float, certificado: float, cdp: float, rp: float, cxp: float, egreso: float}  $valores
     * @param  list<FuenteDeMeta>  $fuentes  de dónde salen
     */
    public function __construct(
        public string $bpin,
        public string $nombre,
        public string $responsable,
        public string $vigencia,
        public float $certificado,
        public bool $repartido,
        public array $valores,
        public array $fuentes,
    ) {
    }
}
