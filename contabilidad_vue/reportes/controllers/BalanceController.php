<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/BalanceModel.php';
    session_start();

    class BalanceController extends BalanceModel{
        public function getData(){
            if(!empty($_SESSION)){
                $arrData = array(
                    "niveles"=>$this->selectNiveles(),
                    "centros"=>$this->selectCentros(),
                    "cuentas"=>$this->selectCuentas(),
                    "centros_externo"=>$this->selectCentroExterno()
                );
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function generate(){
            if(!empty($_SESSION)){
                dep($_POST);exit;

            }
            die();
        }
        public function save(){
            if(!empty($_SESSION)){

            }
            die();
        }
    }
    if($_POST){
        $obj = new BalanceController();
        if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action']=="gen"){
            $obj->generate();
        }else if($_POST['action']=="save"){
            $obj->save();
        }
    }

?>
