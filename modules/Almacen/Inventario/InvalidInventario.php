<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

use DomainException;

/**
 * Algo del inventario que no se puede guardar como llegó; el mensaje se le
 * muestra al usuario tal cual.
 */
final class InvalidInventario extends DomainException
{
}
