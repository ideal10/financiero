<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Certificado;

use DomainException;

/** Why the certificate cannot be made; the message is shown to the user. */
final class InvalidCertificado extends DomainException
{
}
