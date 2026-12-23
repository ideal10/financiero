<?php

declare(strict_types=1);

namespace Modules\Tesoreria\VentaBienesServicios;

use DomainException;

/**
 * Un ingreso de venta de bienes y servicios que no se puede guardar como
 * llegó; el mensaje se le muestra al usuario tal cual.
 */
final class InvalidIngresoVenta extends DomainException
{
}
