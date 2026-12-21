<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Reportes\Detalle;

use Modules\Presupuesto\AuxiliarPresupuestal\RubroAuxiliar;

/**
 * Auxiliar por cuenta de ingresos.
 */
final class AuxiliarIngresosController extends AuxiliarPresupuestalController
{
    public function __construct()
    {
        parent::__construct();
        $this->middleware('menu:presupuesto/reportes/auxiliar/ingresos');
    }

    protected function opcion(): string
    {
        return 'presupuesto/reportes/auxiliar/ingresos';
    }

    protected function clases(): array
    {
        return [RubroAuxiliar::INGRESO];
    }
}
