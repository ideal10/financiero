<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

/** Cómo va una meta: lo certificado frente a lo programado. */
enum EstadoMeta: string
{
    case SinAvance = 'N';
    case EnAvance = 'A';
    case Cumplida = 'C';
    case Superada = 'S';
    case SinProgramar = 'X';

    /** @param  float|null  $avance  como fracción; null si no hay nada programado */
    public static function de(?float $avance): self
    {
        return match (true) {
            $avance === null => self::SinProgramar,
            $avance <= 0.0 => self::SinAvance,
            $avance < 1.0 => self::EnAvance,
            $avance === 1.0 => self::Cumplida,
            default => self::Superada,
        };
    }

    public function nombre(): string
    {
        return match ($this) {
            self::SinAvance => 'Sin avance',
            self::EnAvance => 'En avance',
            self::Cumplida => 'Cumplida',
            self::Superada => 'Superada',
            self::SinProgramar => 'Sin programar',
        };
    }

    /**
     * @return array<string, string>  valor => nombre
     */
    public static function nombres(): array
    {
        return array_column(array_map(static fn (self $estado): array => [$estado->value, $estado->nombre()], self::cases()), 1, 0);
    }
}
