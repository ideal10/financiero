<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe;

use InvalidArgumentException;

/**
 * Un informe que no se puede sacar con lo que envió la pantalla. El mensaje se
 * muestra al usuario como está.
 */
final class InvalidInforme extends InvalidArgumentException
{
}
