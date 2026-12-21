<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use Modules\Tesoreria\ReversionLiquidacion\TipoLiquidacion;

/**
 * Tesorería > Reversión liquidación recaudo transferencia (see ReversionLiquidacionController).
 */
class ReversionLiquidacionRecaudoTransferenciaController extends ReversionLiquidacionController
{
    protected function type(): TipoLiquidacion
    {
        return TipoLiquidacion::RecaudoTransferencia;
    }
}
