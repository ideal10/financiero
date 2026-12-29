<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

/** Lo que una fuente pone en una meta, dentro de un proyecto. */
final readonly class FuenteDeMeta
{
    /**
     * @param  bool  $repartido  si comparte presupuesto con otra meta del mismo proyecto
     * @param  array{banco: float, definitivo: float, certificado: float, cdp: float, rp: float, cxp: float, egreso: float}  $valores
     */
    public function __construct(
        public string $codigo,
        public string $nombre,
        public string $medioPago,
        public bool $repartido,
        public array $valores,
    ) {
    }
}
