<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Aprobacion;

/** En qué va una aprobación: lo que sigue es que Tesorería haga el egreso. */
enum EstadoAprobacion: string
{
    case Pendiente = 'pendiente';

    case Pagada = 'pagada';

    case Anulada = 'anulada';

    /** @param  string  $estado  el de humnomina_aprobado */
    public static function de(string $estado, bool $tieneEgreso): self
    {
        return match (true) {
            $estado !== 'S' => self::Anulada,
            $tieneEgreso => self::Pagada,
            default => self::Pendiente,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente de egreso',
            self::Pagada => 'Pagada',
            self::Anulada => 'Anulada',
        };
    }

    /** @return array<string, string>  nombre por valor */
    public static function labels(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(static fn (self $estado): string => $estado->label(), self::cases()));
    }
}
