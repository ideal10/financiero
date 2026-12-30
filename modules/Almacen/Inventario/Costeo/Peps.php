<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario\Costeo;

use App\Query;
use Modules\Almacen\Inventario\Existencia;

/**
 * Lo primero que entró es lo primero que sale.
 */
final class Peps extends PorCapas
{
    protected function capas(Existencia $existencia, ?int $capaId): array
    {
        return Query::select($this->connection, 'SELECT id, referencia, cantidad, costo FROM inventario_capas WHERE existencia_id = ? AND cantidad > 0 ORDER BY id', [$existencia->id]);
    }
}
