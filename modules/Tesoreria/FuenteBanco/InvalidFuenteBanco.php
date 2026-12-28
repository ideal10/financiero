<?php

declare(strict_types=1);

namespace Modules\Tesoreria\FuenteBanco;

use InvalidArgumentException;

/** Por qué no se puede guardar la relación, para mostrarlo en la pantalla. */
final class InvalidFuenteBanco extends InvalidArgumentException
{
}
