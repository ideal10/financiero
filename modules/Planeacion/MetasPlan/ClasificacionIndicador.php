<?php

declare(strict_types=1);

namespace Modules\Planeacion\MetasPlan;

/** Dónde está un indicador en el catálogo de productos. */
final readonly class ClasificacionIndicador
{
    public function __construct(
        public string $sector,
        public string $nombreSector,
        public string $programa,
        public string $nombrePrograma,
        public string $producto,
        public string $nombreProducto,
        public string $nombreIndicador,
        public string $unidad,
    ) {
    }
}
