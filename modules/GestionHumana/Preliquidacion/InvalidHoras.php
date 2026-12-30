<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

use InvalidArgumentException;

/** Unas horas extras o recargos que no se pueden pagar; el mensaje es para el usuario. */
final class InvalidHoras extends InvalidArgumentException
{
}
