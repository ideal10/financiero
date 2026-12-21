<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use Modules\Tesoreria\ReversionLiquidacion\TipoLiquidacion;

/**
 * Tesorería > Reversión liquidación otros tributos (see ReversionLiquidacionController).
 */
class ReversionOtrosTributosController extends ReversionLiquidacionController
{
    protected function type(): TipoLiquidacion
    {
        return TipoLiquidacion::OtrosTributos;
    }
}
