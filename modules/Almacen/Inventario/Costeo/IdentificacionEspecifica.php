<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario\Costeo;

use App\Query;
use Modules\Almacen\Inventario\Existencia;
use Modules\Almacen\Inventario\InvalidInventario;

/**
 * Cada unidad o lote se conoce por su referencia, y quien la entrega dice cuál
 * sale.
 */
final class IdentificacionEspecifica extends PorCapas
{
    public function recibir(Existencia $existencia, int $movimientoId, int $cantidad, int $costo, string $referencia): void
    {
        if ($referencia === '') {
            throw new InvalidInventario("{$existencia->articulo}: escriba la serie o el lote.");
        }
        parent::recibir($existencia, $movimientoId, $cantidad, $costo, $referencia);
    }

    protected function capas(Existencia $existencia, ?int $capaId): array
    {
        if ($capaId === null) {
            throw new InvalidInventario("{$existencia->articulo}: escoja la serie o el lote que sale.");
        }

        return Query::select($this->connection, 'SELECT id, referencia, cantidad, costo FROM inventario_capas WHERE existencia_id = ? AND id = ? AND cantidad > 0', [$existencia->id, $capaId]);
    }
}
