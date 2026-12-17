<?php
namespace App\Http\Controllers\Parametrizacion\Nomina;

use App\Http\Controllers\Controller;

    class HorasMensualesController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:parametrizacion/nomina/horas-mensuales/buscar');
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/horas-mensuales/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/horas-mensuales/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/horas-mensuales/buscar"],
                ];
                $data['titulo_pagina'] = "Horas mensuales";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "para";
                $data['js'] = "/Parametrizacion/Nomina/horas_mensuales.js";
                $this->view->getView($this,"Parametrizacion/Nomina/HorasMensuales/horas-mensuales-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/horas-mensuales/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/horas-mensuales/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/horas-mensuales/ver/$consecutivo"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/horas-mensuales/buscar"],
                ];
                $data['titulo_pagina'] = "Horas mensuales";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "para";
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "/Parametrizacion/Nomina/horas_mensuales.js";
                $this->view->getView($this,"Parametrizacion/Nomina/HorasMensuales/horas-mensuales-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/horas-mensuales/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/parametrizacion/nomina/horas-mensuales/buscar"],
                    "excel" => ["mostrar"=>false,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('buscar')"],
                ];
                $data['titulo_pagina'] = "Horas mensuales";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['js'] = "/Parametrizacion/Nomina/horas_mensuales.js";
                $this->view->getView($this,"Parametrizacion/Nomina/HorasMensuales/horas-mensuales-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function save(){
            if(!empty($_SESSION)){
                if($_POST){
                    if(empty($_POST['valor'])){
                        $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                    }else{
                        $intValor = intval($_POST['valor']);
                        $intConsecutivo = intval($_POST['consecutivo']);
                        $opcion="";
                        if($intConsecutivo == 0){
                            $opcion = 1;
                            $request = $this->model->insertData($intValor);
                        }else{
                            $opcion = 2;
                            $request = $this->model->updateData($intConsecutivo,$intValor);
                        }
                        if($request !== "existe" && $request > 0){
                            if($opcion == 1){
                                insertAuditoria("hum_auditoria","hum_funciones_id",8,"Crear",$request,"Horas mensuales","hum_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request];
                            }else{
                                insertAuditoria("hum_auditoria","hum_funciones_id",8,"Editar",$intConsecutivo,"Horas mensuales","hum_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos actualizados correctamente."];
                            }
                        }else if($request =="existe"){
                            $arrResponse = ["status"=>false,"msg"=>"Este valor ya existe, pruebe con otro."];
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
                        $arrResponse = ["status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("hum_horas_mesuales","id")];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("hum_horas_mesuales ","id")-1];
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
                        insertAuditoria("hum_auditoria","hum_funciones_id",8,"Editar estado",$id,"Horas mensuales","hum_funciones");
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
