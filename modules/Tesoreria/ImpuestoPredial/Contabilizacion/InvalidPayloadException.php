<?php

namespace Modules\Tesoreria\ImpuestoPredial\Contabilizacion;

use InvalidArgumentException;

/**
 * A request AMS sent cannot be booked as it is; endpoints answer 422 with the
 * message.
 */
class InvalidPayloadException extends InvalidArgumentException
{
}
