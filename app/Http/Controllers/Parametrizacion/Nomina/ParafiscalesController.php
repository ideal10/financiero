<?php
namespace App\Http\Controllers\Parametrizacion\Nomina;

use App\Http\Controllers\Controller;

    class ParafiscalesController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:parametrizacion/nomina/parafiscales/buscar');
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/parafiscales/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/parafiscales/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/parafiscales/buscar"],
                ];
                $data['titulo_pagina'] = "Parafiscales";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "para";
                $data['js'] = "/Parametrizacion/Nomina/parafiscales.js";
                $this->view->getView($this,"Parametrizacion/Nomina/Parafiscales/parafiscales-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/parafiscales/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/parafiscales/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/parafiscales/ver/$consecutivo"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/parafiscales/buscar"],
                ];
                $data['titulo_pagina'] = "Parafiscales";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "para";
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "/Parametrizacion/Nomina/parafiscales.js";
                $this->view->getView($this,"Parametrizacion/Nomina/Parafiscales/parafiscales-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/parafiscales/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/parafiscales/buscar"],
                    "excel" => ["mostrar"=>false,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('buscar')"],
                ];
                $data['titulo_pagina'] = "Parafiscales";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['js'] = "/Parametrizacion/Nomina/parafiscales.js";
                $this->view->getView($this,"Parametrizacion/Nomina/Parafiscales/parafiscales-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function save(){
            if(!empty($_SESSION)){
                if($_POST){
                    if(empty($_POST['data'])){
                        $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                    }else{
                        $arrData = json_decode($_POST['data'],true);
                        $arrData['nombre'] = ucwords(replaceChar(strClean($arrData['nombre'])));
                        $arrData['tipo'] = strtoupper(replaceChar(strClean($arrData['tipo'])));
                        $arrData['porcentaje'] = doubleval($arrData['porcentaje']);
                        $intConsecutivo = strClean($_POST['consecutivo']);
                        $opcion="";
                        if($intConsecutivo == 0){
                            $arrData['consecutivo'] = $this->model->selectConsecutivo();
                            $opcion = 1;
                            $request = $this->model->insertData($arrData);
                        }else{
                            $opcion = 2;
                            $request = $this->model->updateData($intConsecutivo,$arrData);
                        }
                        if($request !== "existe" && $request > 0){
                            if($opcion == 1){
                                insertAuditoria("hum_auditoria","hum_funciones_id",8,"Crear",$request,"Tablas parafiscales","hum_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$arrData['consecutivo']];
                            }else{
                                insertAuditoria("hum_auditoria","hum_funciones_id",8,"Editar",$intConsecutivo,"Tablas parafiscales","hum_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos actualizados correctamente."];
                            }
                        }else if($request =="existe"){
                            $arrResponse = ["status"=>false,"msg"=>"La tabla parafiscal ya existe, pruebe con otra."];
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
                        $arrResponse = ["status"=>true,"data"=>$request,"consecutivos"=>$this->model->selectConsecutivos()];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("humparafiscalesccpet ","codigo")-1];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                $request = $this->model->selectSearch();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrData = [
                    "conceptos"=>$this->model->selectConceptos(),
                    "consecutivo"=>$this->model->selectConsecutivo(),
                    "variables"=>$this->model->selectVariables()
                ];
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function changeData(){
            if(!empty($_SESSION)){
                if($_POST){
                    $id = intval($_POST['id']);
                    $estado = $_POST['estado'];
                    $request = $this->model->updateStatus($id,$estado);
                    if($request == 1){
                        insertAuditoria("hum_auditoria","hum_funciones_id",8,"Editar estado",$id,"Tablas parafiscales","hum_funciones");
                        $arrResponse = ["status"=>true];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Error"];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>
