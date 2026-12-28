<?php

declare(strict_types=1);

namespace Modules\Tesoreria\MedioPago;

use DomainException;

/**
 * Un medio de pago que no se puede guardar como llegó; el mensaje se le
 * muestra al usuario tal cual.
 */
final class InvalidMedioPago extends DomainException
{
}
