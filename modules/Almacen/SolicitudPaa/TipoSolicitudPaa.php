<?php

declare(strict_types=1);

namespace Modules\Almacen\SolicitudPaa;

/**
 * What a request asks for (`inve_solicitud_paa.tipo`).
 */
enum TipoSolicitudPaa: string
{
    case Certificate = 'C';
    case Modification = 'M';

    public function label(): string
    {
        return match ($this) {
            self::Certificate => 'Certificado',
            self::Modification => 'Modificación',
        };
    }
}
