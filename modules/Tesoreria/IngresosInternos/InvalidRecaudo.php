<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

use DomainException;

/**
 * Un recaudo de ingresos internos que no se puede guardar, cambiar, anular ni
 * reflejar. El mensaje se le muestra al usuario tal cual.
 */
final class InvalidRecaudo extends DomainException
{
}
