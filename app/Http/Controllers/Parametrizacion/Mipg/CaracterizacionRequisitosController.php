<?php
namespace App\Http\Controllers\Parametrizacion\Mipg;

use App\Http\Controllers\Controller;

    class CaracterizacionRequisitosController extends Controller{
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
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/mipg/caracterizacion/requisitos/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/mipg/caracterizacion/requisitos/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/mipg/caracterizacion/requisitos/buscar"],
                ];
                $data['titulo_pagina'] = "Caracterizacion requisitos";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "para";
                $data['js'] = "/Parametrizacion/Mipg/caracterizacion_requisitos.js";
                $this->view->getView($this,"Parametrizacion/Mipg/Caracterizacion/caracterizacion-requisitos-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/mipg/caracterizacion/requisitos/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/mipg/caracterizacion/requisitos/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/mipg/caracterizacion/requisitos/ver/$consecutivo"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/mipg/caracterizacion/requisitos/buscar"],
                ];
                $data['titulo_pagina'] = "Caracterizacion requisitos";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "para";
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "/Parametrizacion/Mipg/caracterizacion_requisitos.js";
                $this->view->getView($this,"Parametrizacion/Mipg/Caracterizacion/caracterizacion-requisitos-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/mipg/caracterizacion/requisitos/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/mipg/caracterizacion/requisitos/buscar"],
                    "excel" => ["mostrar"=>false,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('buscar')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/mipg/caracterizacion/menu"],
                ];
                $data['titulo_pagina'] = "Caracterizacion requisitos";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['js'] = "/Parametrizacion/Mipg/caracterizacion_requisitos.js";
                $this->view->getView($this,"Parametrizacion/Mipg/Caracterizacion/caracterizacion-requisitos-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrData = [
                    "funciones"=>$this->model->selectFunciones()
                ];
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
        }
        public function save(){
            if(!empty($_SESSION)){
                if($_POST){
                    if(empty($_POST['nombre'])){
                        $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                    }else{
                        $strNombre = ucfirst(replaceChar(strClean($_POST['nombre'])));
                        $intFuncion = intval($_POST['funcion']);
                        $intConsecutivo = intval($_POST['consecutivo']);
                        $opcion="";
                        if($intConsecutivo == 0){
                            $opcion = 1;
                            $request = $this->model->insertData($strNombre,$intFuncion);
                        }else{
                            $opcion = 2;
                            $request = $this->model->updateData($intConsecutivo,$strNombre,$intFuncion);
                        }
                        if($request !== "existe" && $request > 0){
                            if($opcion == 1){
                                insertAuditoria("mipg_auditoria","mipg_funciones_id",3,"Crear",$request);
                                $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request];
                            }else{
                                insertAuditoria("mipg_auditoria","mipg_funciones_id",3,"Editar",$intConsecutivo);
                                $arrResponse = ["status"=>true,"msg"=>"Datos actualizados correctamente."];
                            }
                        }else if($request =="existe"){
                            $arrResponse = ["status"=>false,"msg"=>"Este tipo de requisito ya existe, pruebe con otro."];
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
                        $arrResponse = [
                            "funciones"=>$this->model->selectFunciones(),"status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("hum_caracterizacion_requisito","id")];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("hum_caracterizacion_requisito ","id")-1];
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
        public function changeData(){
            if(!empty($_SESSION)){
                if($_POST){
                    $id = intval($_POST['id']);
                    $estado = $_POST['estado'];
                    $request = $this->model->updateStatus($id,$estado);
                    if($request == 1){
                        insertAuditoria("mipg_auditoria","mipg_funciones_id",3,"Editar estado",$id);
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
