<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CodigoNotaBancaria;

use DomainException;

/**
 * Un código de nota bancaria que no se puede guardar como llegó; el mensaje
 * se le muestra al usuario tal cual.
 */
final class InvalidCodigoNota extends DomainException
{
}
