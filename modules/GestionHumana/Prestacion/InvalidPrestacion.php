<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

use DomainException;

/** Una prestación que no se puede guardar; el mensaje es para el usuario. */
final class InvalidPrestacion extends DomainException
{
}
