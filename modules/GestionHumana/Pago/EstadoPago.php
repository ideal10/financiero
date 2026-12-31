<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Pago;

/** En qué va un pago: lo que sigue es pedir el CDP y después aprobarlo. */
enum EstadoPago: string
{
    case PorSolicitar = 'solicitar';

    case PorAprobar = 'aprobar';

    case Aprobado = 'aprobado';

    case Anulado = 'anulado';

    /** @param  string  $estado  el de humnomina */
    public static function de(string $estado, bool $tieneSolicitud): self
    {
        return match (true) {
            $estado === 'N' => self::Anulado,
            $estado === 'P' => self::Aprobado,
            $tieneSolicitud => self::PorAprobar,
            default => self::PorSolicitar,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::PorSolicitar => 'Pendiente de solicitud de CDP',
            self::PorAprobar => 'Pendiente de aprobar',
            self::Aprobado => 'Aprobado',
            self::Anulado => 'Anulado',
        };
    }

    /** @return array<string, string>  nombre por valor */
    public static function labels(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(static fn (self $estado): string => $estado->label(), self::cases()));
    }
}
