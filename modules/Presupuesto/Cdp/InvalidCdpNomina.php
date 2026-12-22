<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use DomainException;

/**
 * Un CDP de nómina que no se puede guardar; el mensaje se le muestra al usuario.
 */
final class InvalidCdpNomina extends DomainException
{
}
