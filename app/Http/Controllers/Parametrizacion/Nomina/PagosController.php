<?php
namespace App\Http\Controllers\Parametrizacion\Nomina;

use App\Http\Controllers\Controller;

    class PagosController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:parametrizacion/nomina/pagos/buscar');
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/pagos/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/pagos/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/pagos/buscar"],
                ];
                $data['titulo_pagina'] = "Variables de pago";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "para";
                $data['js'] = "/Parametrizacion/Nomina/pagos.js";
                $this->view->getView($this,"Parametrizacion/Nomina/Pagos/pagos-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/pagos/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/pagos/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/pagos/ver/$consecutivo"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/pagos/buscar"],
                ];
                $data['titulo_pagina'] = "Variables de pago";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "para";
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "/Parametrizacion/Nomina/pagos.js";
                $this->view->getView($this,"Parametrizacion/Nomina/Pagos/pagos-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/pagos/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/pagos/buscar"],
                    "excel" => ["mostrar"=>false,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('buscar')"],
                ];
                $data['titulo_pagina'] = "Variables de pago";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['js'] = "/Parametrizacion/Nomina/pagos.js";
                $this->view->getView($this,"Parametrizacion/Nomina/Pagos/pagos-buscar",$data,true);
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
                        $intConsecutivo = strClean($_POST['consecutivo']);
                        $opcion="";
                        if($intConsecutivo == 0){
                            $opcion = 1;
                            $arrData['consecutivo'] = $this->model->selectConsecutivo();
                            $request = $this->model->insertData($arrData);
                        }else{
                            $opcion = 2;
                            $request = $this->model->updateData($intConsecutivo,$arrData);
                        }
                        if($request !== "existe" && $request > 0){
                            if($opcion == 1){
                                insertAuditoria("hum_auditoria","hum_funciones_id",8,"Crear",$request,"Variables de pago","hum_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$arrData['consecutivo']];
                            }else{
                                insertAuditoria("hum_auditoria","hum_funciones_id",8,"Editar",$intConsecutivo,"Variables de pago","hum_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos actualizados correctamente."];
                            }
                        }else if($request =="existe"){
                            $arrResponse = ["status"=>false,"msg"=>"Ya existe, inténte con otro."];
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
                    $intId = strClean($_POST['codigo']);
                    $request = $this->model->selectEdit($intId);
                    if(!empty($request)){
                        $arrResponse = ["status"=>true,"data"=>$request,"consecutivos"=>$this->model->selectConsecutivos()];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("ccpethumvariables ","codigo")-1];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrData = [
                    "conceptos"=>$this->model->selectConceptos(),
                    "variables"=>$this->model->selectVariables()
                ];
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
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
                        insertAuditoria("hum_auditoria","hum_funciones_id",8,"Editar estado",$id,"Variables de pago","hum_funciones");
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
