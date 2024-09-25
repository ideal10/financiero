<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';

    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
    session_start();

    class retiraActivo extends Mysql {
        
        public function getData(){
            if(!empty($_SESSION)){
                $consecutivo = searchConsec("acti_retiro", "consecutivo");

                $arrResponse = array("status"=>true, "consecutivo"=>$consecutivo);
            }
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }
    }

    if($_POST){
        $obj = new retiraActivo();

        if($_POST['action'] == "getData"){
            $obj->getData();
        }
    }

    header("Content-type: application/json");
    die();