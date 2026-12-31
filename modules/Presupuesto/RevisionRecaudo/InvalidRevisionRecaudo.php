<?php

declare(strict_types=1);

namespace Modules\Presupuesto\RevisionRecaudo;

use InvalidArgumentException;

/** Los filtros de la revisión no sirven; el mensaje se muestra al usuario. */
final class InvalidRevisionRecaudo extends InvalidArgumentException
{
}
