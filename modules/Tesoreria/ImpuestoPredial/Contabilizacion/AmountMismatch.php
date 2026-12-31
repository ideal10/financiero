<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Contabilizacion;

/**
 * The parts of what AMS sent do not add up to its total.
 */
final class AmountMismatch extends InvalidPayloadException
{
}
