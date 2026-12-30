<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

/**
 * Lo que hay de un artículo en una bodega, mientras InventarioRecorder la
 * tiene bloqueada.
 */
final class Existencia
{
    public function __construct(
        public readonly int $id,
        public readonly int $articuloId,
        public readonly int $bodegaId,
        public readonly string $articulo,
        public int $cantidad,
        public int $costo,
        public ?string $ultimoMovimiento,
    ) {
    }
}
