<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip;

use Illuminate\Database\Connection;

/**
 * The opening voucher type: 102 (NICSP) when the entity has it, else 7.
 */
final class TipoApertura
{
    public static function of(Connection $db): string
    {
        return $db->table('tipo_comprobante')->whereRaw('codigo = 102')->exists() ? '102' : '7';
    }
}
