<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Contabilizacion;

/**
 * A request that needs the AMS user behind it names nobody (UsuarioAms).
 */
final class MissingUser extends InvalidPayloadException
{
}
