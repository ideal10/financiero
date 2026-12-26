<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoTerceros;

use DomainException;

/**
 * Un pago de recaudo a terceros que no se puede guardar, cambiar, anular ni
 * reflejar. El mensaje se muestra al usuario como está.
 */
final class InvalidPagoTerceros extends DomainException
{
}
