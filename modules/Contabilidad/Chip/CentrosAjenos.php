<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip;

use Illuminate\Database\Connection;

/**
 * The cost centres of other entities (`centrocosto.entidad = 'N'`), which the
 * opening and earlier balances of the CHIP reports leave out.
 */
final class CentrosAjenos
{
    /**
     * @return list<string>
     */
    public static function of(Connection $db): array
    {
        return $db->table('centrocosto')->where('entidad', 'N')->pluck('id_cc')->map(strval(...))->all();
    }
}
