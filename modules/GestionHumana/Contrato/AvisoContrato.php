<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

/** Lo que le falta a un contrato, para encontrarlo en Buscar. */
enum AvisoContrato: string
{
    case PorClasificar = 'por_clasificar';
    case SinRetiro = 'sin_retiro';
    case PorVencer = 'por_vencer';

    public function nombre(): string
    {
        return match ($this) {
            self::PorClasificar => 'Por clasificar',
            self::SinRetiro => 'Terminados sin fecha de retiro',
            self::PorVencer => 'Vencidos o por vencer en '.ContratoEncontrado::DIAS_POR_VENCER.' días',
        };
    }

    /** @return array<string, string>  valor => nombre */
    public static function nombres(): array
    {
        return array_column(array_map(static fn (self $aviso): array => [$aviso->value, $aviso->nombre()], self::cases()), 1, 0);
    }
}
