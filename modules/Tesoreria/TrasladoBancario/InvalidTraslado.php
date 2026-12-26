<?php

declare(strict_types=1);

namespace Modules\Tesoreria\TrasladoBancario;

use DomainException;

/**
 * Un traslado que no se puede guardar, cambiar, anular ni reversar. El mensaje
 * se muestra al usuario como está.
 */
final class InvalidTraslado extends DomainException
{
}
