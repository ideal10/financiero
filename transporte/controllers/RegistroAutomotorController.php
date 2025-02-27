<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/RegistroAutomotorModel.php';

    session_start();
    class RegistroAutomotorController extends RegistroAutomotorModel{

        public function getInitialDataCreate(){
            if(!empty($_SESSION)){
                $arrResponse = array(
                    "terceros" => getTerceros(),
                    "clases" => $this->getAllClases(),
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getInitialDataSearch() {

        }

        public function getInitialDataEdit() {

        }
    }

    if($_POST){
        $obj = new RegistroAutomotorController();
        if($_POST['action'] == "getDataCreate"){
            $obj->getInitialDataCreate();
        }
    }

?>
