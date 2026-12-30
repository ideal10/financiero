<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Incapacidad;

use InvalidArgumentException;

/** Unos datos con los que no se puede calcular una incapacidad; el mensaje es para el usuario. */
final class InvalidIncapacidad extends InvalidArgumentException
{
}
