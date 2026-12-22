<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use DomainException;

/**
 * Un RP de nómina que no se puede hacer. El mensaje se muestra tal cual al
 * usuario.
 */
final class InvalidRpNomina extends DomainException
{
}
