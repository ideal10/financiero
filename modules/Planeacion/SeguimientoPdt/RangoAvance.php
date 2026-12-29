<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

/** Cómo va una meta, según lo certificado de lo programado. Los límites son los del informe del plan de desarrollo. */
enum RangoAvance: string
{
    case Critico = 'critico';
    case Bajo = 'bajo';
    case Medio = 'medio';
    case Satisfactorio = 'satisfactorio';
    case Sobresaliente = 'sobresaliente';
    case SinProgramacion = 'sin_programacion';

    /** @param  float|null  $avance  como fracción; null si no hay nada programado */
    public static function de(?float $avance): self
    {
        return match (true) {
            $avance === null => self::SinProgramacion,
            $avance < 0.4 => self::Critico,
            $avance < 0.6 => self::Bajo,
            $avance < 0.7 => self::Medio,
            $avance < 0.8 => self::Satisfactorio,
            default => self::Sobresaliente,
        };
    }

    public function nombre(): string
    {
        return match ($this) {
            self::Critico => 'Crítico',
            self::Bajo => 'Bajo',
            self::Medio => 'Medio',
            self::Satisfactorio => 'Satisfactorio',
            self::Sobresaliente => 'Sobresaliente',
            self::SinProgramacion => 'Sin programación',
        };
    }

    /** Los porcentajes que abarca. */
    public function limites(): string
    {
        return match ($this) {
            self::Critico => 'Menos del 40 %',
            self::Bajo => 'Del 40 % a menos del 60 %',
            self::Medio => 'Del 60 % a menos del 70 %',
            self::Satisfactorio => 'Del 70 % a menos del 80 %',
            self::Sobresaliente => 'El 80 % o más',
            self::SinProgramacion => 'Sin cantidad programada: no tiene avance',
        };
    }

    /**
     * @return array<string, string>  valor => nombre
     */
    public static function nombres(): array
    {
        return array_column(array_map(static fn (self $rango): array => [$rango->value, $rango->nombre()], self::cases()), 1, 0);
    }
}
