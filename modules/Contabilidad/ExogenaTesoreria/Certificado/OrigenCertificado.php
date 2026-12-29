<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Certificado;

/**
 * Which saved exogenous run the certificate (DIAN form 220) reads, by the slug
 * of its screen.
 */
enum OrigenCertificado: string
{
    case Formato2276 = 'certificado-220';
    case Formato1001 = 'certificado-220-1001';

    public function headerTable(): string
    {
        return $this === self::Formato2276 ? 'exogena_cab_2276' : 'exogena_cab';
    }

    public function detailTable(): string
    {
        return $this === self::Formato2276 ? 'exogena_det_2276' : 'exogena_det';
    }

    public function formato(): string
    {
        return $this === self::Formato2276 ? '2276' : '1001';
    }
}
