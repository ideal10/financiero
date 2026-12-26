<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CierreCaja;

use DomainException;

/**
 * Un cierre de caja que no se puede guardar ni anular. El mensaje se muestra al
 * usuario como está.
 */
final class InvalidCierreCaja extends DomainException
{
}
