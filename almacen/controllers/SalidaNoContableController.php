<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/SalidaNoContableModel.php';
    session_start();
    
    class SalidaNoContableController extends SalidaNoContableModel{
        public function getInitialDataCreate() {
            if(!empty($_SESSION)){
                $arrResponse = array(
                    "bodegas" => $this->getAllBodegas(),
                );  
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDataArticulos() {
            if(!empty($_SESSION)){
                $bodega_id = $_POST["bodega_id"];
                $arrResponse = array(
                    "articulos" => $this->getAllArticulos($bodega_id),
                );  
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new SalidaNoContableController();
        if ($_POST["action"] == "getDataCreate") {
            $obj->getInitialDataCreate();
        } else if ($_POST["action"] == "getDataArticulos") {
            $obj->getDataArticulos();
        }
    }

?>
