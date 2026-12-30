<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Vacacion;

/** Cómo se dan unas vacaciones, por su valor en `hum_vacaciones.modalidad`. */
enum Modalidad: string
{
    case Disfrutadas = 'disfrutadas';
    /** Se pagan y la persona sigue trabajando: no quitan días de sueldo. */
    case Compensadas = 'compensadas';

    public function nombre(): string
    {
        return match ($this) {
            self::Disfrutadas => 'Disfrutadas',
            self::Compensadas => 'Compensadas en dinero',
        };
    }

    /** @return array<string, string>  nombre por valor */
    public static function opciones(): array
    {
        return array_column(array_map(static fn (self $modalidad): array => [$modalidad->value, $modalidad->nombre()], self::cases()), 1, 0);
    }
}
