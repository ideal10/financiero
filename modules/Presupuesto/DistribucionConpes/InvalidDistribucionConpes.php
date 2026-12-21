<?php

declare(strict_types=1);

namespace Modules\Presupuesto\DistribucionConpes;

use RuntimeException;

/**
 * Una distribución CONPES que no se puede guardar, editar ni anular; el
 * mensaje se muestra al usuario tal cual.
 */
final class InvalidDistribucionConpes extends RuntimeException
{
}
