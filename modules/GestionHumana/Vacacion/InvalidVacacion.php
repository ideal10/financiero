<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Vacacion;

use DomainException;

/** Unas vacaciones que no se pueden guardar; el mensaje es para el usuario. */
final class InvalidVacacion extends DomainException
{
}
