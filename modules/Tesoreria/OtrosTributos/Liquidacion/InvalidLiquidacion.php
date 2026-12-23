<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos\Liquidacion;

use DomainException;

/**
 * Una liquidación de otros tributos que no se puede guardar, cambiar ni
 * anular. El mensaje se le muestra al usuario tal cual.
 */
final class InvalidLiquidacion extends DomainException
{
}
