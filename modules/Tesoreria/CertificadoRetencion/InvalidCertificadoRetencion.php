<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CertificadoRetencion;

use DomainException;

/**
 * Un certificado de retención que no se puede consultar, generar ni anular. El
 * mensaje se muestra al usuario como está.
 */
final class InvalidCertificadoRetencion extends DomainException
{
}
