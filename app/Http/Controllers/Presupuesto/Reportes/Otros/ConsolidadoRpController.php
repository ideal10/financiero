<?php
namespace App\Http\Controllers\Presupuesto\Reportes\Otros;

use App\Http\Controllers\Controller;
 
    class ConsolidadoRpController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:presupuesto/reportes/otros/consolidado-cdp');
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }

        public function reporte(){
            if(checkPermiso("r","presupuesto/reportes/otros/consolidado-rp")){
                $data['botones'] = [
                    "excel" => ["mostrar"=>true,"evento"=>"@click","funcion"=>"exportData()"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/reportes/otros/consolidado-rp"],
                ];
                $data['titulo_pagina'] = "Reporte de compromisos";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/Presupuesto/Reportes/Otros/consolidado_rp.js";
                $this->view->getView($this,"Presupuesto/Reportes/Otros/consolidado-rp",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function excel(){
            if(checkPermiso("r","presupuesto/reportes/otros/consolidado-rp")){
                $filtros = json_decode($_POST['filtros'],JSON_UNESCAPED_UNICODE);
                $request = $this->model->selectDatos([
                    "fecha_inicial"=>$filtros["fecha_inicial"] ?? "",
                    "fecha_final"=>$filtros["fecha_final"] ?? "",
                    "area"=>$filtros["area"] ?? "",
                    "dependencia"=>$filtros["dependencia"] ?? "",
                    "tipo"=>$filtros["tipo"] ?? "",
                    "vigencia"=>$filtros["vigencia"] ?? ""
                ]);

                $strFiltroSaldo = strClean($filtros["filtro_saldo"] ?? "");
                $strFiltroPagar = strClean($filtros["filtro_pagar"] ?? "");
                $arrFiltrado = [];
                foreach ($request as $det) {
                    if ($this->filtroDatos($strFiltroSaldo, $strFiltroPagar, $det)) {
                        $arrFiltrado[] = $det;
                    }
                }
    
                $data['titulo_pagina'] = "REPORTE DE COMPROMISOS";
                $data['nombre_archivo'] ="reporte_compromisos_".random_int(0, mt_getrandmax())*1000;
    
                $data['modulo'] = "PRESUPUESTO";
                $data['filtros'] = $filtros;
                $data['data'] = $arrFiltrado;
                $this->view->getView($this,"Presupuesto/Reportes/Otros/consolidado-rp-excel",$data,true);
            }
        }

        public function getDatosIniciales(){
            if(checkPermiso("r","presupuesto/reportes/otros/consolidado-rp")){
                $arrData = [
                    "dependencias"=>getSeccionesPresupuestales(),
                    "tipos"=>getTiposGastosCcpet(),
                    "areas"=>getAreasPlaneacion()
                ];
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function generar(){
            if(checkPermiso("r","presupuesto/reportes/otros/consolidado-rp")){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strArea = strClean($_POST['area']);
                $strDependencia = strClean($_POST['dependencia']);
                $strTipo = strClean($_POST['tipo']);
                $strVigencia = strClean($_POST['vigencia']);
                $strFiltroSaldo = strClean($_POST['filtro_saldo']);
                $strFiltroPagar = strClean($_POST['filtro_pagar']);

                $request = $this->model->selectDatos([
                    "fecha_inicial"=>$strFechaInicial,
                    "fecha_final"=>$strFechaFinal,
                    "area"=>$strArea,
                    "dependencia"=>$strDependencia,
                    "tipo"=>$strTipo,
                    "vigencia"=>$strVigencia
                ]);

                $arrDatos = $request;
                $total = count(is_countable($arrDatos) ? $arrDatos : (array) $arrDatos);
                $totalSaldo = 0;
                $totalRp = 0;
                $totalObligacion = 0;
                $totalPago = 0;
                $totalPagar = 0;

                $arrReporte = [];
                for ($i=0; $i < $total ; $i++) {
                    $det = $arrDatos[$i];

                    if($this->filtroDatos($strFiltroSaldo,$strFiltroPagar,$det)){
                        array_push($arrReporte,$det);
                        $totalSaldo += $det['valor_saldo'];
                        $totalRp += $det['valor_rp'];
                        $totalObligacion += $det['valor_obligacion'];
                        $totalPago += $det['valor_egreso'];
                        $totalPagar += $det['valor_pagar'];
                    }

                }
                $arrData = [
                    "datos"=>$arrReporte,
                    "totales"=>[
                        "total_saldo"=>$totalSaldo,
                        "total_rp"=>$totalRp,
                        "total_obligacion"=>$totalObligacion,
                        "total_egreso"=>$totalPago,
                        "total_pagar"=>$totalPagar,
                        "format_saldo"=>formatNum($totalSaldo),
                        "format_rp"=>formatNum($totalRp),
                        "format_obligacion"=>formatNum($totalObligacion),
                        "format_egreso"=>formatNum($totalPago),
                        "format_pagar"=>formatNum($totalPagar)
                    ]
                ];
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        private function filtroDatos($strFiltroSaldo,$strFiltroPagar,$det){
            $flag = false;
            if($strFiltroSaldo == 1 && $strFiltroPagar == "" && $det['valor_saldo'] > 0){
                $flag = true;
            }
            if($strFiltroPagar == 1 && $strFiltroSaldo == "" && $det['valor_pagar'] > 0){
                $flag = true;
            }
            if($strFiltroSaldo == 2 && $strFiltroPagar == "" && $det['valor_saldo'] == 0){
                $flag = true;
            }
            if($strFiltroPagar == 2 && $strFiltroSaldo == "" && $det['valor_pagar'] == 0){
                $flag = true;
            }
            if($strFiltroSaldo == 1 && $strFiltroPagar == 1 && $det['valor_saldo'] > 0 && $det['valor_pagar'] > 0){
                $flag = true;
            }
            if($strFiltroSaldo == 1 && $strFiltroPagar == 2 && $det['valor_saldo'] > 0 && $det['valor_pagar'] == 0){
                $flag = true;
            }
            if($strFiltroSaldo == 2 && $strFiltroPagar == 2 && $det['valor_saldo'] == 0 && $det['valor_pagar'] == 0){
                $flag = true;
            }
            if($strFiltroSaldo == 2 && $strFiltroPagar == 1 && $det['valor_saldo'] == 0 && $det['valor_pagar'] > 0){
                $flag = true;
            }
            if($strFiltroSaldo == "" && $strFiltroPagar == ""){
                $flag = true;
            }

            return $flag;
        }
    }
?>