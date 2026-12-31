<?php

declare(strict_types=1);

namespace Modules\Contratacion\CertificadoContratos;

use InvalidArgumentException;

/** Lo que impide consultar o expedir el certificado, dicho para quien lo pide. */
final class InvalidCertificadoContratos extends InvalidArgumentException
{
}
