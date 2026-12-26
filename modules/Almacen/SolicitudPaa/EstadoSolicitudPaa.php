<?php

declare(strict_types=1);

namespace Modules\Almacen\SolicitudPaa;

/**
 * Where a request is (`inve_solicitud_paa.estado`). A returned one waits for
 * its requester to correct it, which makes it pending again; an approved or
 * annulled one no longer changes.
 */
enum EstadoSolicitudPaa: string
{
    case Pending = 'P';
    case Returned = 'D';
    case Approved = 'A';
    case Annulled = 'N';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Returned => 'Devuelta',
            self::Approved => 'Aprobada',
            self::Annulled => 'Anulada',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Pending || $this === self::Returned;
    }
}
