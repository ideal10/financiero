<?php

declare(strict_types=1);

namespace Modules\Tesoreria\EgresoNoPresupuestal;

use DomainException;

/**
 * Un egreso no presupuestal que no se puede guardar, cambiar ni anular. El
 * mensaje se muestra al usuario como está.
 */
final class InvalidEgresoNoPresupuestal extends DomainException
{
}
