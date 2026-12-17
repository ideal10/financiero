<?php
namespace App\Http\Controllers\GestionHumana\Procesos\Contratos\MotivosRetiro;

use App\Http\Controllers\Controller;

    class MotivosRetiroController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:gestion-humana/procesos/contratos/menu');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(checkPermiso("r","gestion-humana/procesos/contratos/menu")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","gestion-humana/procesos/contratos/menu"),"url"=>URL."/gestion-humana/procesos/contratos/motivos-retiro/crear"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/motivos-retiro/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/menu"],
                ];
                $data['titulo_pagina'] = "Motivos de retiro";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['js'] = "/GestionHumana/Procesos/Contratos/motivos.js";
                $this->view->getView($this,"motivos-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crear(){
            if(checkPermiso("w","gestion-humana/procesos/contratos/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/motivos-retiro/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/motivos-retiro/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/motivos-retiro/buscar"],
                ];
                $data['titulo_pagina'] = "Motivos de retiro";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['js'] = "/GestionHumana/Procesos/Contratos/motivos.js";
                $this->view->getView($this,"motivos-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver(string $id = ''){
            if(checkPermiso("r","gestion-humana/procesos/contratos/menu")){
                $intId = $id;
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","gestion-humana/procesos/contratos/menu"),"url"=>URL."/gestion-humana/procesos/contratos/motivos-retiro/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u","gestion-humana/procesos/contratos/menu"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/motivos-retiro/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/motivos-retiro/ver/$intId"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/motivos-retiro/buscar"],
                ];
                $data['consecutivo'] = $intId;
                $data['titulo_pagina'] = "Motivos de retiro";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['js'] = "/GestionHumana/Procesos/Contratos/motivos.js";
                $this->view->getView($this,"motivos-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function save(){
            if(checkPermiso("r","gestion-humana/procesos/contratos/menu")){
                if(empty($_POST['motivo'])){
                    $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                }else{
                    $strMotivo = ucfirst(replaceChar(strClean($_POST['motivo'])));
                    $intConsecutivo = intval($_POST['consecutivo']);
                    $opcion="";
                    if($intConsecutivo == 0){
                        if(checkPermiso("w","gestion-humana/procesos/contratos/menu")){
                            $opcion = 1;
                            $request = $this->model->insertData($strMotivo);
                        }
                    }else{
                        if(checkPermiso("u","gestion-humana/procesos/contratos/menu")){
                            $opcion = 2;
                            $request = $this->model->updateData($intConsecutivo,$strMotivo);
                        }
                    }
                    if($request !== "existe" && $request > 0){
                        if($opcion == 1){
                            insertAuditoria("hum_auditoria","hum_funciones_id",10,"Crear",$request,"Motivos de retiro de contrato","hum_funciones");
                            $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request];
                        }else{
                            insertAuditoria("hum_auditoria","hum_funciones_id",10,"Editar",$intConsecutivo,"Motivos de retiro de contrato","hum_funciones");
                            $arrResponse = ["status"=>true,"msg"=>"Datos actualizados correctamente."];
                        }
                    }else if($request =="existe"){
                        $arrResponse = ["status"=>false,"msg"=>"Este motivo ya existe, pruebe con otro."];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo."];
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getEdit(){
            if(checkPermiso("r","gestion-humana/procesos/contratos/menu")){
                $intId = intval($_POST['codigo']);
                $request = $this->model->selectEdit($intId);
                if(!empty($request)){
                    $arrResponse = ["status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("hum_contratos_motivos","id")];
                }else{
                    $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("hum_contratos_motivos ","id")-1];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getSearch(){
            if(checkPermiso("r","gestion-humana/procesos/contratos/menu")){
                $request = $this->model->selectSearch();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
