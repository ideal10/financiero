<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

/** Por qué se agrupan las metas en el resumen. */
enum GrupoSeguimiento: string
{
    case Linea = 'linea';
    case Sector = 'sector';
    case Programa = 'programa';
    case Responsable = 'responsable';

    public function nombre(): string
    {
        return match ($this) {
            self::Linea => 'Línea estratégica',
            self::Sector => 'Sector',
            self::Programa => 'Programa',
            self::Responsable => 'Dependencia responsable',
        };
    }

    /** El grupo de la meta: uno solo, para que ninguna se cuente dos veces. */
    public function de(MetaSeguida $meta): string
    {
        return match ($this) {
            self::Linea => $meta->linea() ?: 'Sin línea estratégica',
            self::Sector => $meta->sector(),
            self::Programa => $meta->programa(),
            self::Responsable => $meta->responsable() ?: 'Sin dependencia',
        };
    }

    /**
     * @return array<string, string>  valor => nombre
     */
    public static function nombres(): array
    {
        return array_column(array_map(static fn (self $grupo): array => [$grupo->value, $grupo->nombre()], self::cases()), 1, 0);
    }
}
