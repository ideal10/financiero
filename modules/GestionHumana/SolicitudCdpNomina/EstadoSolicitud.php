<?php

declare(strict_types=1);

namespace Modules\GestionHumana\SolicitudCdpNomina;

/** En qué va una solicitud: lo que sigue es que Presupuesto haga el CDP. */
enum EstadoSolicitud: string
{
    case Pendiente = 'pendiente';

    case ConCdp = 'cdp';

    case Anulada = 'anulada';

    /** @param  string  $estado  el de ccpet_solicitudnomina_cdp_cab */
    public static function de(string $estado, bool $tieneCdp): self
    {
        return match (true) {
            $estado === 'N' => self::Anulada,
            $tieneCdp => self::ConCdp,
            default => self::Pendiente,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente de CDP',
            self::ConCdp => 'Con CDP',
            self::Anulada => 'Anulada',
        };
    }

    /** @return array<string, string>  nombre por valor */
    public static function labels(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(static fn (self $estado): string => $estado->label(), self::cases()));
    }
}
