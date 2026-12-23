<?php

declare(strict_types=1);

namespace Modules\Planeacion\PlanIndicativo;

use RuntimeException;

/**
 * Un plan indicativo que no se puede inactivar; el mensaje dice por qué.
 */
final class InvalidPlanIndicativo extends RuntimeException
{
}
