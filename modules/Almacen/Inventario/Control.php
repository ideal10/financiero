<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

/**
 * Si lo que hay está en la contabilidad, o ya se llevó al gasto y solo se
 * vigila. Las dos existencias de un artículo nunca se mezclan.
 */
enum Control: string
{
    case Contable = 'contable';
    case Administrativo = 'administrativo';

    public function label(): string
    {
        return match ($this) {
            self::Contable => 'Contable',
            self::Administrativo => 'Control administrativo',
        };
    }
}
