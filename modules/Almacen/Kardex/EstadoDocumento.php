<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

/**
 * Solo el confirmado mueve el kardex. Un borrador descartado queda anulado,
 * sin movimientos.
 */
enum EstadoDocumento: string
{
    case Borrador = 'borrador';
    case Confirmado = 'confirmado';
    case Anulado = 'anulado';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Confirmado => 'Confirmado',
            self::Anulado => 'Anulado',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Borrador => 'warning',
            self::Confirmado => 'success',
            self::Anulado => 'danger',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(array_map(static fn (self $estado): array => [$estado->value, $estado->label()], self::cases()), 1, 0);
    }
}
