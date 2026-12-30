<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Certificado;

use InvalidArgumentException;

/** Un certificado que no se puede expedir; el mensaje es para el usuario. */
final class InvalidCertificado extends InvalidArgumentException
{
}
