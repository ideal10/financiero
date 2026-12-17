<?php
namespace App\Http\Controllers\Presupuesto\Reportes\Ejecuciones;

use EjecucionGastosPttoModel;
use EjecucionIngresosPttoModel;
use HelperVarios;
 
    HelperVarios::getFile("/Modelos/Presupuesto/Reportes/Ejecuciones/EjecucionGastosPttoModel");
    HelperVarios::getFile("/Modelos/Presupuesto/Reportes/Ejecuciones/EjecucionIngresosPttoModel");
    class EjecucionCuentasFiltro extends EjecucionCuentasOrdenar{
        private $model;
        private $tipo;

        public function __construct($tipo){
            $this->tipo = $tipo;
            parent::__construct($tipo);
            
            $this->model = $this->tipo == "gastos" ? 
            new EjecucionGastosPttoModel() : 
            new EjecucionIngresosPttoModel();
        }

        public function filtrarCuentas($con,$arrFiltros){
            $arrTipos = $arrFiltros['tipos'];
            $arrCuentas = [];
            $arrCuentasInversion = [];
            $arrCuentasFuncionamiento = [];
            if($this->tipo != "gastos"){
                $arrCuentasFuncionamiento = $this->filtrarFuncionamiento($con,$arrFiltros);
            }else if(!empty($arrTipos)){
                if(count(is_countable($arrTipos) ? $arrTipos : (array) $arrTipos) == 1 && in_array("'2.3'",$arrTipos)){ 
                    $arrCuentasInversion = $this->filtrarInversion($con,$arrFiltros);
                }
                if(!in_array("'2.3'",$arrTipos)){
                    $arrCuentasFuncionamiento = $this->filtrarFuncionamiento($con,$arrFiltros);
                }
                if((count(is_countable($arrTipos) ? $arrTipos : (array) $arrTipos) > 1 || empty($arrTipos)) && in_array("'2.3'",$arrTipos)){
                    $arrCuentasInversion = $this->filtrarInversion($con,$arrFiltros);
                    $arrCuentasFuncionamiento = $this->filtrarFuncionamiento($con,$arrFiltros);
                }
            }else{
                $arrCuentasInversion = $this->filtrarInversion($con,$arrFiltros);
                $arrCuentasFuncionamiento = $this->filtrarFuncionamiento($con,$arrFiltros);
            }
            foreach ($arrCuentasFuncionamiento as $data) { $arrCuentas[]=$data; }
            foreach ($arrCuentasInversion as $data) { $arrCuentas[] = $data; }
            return $arrCuentas;
        }

        public function filtrarFuncionamiento($con,$arrFiltros){
            //Se agrupan todas las cuentas usadas para luego agregarlas en un solo arreglo
            $arrBloqueCuentas = $this->model->selectCuentas($con,$arrFiltros,"funcionamiento");
            $arrCuentasUsadas = $this->setCuentaDatos($arrFiltros['cuenta_inicial'],$arrFiltros['cuenta_final'],$arrBloqueCuentas,$arrFiltros['clasificadores'],"funcionamiento");
            $arrTempCuentasUsadas = array_column($arrCuentasUsadas,"cuenta");
            $arrCuentasFinal = [];
            $arrCuentas = ($this->tipo == "gastos" ? $this->arbolGastos : $this->arbolIngresos) ?? [];

            $total = count(is_countable($arrCuentas) ? $arrCuentas : (array) $arrCuentas);
            //Se crea el arbol con las cuentas usadas
            for ($i=0; $i < $total; $i++) { 
                $cuenta = $arrCuentas[$i];
                if($cuenta['tipo'] == "A"){
                    $totalCodigo = count(str_split($cuenta['codigo']));
                    $cuenta['longitud'] = $totalCodigo;
                    $capturas = is_array($arrCuentasUsadas) ? array_filter($arrCuentasUsadas,fn($e) => $cuenta['codigo'] == substr($e['cuenta'],0,$totalCodigo)) : [];
                    if(!empty($capturas)){
                        $cuenta['rubro'] = $cuenta['codigo'];
                        $cuenta = $this->setCuentaMayorDatos($cuenta,$capturas);
                        array_push($arrCuentasFinal,$cuenta);
                    }
                }
                if($cuenta['tipo'] == "C" && in_array($cuenta['codigo'],$arrTempCuentasUsadas)){
                    $cuentas = is_array($arrCuentasUsadas) ? array_filter($arrCuentasUsadas,fn($e) => $e['cuenta'] == $cuenta['codigo']) : [];
                    foreach ($cuentas as $usada) {
                        $flag = empty(array_filter($arrCuentasFinal,fn($e) => $e['cuenta']== $usada['cuenta'] 
                        && $e['fuente']== $usada['fuente'] 
                        && $e['seccion_presupuestal']== $usada['seccion_presupuestal']
                        && $e['vigencia_gasto']== $usada['vigencia_gasto']
                        && $e['seccion_presupuestal']== $usada['seccion_presupuestal']
                        && $e['medio_pago']== $usada['medio_pago']
                        && $e['area']== $usada['area']));

                        if($flag){
                            $arrRubro = $usada;
                            $arrRubro['dependencia'] = $usada['seccion_presupuestal'];
                            $arrRubro['codigo_vigencia'] = $usada['vigencia_gasto'];
                            $rubro = $this->rubro->getRubro($arrRubro);

                            $cpc = isset($usada['cpc']) && $usada['cpc'] != "" ? "-".$usada['cpc'] : "";
                            $cta = str_replace("-","_",$usada['cuenta']); 
                            
                            $rubroOriginal = "$usada[cuenta]-$usada[fuente]-$usada[seccion_presupuestal]-$usada[vigencia_gasto]-$usada[medio_pago]$cpc";
                            $rubroAuxiliar = "$cta-$usada[fuente]-$usada[seccion_presupuestal]-$usada[vigencia_gasto]-$usada[medio_pago]$cpc";

                            $auxiliar =$this->getAuxiliar($rubroAuxiliar,$arrFiltros);
                            $rubro["codigo"].= $cpc != "" ? "-".$cpc : "";

                            $usada['rubro'] = $rubro["codigo"];
                            $usada['rubro_original'] = $rubroOriginal;
                            $usada['auxiliar'] = $auxiliar;
                            $usada['codigo'] = $cuenta['codigo'];
                            $usada['tipo'] = $cuenta['tipo'];
                            $usada['nombre'] = $rubro["nombre"];
                            $usada['nivel'] = $cuenta['nivel'];
                            array_push($arrCuentasFinal,$usada);
                        }
                    }
                }
            }
            return $arrCuentasFinal;
        }
        
        public function getDatosVistaIngresos($con, $arrFiltros){
            return $this->model->selectVistasEjecucionIngresos($con, $arrFiltros);
        }
        public function getDatosVistaGastos($con, $arrFiltros){
            return $this->model->selectVistasEjecucionGastos($con, $arrFiltros);
        }
        public function getRecaudosPorFuente($con, $arrFiltros){
            return $this->model->selectRecaudosPorFuente($con, $arrFiltros);
        }
        
        
        private function getAuxiliar($rubroAuxiliar,$arrFiltros){
            if($this->tipo=="gastos"){
                $auxiliar =URL."/presupuesto/reportes/auxiliar/gastos";
                $auxiliar.="?fecha_inicial=$arrFiltros[fecha_inicial]&fecha_final=$arrFiltros[fecha_final]&rubro=$rubroAuxiliar&tipo=rubro_gasto";
            }else{
                $auxiliar = URL."/presupuesto/reportes/auxiliar/ingresos";
                $auxiliar.="?fecha_inicial=$arrFiltros[fecha_inicial]&fecha_final=$arrFiltros[fecha_final]&rubro=$rubroAuxiliar&tipo=rubro_ingreso";
            }
            return $auxiliar;
        }

        public function filtrarInversion($con,$arrFiltros){
            //Se agrupan todas las cuentas usadas para luego agregarlas en un solo arreglo
            $arrBloqueCuentas = $this->model->selectCuentas($con,$arrFiltros,"inversion");
            $arrCuentasUsadas = $this->setCuentaDatos($arrFiltros['cuenta_inicial'],$arrFiltros['cuenta_final'],$arrBloqueCuentas,$arrFiltros['clasificadores'],"inversion");
            $arrCuentas = is_array($this->arbolInversion) ? $this->arbolInversion : [];
            $arrTempCuentasUsadas = array_column($arrCuentasUsadas,"indicador");
            $arrCuentasFinal = [];
            $total = count($arrCuentas);
            
            //Se crea el arbol con las cuentas usadas
            for ($i=0; $i < $total; $i++) { 
                $cuenta = $arrCuentas[$i];
                if(isset($cuenta['tipo_inversion'])){
                    
                    $totalCodigo = count(str_split($cuenta['codigo']));
                    $cuenta['longitud'] = $totalCodigo;
                    $capturas = is_array($arrCuentasUsadas) ? array_filter($arrCuentasUsadas,function($e)use($cuenta,$totalCodigo){
                        if($cuenta['tipo_inversion']=="subprograma"){
                            return substr($cuenta['codigo'],0,$totalCodigo-4) == substr($e['indicador'],0,$totalCodigo-4);
                        }else{
                            return $cuenta['codigo'] == substr($e['indicador'],0,$totalCodigo);
                        }
                    }) : [];
                    if(!empty($capturas)){
                        $cuenta = $this->setCuentaMayorDatos($cuenta,$capturas);
                        $cuenta['rubro'] = $cuenta['cuenta'];
                        array_push($arrCuentasFinal,$cuenta);
                    }
                }
                if($cuenta['tipo_inversion'] == "programatico" && in_array($cuenta['codigo'],$arrTempCuentasUsadas)){
                    $cuentas = is_array($arrCuentasUsadas) ? array_filter($arrCuentasUsadas,fn($e) => $e['indicador'] == $cuenta['codigo']) : [];
                    foreach ($cuentas as $usada) {
                        $flag = empty(array_filter($arrCuentasFinal,fn($e) => $e['bpim']== $usada['bpim']
                        && $e['indicador']== $usada['indicador']
                        && $e['meta']== $usada['meta'] 
                        && $e['fuente']== $usada['fuente'] 
                        && $e['seccion_presupuestal']== $usada['seccion_presupuestal']
                        && $e['vigencia_gasto']== $usada['vigencia_gasto']
                        && $e['seccion_presupuestal']== $usada['seccion_presupuestal']
                        && $e['medio_pago']== $usada['medio_pago']
                        && $e['area']== $usada['area']));
                        if($flag){
                        
                            $arrRubro = $usada;
                            $arrRubro['dependencia'] = $usada['seccion_presupuestal'];
                            $arrRubro['codigo_vigencia'] = $usada['vigencia_gasto'];
                            $rubro = $this->rubro->getRubro($arrRubro);

                            $rubroOriginal = "$usada[indicador]-$usada[bpim]";
                            $rubroOriginal.= $usada['meta'] != "" && $usada['meta'] != 0 ? "-$usada[meta]" : "";
                            $rubroOriginal.="-$usada[fuente]-$usada[seccion_presupuestal]-$usada[vigencia_gasto]-$usada[medio_pago]";
                            $auxiliar =URL."/presupuesto/reportes/auxiliar/gastos";
                            $auxiliar.="?fecha_inicial=$arrFiltros[fecha_inicial]&fecha_final=$arrFiltros[fecha_final]&rubro=$rubroOriginal&tipo=proyecto_bpin";
                            
                            $usada['rubro'] = $rubro["codigo"];
                            $usada["nombre"] = $rubro["nombre"];
                            $usada['rubro_original'] = $rubroOriginal;
                            $usada['auxiliar'] = $auxiliar;
                            $usada['tipo'] ="C";
                            $usada['sector'] = $cuenta['sector'];
                            $usada['programa'] = $cuenta['programa'];
                            $usada['subprograma'] = $cuenta['subprograma'];
                            $usada['producto'] = $cuenta['producto'];
                            $usada['tipo_inversion'] = "proyecto";
                            array_push($arrCuentasFinal,$usada);
                        }
                    }
                }
            }
            return $arrCuentasFinal;
        }
    }
?>