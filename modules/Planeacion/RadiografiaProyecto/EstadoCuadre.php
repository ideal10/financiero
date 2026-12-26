<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

/** Cómo está un proyecto, por el hallazgo más grave que tiene. */
enum EstadoCuadre: string
{
    case Problemas = 'E';
    case Diferencias = 'D';
    case Cuadrado = 'C';

    /** @param  list<Hallazgo>  $hallazgos */
    public static function de(array $hallazgos): self
    {
        $niveles = array_map(static fn (Hallazgo $hallazgo): string => $hallazgo->nivel, $hallazgos);

        return match (true) {
            in_array(Hallazgo::ERROR, $niveles, true) => self::Problemas,
            in_array(Hallazgo::AVISO, $niveles, true) => self::Diferencias,
            default => self::Cuadrado,
        };
    }

    public function nombre(): string
    {
        return match ($this) {
            self::Problemas => 'Con problemas',
            self::Diferencias => 'Con diferencias',
            self::Cuadrado => 'Cuadrado',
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
