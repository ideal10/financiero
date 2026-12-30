<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use InvalidArgumentException;

/** Un contrato que no se puede guardar; el mensaje es para el usuario. */
final class InvalidContrato extends InvalidArgumentException
{
}
