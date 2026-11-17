<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../models/gastos_model.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');

    class gastosController extends gastosModel {
        /* buscar */
        public function get() {
            if (!empty($_SESSION)) {
                $arrResponse = ["vigencias" => $this->getVigencias()];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }

        public function getData() {
            $vigencia = $_POST["vigencia"];
            $arrResponse = ["data" => $this->getPresuGastos($vigencia), "total" => $this->valorTotalPresuInicialGastos($vigencia)];
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
    }

    if($_POST){
        $obj = new gastosController();
        $accion = $_POST["action"];
        
        if ($accion == "get") {
            $obj->get();
        } else if ($accion == "getData") {
            $obj->getData();
        }   
    }
?>