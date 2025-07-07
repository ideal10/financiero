<?php
    class EjecucionGastosPtto extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function reporte(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/ccp-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/reportes/ejecuciones/gastos"],
                ];
                $data['titulo_pagina'] = "Ejecución presupuestal de gastos";
                $data['modulo'] = "ccpet";
                $data['js'] = "Presupuesto/Reportes/Ejecuciones/ejecucion_gastos_ptto.js";
                $this->view->getView($this,"ejecucion-gastos-ptto",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function getDatos(){
            if(!empty($_SESSION)){
                $arrData = [
                    "dependencias"=>getSeccionesPresupuestales(),
                    "tipos"=>getTiposGastosCcpet(),
                    "fuentes"=>getFuentesCcpet(),
                    "areas"=>getAreasPlaneacion(),
                    "secciones"=>getBases()
                ];
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function generar(){
            if(!empty($_SESSION)){
                if($_POST){
                    $arrSecciones = json_decode($_POST['secciones'],true);
                    $arrFuentes = json_decode($_POST['fuentes'],true);
                    $arrDependencias = json_decode($_POST['dependencias'],true);
                    $arrTipos = json_decode($_POST['tipos'],true);
                    $arrVigencias = json_decode($_POST['vigencias'],true);
                    $arrAreas = json_decode($_POST['areas'],true);   
                    $strSituacion = strClean($_POST['situacion']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $request = $this->model->selectDatos($strFechaInicial,$strFechaFinal,$strSituacion,$arrSecciones,$arrDependencias,$arrFuentes,$arrVigencias,$arrTipos,$arrAreas);
                }
            }
            die();
        }
    }
?>
