<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

use RuntimeException;

/**
 * Una nota bancaria que no se puede guardar, cambiar ni anular; el mensaje se
 * muestra como está.
 */
final class InvalidNotaBancaria extends RuntimeException
{
}
