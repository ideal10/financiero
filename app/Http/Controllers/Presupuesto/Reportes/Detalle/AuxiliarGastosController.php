<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Reportes\Detalle;

use Illuminate\Http\RedirectResponse;
use Modules\Presupuesto\AuxiliarPresupuestal\FiltrosAuxiliar;
use Modules\Presupuesto\AuxiliarPresupuestal\RubroAuxiliar;

/**
 * Auxiliar por cuenta de gastos: rubros de funcionamiento, servicio de la
 * deuda e inversión.
 */
final class AuxiliarGastosController extends AuxiliarPresupuestalController
{
    public function __construct()
    {
        parent::__construct();
        $this->middleware('menu:presupuesto/reportes/auxiliar/gastos');
    }

    /**
     * GET ccp-auxiliarGastosCuenta: la URL vieja del auxiliar por cuenta de
     * gastos, que abren las ejecuciones legacy (`vig`, `sec`, `cuenta`,
     * `fuente`, `medio`, `fechaIni`, `fechaFin`). Lleva a este auxiliar con
     * el rubro y las fechas; sin rubro completo, solo con las fechas.
     */
    public function legado(): RedirectResponse
    {
        $consulta = [];
        foreach (['fecha_inicial' => 'fechaIni', 'fecha_final' => 'fechaFin'] as $campo => $parametro) {
            $fecha = FiltrosAuxiliar::fecha(is_scalar($_GET[$parametro] ?? null) ? trim((string) $_GET[$parametro]) : '');
            if ($fecha !== null) {
                $consulta[$campo] = $fecha;
            }
        }
        $rubro = RubroAuxiliar::desdeAuxiliarCuenta($_GET);
        if ($rubro !== null) {
            $consulta += $rubro->enlace();
        }

        return new RedirectResponse(URL.'/'.$this->opcion().($consulta !== [] ? '?'.http_build_query($consulta) : ''));
    }

    protected function opcion(): string
    {
        return 'presupuesto/reportes/auxiliar/gastos';
    }

    protected function clases(): array
    {
        return [RubroAuxiliar::GASTO, RubroAuxiliar::INVERSION];
    }
}
