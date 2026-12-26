<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

use RuntimeException;

/**
 * Una reserva que no se puede guardar ni anular; el mensaje se le muestra al
 * usuario como está.
 */
final class InvalidReserva extends RuntimeException
{
}
