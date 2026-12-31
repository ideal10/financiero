<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

/** Lo que hay que revisar de un descuento activo, porque la nómina ya no lo va a descontar. */
enum AvisoDescuento: string
{
    case Retirado = 'retirado';
    case Atrasado = 'atrasado';

    public function nombre(): string
    {
        return match ($this) {
            self::Retirado => 'De personas retiradas',
            self::Atrasado => 'De meses que ya pasaron',
        };
    }

    /** @return array<string, string>  valor => nombre */
    public static function nombres(): array
    {
        return array_column(array_map(static fn (self $aviso): array => [$aviso->value, $aviso->nombre()], self::cases()), 1, 0);
    }
}
