<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

use InvalidArgumentException;

/** Un descuento que no se puede guardar; el mensaje es para el usuario. */
final class InvalidDescuento extends InvalidArgumentException
{
}
