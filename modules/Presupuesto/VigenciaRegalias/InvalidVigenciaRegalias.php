<?php

declare(strict_types=1);

namespace Modules\Presupuesto\VigenciaRegalias;

use RuntimeException;

/**
 * Una vigencia de regalías que no se puede crear o activar.
 */
final class InvalidVigenciaRegalias extends RuntimeException
{
}
