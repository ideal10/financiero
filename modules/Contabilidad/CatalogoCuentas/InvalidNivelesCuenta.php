<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CatalogoCuentas;

use DomainException;

/**
 * Levels of the chart that cannot be saved. The message is shown to the user
 * as it is, so it is in Spanish.
 */
final class InvalidNivelesCuenta extends DomainException
{
}
