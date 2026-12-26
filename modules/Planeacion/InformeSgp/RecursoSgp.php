<?php

declare(strict_types=1);

namespace Modules\Planeacion\InformeSgp;

/** De dónde viene la plata de una fuente del SGP. */
enum RecursoSgp: string
{
    case Vigencia = 'V';
    case Balance = 'B';
    case Rendimientos = 'R';

    /** De una fuente que ya se sabe del SGP (ParticipacionSgp::deFuente()). */
    public static function deFuente(string $fuente): self
    {
        return match (true) {
            str_starts_with($fuente, '1.3.3.') => self::Balance,
            str_starts_with($fuente, '1.3.2.') => self::Rendimientos,
            default => self::Vigencia,
        };
    }

    public function nombre(): string
    {
        return match ($this) {
            self::Vigencia => 'De la vigencia',
            self::Balance => 'Del balance',
            self::Rendimientos => 'Rendimientos',
        };
    }

    /**
     * @return array<string, string>  valor => nombre
     */
    public static function nombres(): array
    {
        return array_column(array_map(static fn (self $recurso): array => [$recurso->value, $recurso->nombre()], self::cases()), 1, 0);
    }
}
