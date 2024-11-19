<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/ContratoNovedadModel.php';
    session_start();

    class ContratoNovedadController extends ContratoNovedadModel{
        public function getData(){
            if(!empty($_SESSION)){
                $arrData = array(
                    "motivos"=>$this->selectMotivos(),
                    "contratos"=>$this->selectContratos()
                );
                echo json_encode($arrData);
            }
        }
        public function save(){
            if(!empty($_SESSION)){
                dep($_FILES);
                dep($_POST);exit;
            }
            die();
        }
        public function getEdit(){
            if(!empty($_SESSION)){

            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){

            }
            die();
        }
    }

    if($_POST){
        $obj = new ContratoNovedadController();
        if($_POST['action'] == "get"){
            $obj->getData();
        }else if($_POST['action'] == "save"){
            $obj->save();
        }else if($_POST['action']=="edit"){
            $obj->getEdit();
        }else if($_POST['action']=="search"){
            $obj->getSearch();
        }
    }

?>
