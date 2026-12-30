<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

use DomainException;

/** Lo que se envió no se puede guardar; el mensaje es para el usuario. */
final class InvalidRetencion extends DomainException
{
}
