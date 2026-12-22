<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

/**
 * What a guest answered (`agenda_invitados.respuesta`). A declined event
 * leaves their agenda.
 */
enum RespuestaInvitacion: string
{
    case Pending = 'pendiente';
    case Accepted = 'aceptada';
    case Declined = 'rechazada';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Sin responder',
            self::Accepted => 'Aceptó',
            self::Declined => 'Rechazó',
        };
    }
}
