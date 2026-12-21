<?php

namespace App\Http\Controllers\Presupuesto\Reportes\Ejecuciones;

use EjecucionIngresosPttoModel;
use HelperVarios;

HelperVarios::getFile("/Modelos/Presupuesto/Reportes/Ejecuciones/EjecucionIngresosPttoModel");
class EjecucionCuentasFiltro extends EjecucionCuentasOrdenar
{
    private $model;
    private $tipo;

    public function __construct($tipo)
    {
        $this->tipo = $tipo;
        parent::__construct($tipo);

        $this->model = new EjecucionIngresosPttoModel();
    }

    public function filtrarCuentas($con, $arrFiltros)
    {
        return $this->filtrarFuncionamiento($con, $arrFiltros);
    }

    public function filtrarFuncionamiento($con, $arrFiltros)
    {
        //Se agrupan todas las cuentas usadas para luego agregarlas en un solo arreglo
        $arrBloqueCuentas = $this->model->selectCuentas($con, $arrFiltros, "funcionamiento");
        $arrCuentasUsadas = $this->setCuentaDatos($arrFiltros['cuenta_inicial'], $arrFiltros['cuenta_final'], $arrBloqueCuentas, $arrFiltros['clasificadores'], "funcionamiento");
        $arrTempCuentasUsadas = array_column($arrCuentasUsadas, "cuenta");
        $arrCuentasFinal = [];
        $arrCuentas = $this->arbolIngresos ?? [];

        $total = count(is_countable($arrCuentas) ? $arrCuentas : (array) $arrCuentas);
        //Se crea el arbol con las cuentas usadas
        for ($i = 0; $i < $total; $i++) {
            $cuenta = $arrCuentas[$i];
            if ($cuenta['tipo'] == "A") {
                $totalCodigo = count(str_split($cuenta['codigo']));
                $cuenta['longitud'] = $totalCodigo;
                $capturas = is_array($arrCuentasUsadas) ? array_filter($arrCuentasUsadas, fn ($e) => $cuenta['codigo'] == substr($e['cuenta'], 0, $totalCodigo)) : [];
                if (!empty($capturas)) {
                    $cuenta['rubro'] = $cuenta['codigo'];
                    $cuenta = $this->setCuentaMayorDatos($cuenta, $capturas);
                    array_push($arrCuentasFinal, $cuenta);
                }
            }
            if ($cuenta['tipo'] == "C" && in_array($cuenta['codigo'], $arrTempCuentasUsadas)) {
                $cuentas = is_array($arrCuentasUsadas) ? array_filter($arrCuentasUsadas, fn ($e) => $e['cuenta'] == $cuenta['codigo']) : [];
                foreach ($cuentas as $usada) {
                    $flag = empty(array_filter($arrCuentasFinal, function ($e) use ($usada) {
                        return $e['cuenta'] == $usada['cuenta']
                        && $e['fuente'] == $usada['fuente']
                        && $e['seccion_presupuestal'] == $usada['seccion_presupuestal']
                        && $e['vigencia_gasto'] == $usada['vigencia_gasto']
                        && $e['medio_pago'] == $usada['medio_pago'];
                    }));

                    if ($flag) {
                        $arrRubro = $usada;
                        $arrRubro['dependencia'] = $usada['seccion_presupuestal'];
                        $arrRubro['codigo_vigencia'] = $usada['vigencia_gasto'];
                        $rubro = $this->rubro->getRubro($arrRubro);

                        $cpc = isset($usada['cpc']) && $usada['cpc'] != "" ? "-".$usada['cpc'] : "";
                        $cta = str_replace("-", "_", $usada['cuenta']);

                        $rubroOriginal = "$usada[cuenta]-$usada[fuente]-$usada[seccion_presupuestal]-$usada[vigencia_gasto]-$usada[medio_pago]$cpc";
                        $rubroAuxiliar = "$cta-$usada[fuente]-$usada[seccion_presupuestal]-$usada[vigencia_gasto]-$usada[medio_pago]$cpc";

                        $auxiliar = $this->getAuxiliar($rubroAuxiliar, $arrFiltros);
                        $rubro["codigo"] .= $cpc != "" ? "-".$cpc : "";

                        $usada['rubro'] = $rubro["codigo"];
                        $usada['rubro_original'] = $rubroOriginal;
                        $usada['auxiliar'] = $auxiliar;
                        $usada['codigo'] = $cuenta['codigo'];
                        $usada['tipo'] = $cuenta['tipo'];
                        $usada['nombre'] = $rubro["nombre"];
                        $usada['nivel'] = $cuenta['nivel'];
                        array_push($arrCuentasFinal, $usada);
                    }
                }
            }
        }
        return $arrCuentasFinal;
    }

    public function getDatosVistaIngresos($con, $arrFiltros)
    {
        return $this->model->selectVistasEjecucionIngresos($con, $arrFiltros);
    }


    private function getAuxiliar($rubroAuxiliar, $arrFiltros)
    {
        $auxiliar = URL."/presupuesto/reportes/auxiliar/ingresos";
        $auxiliar .= "?fecha_inicial=$arrFiltros[fecha_inicial]&fecha_final=$arrFiltros[fecha_final]&rubro=$rubroAuxiliar&tipo=rubro_ingreso";
        return $auxiliar;
    }
}
