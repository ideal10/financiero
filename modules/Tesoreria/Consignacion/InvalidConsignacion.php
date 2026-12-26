<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Consignacion;

use DomainException;

/**
 * Una consignación que no se puede guardar, cambiar ni anular. El mensaje se
 * muestra al usuario como está.
 */
final class InvalidConsignacion extends DomainException
{
}
