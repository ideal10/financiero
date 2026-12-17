<?php
namespace App\Http\Controllers;

    class TransTarifasLegalesController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransTarifasLegales/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransTarifasLegales/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransTarifasLegales/buscar"],
                ];
                $data['titulo_pagina'] = "tarifas legales";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "trans";
                $data['js'] = "trans_tarifas_legales.js";
                $this->view->getView($this,"trans-tarifas-legales-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransTarifasLegales/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransTarifasLegales/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransTarifasLegales/ver/".$consecutivo],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransTarifasLegales/buscar"],
                ];
                $data['titulo_pagina'] = "tarifas legales";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "trans";
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "trans_tarifas_legales.js";
                $this->view->getView($this,"trans-tarifas-legales-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransTarifasLegales/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransTarifasLegales/buscar"],
                ];
                $data['titulo_pagina'] = "tarifas legales";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "trans";
                $data['js'] = "trans_tarifas_legales.js";
                $this->view->getView($this,"trans-tarifas-legales-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrResponse = [
                    "tipos"=>$this->model->selectTipos()
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function save(){
            if(!empty($_SESSION)){
                if($_POST){
                    $arrRangos = json_decode($_POST['rangos'],true);
                    $arrVehiculos = json_decode($_POST['vehiculos'],true);
                    if(empty($_POST['nombre']) || empty($arrVehiculos) || empty($_POST['vigencia'])){
                        $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                    }else{
                        $intConsecutivo = intval($_POST['consecutivo']);
                        $intTipo = intval($_POST['tipo']);
                        $intVigencia = intval($_POST['vigencia']);
                        $intPorcentaje = floatval($_POST['porcentaje']);
                        $strNombre = ucfirst(strtolower(replaceChar(strClean($_POST['nombre']))));
                        $opcion="";
                        if($intConsecutivo == 0){
                            $opcion = 1;
                            $request = $this->model->insertData($intTipo,$intPorcentaje,$strNombre,$arrVehiculos,$intVigencia);
                        }else{
                            $opcion = 2;
                            $request = $this->model->updateData($intConsecutivo,$intTipo,$intPorcentaje,$strNombre,$arrVehiculos,$intVigencia);
                        }
                        if($request !== "existe" && $request !== "existe_tipo" && $request > 0){
                            if($intTipo == 2){
                                $this->model->insertDet($request,$arrRangos);
                            }
                            if($opcion == 1){
                                insertAuditoria("trans_auditoria","trans_funciones_id",14,"Crear",$request,"Tarifas legales","trans_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request];
                            }else{
                                insertAuditoria("trans_auditoria","trans_funciones_id",14,"Editar",$intConsecutivo,"Tarifas legales","trans_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos actualizados correctamente."];
                            }
                        }else if($request == "existe"){
                            $arrResponse = ["status"=>false,"msg"=>"El nombre o la vigencia ya existe, inténte con otro."];
                        }else if($request =="existe_tipo"){
                            $arrResponse = ["status"=>false,"msg"=>"Algunos de los tipos de vehiculos seleccionados ya se encuentran asignados en otra tarifa."];
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo."];
                        }
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getEdit(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectEdit($intId);
                    if(!empty($request)){
                        $arrResponse = ["status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("trans_tarifas_cab","id")];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("trans_tarifas_cab","id")-1];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $request = $this->model->selectSearch($intPaginas,$intPaginaNow);
                    $arrData = $request['data'];
                    $totalPaginas = $request['total'];
                    $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
                    if ($startPage + CANT_BTNS - 1 > $totalPaginas) {
                        $startPage = max(1, $totalPaginas - CANT_BTNS + 1);
                    }
                    $limitPages = min($startPage + CANT_BTNS, $totalPaginas+1);
                    $arrResponse = ["data"=>$arrData,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPaginas];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }

?>
