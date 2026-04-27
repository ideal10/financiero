<?php
class AsignacionParametrosIngreso extends Controllers{
    public function __construct(){
        session_start();
        parent::__construct();
        if(!isset($_SESSION['login'])){
            header("location: ".URL);
            die();
        }
    }


    public function index(){
        if(checkPermiso("r","tesoreria/informes/egresos")){
            $data['botones'] = [
                "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/informes/egresos"],
                "excel" => ["mostrar"=>true,"funcion"=>"exportData(1)"],
                "pdf" => ["mostrar"=>true,"funcion"=>"exportData(2)"],
            ];
            $data['titulo_pagina'] = "Asignación de parámetros ingresos";
            $data['vue'] = true;
            $data['js'] = "/Informes/Presupuesto/asignacion_parametros_ingreso.js";
            $this->view->getView($this,"Informes/Presupuesto/asignacion-parametros-ingreso",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function getBuscar(){
        if(checkPermiso("r","tesoreria/informes/egresos")){
            $strBuscar = replaceChar(strClean($_POST['buscar']));
            $request = $this->model->selectRubrosIngresos($strBuscar);
            echo json_encode($request,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function guardar(){
        if(checkPermiso("r","tesoreria/informes/egresos")){
            $data = json_decode(file_get_contents("php://input"),true);
            if(!empty($data)){
                try {
                    $this->model->beginTransaction();
                    
                    $this->model->insertDatos($data);
                    $arrResponse = array("status"=>true,"msg"=>"Datos guardados");

                    $this->model->commit();
                } catch (Exception $e) {
                    $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, intente de nuevo.","error"=>$e->getMessage());
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }
}