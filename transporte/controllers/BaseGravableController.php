<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../models/BaseGravableModel.php';
    session_start();

    class BaseGravableController extends BaseGravableModel{
        public function getData(){
            if(!empty($_SESSION)){

            }
        }
        /***********************Tipo de servicio**********************/
        public function save(){
            if(!empty($_SESSION)){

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
        public function changeData(){
            if(!empty($_SESSION)){

            }
            die();
        }
    }

    if($_POST){
        $obj = new BaseGravableController();
        if($_POST['action'] == "save"){
            $obj->save();
        }else if($_POST['action']=="edit"){
            $obj->getEdit();
        }else if($_POST['action']=="search"){
            $obj->getSearch();
        }else if($_POST['action']=="change"){
            $obj->changeData();
        }else if($_POST['action']=="get"){
            $obj->getData();
        }
    }

?>
