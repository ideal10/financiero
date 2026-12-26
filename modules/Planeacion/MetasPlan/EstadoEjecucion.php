<?php

declare(strict_types=1);

namespace Modules\Planeacion\MetasPlan;

/** Hasta dónde va la ejecución de un recurso. */
enum EstadoEjecucion: string
{
    case SinComprometer = 'N';
    case EnEjecucion = 'E';
    case Pagado = 'P';

    public static function de(float $definitivo, float $comprometido, float $pagado): self
    {
        return match (true) {
            $comprometido <= 0.0 => self::SinComprometer,
            $definitivo > 0.0 && $pagado >= $definitivo => self::Pagado,
            default => self::EnEjecucion,
        };
    }

    public function nombre(): string
    {
        return match ($this) {
            self::SinComprometer => 'Sin comprometer',
            self::EnEjecucion => 'En ejecución',
            self::Pagado => 'Pagado',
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
