<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use Modules\Tesoreria\ReversionLiquidacion\TipoLiquidacion;

/**
 * Tesorería > Reversión liquidación ingresos internos (see ReversionLiquidacionController).
 */
class ReversionLiquidacionIngresosInternosController extends ReversionLiquidacionController
{
    protected function type(): TipoLiquidacion
    {
        return TipoLiquidacion::IngresosInternos;
    }
}
