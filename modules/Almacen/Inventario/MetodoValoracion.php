<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

/**
 * Cómo se calcula el costo de lo que sale. Son los tres que admite la CGN
 * (Resolución 533 de 2015, Normas, 9.2.4). UEPS no está porque la norma lo
 * prohíbe por su nombre.
 */
enum MetodoValoracion: string
{
    case Promedio = 'promedio';
    case Peps = 'peps';
    case Especifica = 'especifica';

    public function label(): string
    {
        return match ($this) {
            self::Promedio => 'Promedio ponderado',
            self::Peps => 'PEPS (primeras en entrar, primeras en salir)',
            self::Especifica => 'Identificación específica',
        };
    }
}
