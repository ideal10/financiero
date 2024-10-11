<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/RubroModel.php';
    session_start();

    class RubroController extends RubroModel{
        public function initialData(){
            if(!empty($_SESSION)){
                $arrResponse = array(
                    "fuentes"=>$this->selectFuentes(),
                    "bpim"=>$this->selectBpim(),
                    "sectores"=>$this->selectSectores(),
                    "vigencias"=>$this->selectVigencias()
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function save(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'],true);
                if(is_array($arrData) && !empty($arrData)){
                    $request = $this->insertData($arrData);
                    if($request > 0){
                        $arrResponse = array("status"=>true,"msg"=>"Datos guardados.");
                    }
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new RubroController();
        if($_POST['action'] == "get"){
            $obj->initialData();
        }else if($_POST['action']=="save"){
            $obj->save();
        }
    }

?>
