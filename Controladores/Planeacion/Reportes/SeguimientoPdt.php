<?php
class SeguimientoPdt extends Controllers{
    public function __construct(){
        session_start();
        parent::__construct();
        if(!isset($_SESSION['login'])){
            header("location: ".URL);
            die();
        }
    }


    public function buscar(){
        if(checkPermiso("r")){
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/reportes/seguimiento-pdt/buscar"],
                /* "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"], */
            ];
            $data['titulo_pagina'] = "Seguimiento al PDT";
            $data['vue'] = true;
            $data['js'] = "/Planeacion/Reportes/seguimiento_pdt.js";
            $this->view->getView($this,"Planeacion/Reportes/SeguimientoPdt/seguimiento-pdt-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function generar(){
        if(checkPermiso("r")) {
            if($_POST){
                $filtros = json_decode($_POST['data'],true);
                $data = $this->model->selectDatos($filtros);
                echo json_encode($data,JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getLineas() {
        if(checkPermiso("r")) {
            $id = intval($_POST['id']);
            $arrResponse = array("lineas_estrategicas" => $this->model->selectLineas($id));
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDatosIniciales(){
        if(checkPermiso("r")){
            $data = $this->model->selectPDTs();
            echo json_encode($data,JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}