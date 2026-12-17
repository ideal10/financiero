<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use InvalidArgumentException;

/**
 * An agenda form failed validation; the message is shown to staff as is.
 */
final class InvalidAgendaInput extends InvalidArgumentException
{
}
