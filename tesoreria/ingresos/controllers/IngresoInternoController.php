<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/IngresoInternoModel.php';
    session_start();

    class IngresoInternoController extends IngresoInternoModel{
        public function initialData(){
            if(!empty($_SESSION)){
                $arrResponse = array(
                    "liquidaciones"=>$this->selectLiquidaciones(),
                    "cuentas"=>getCuentasBancos()
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function save(){
            if(!empty($_SESSION)){
                if($_POST){
                    if(checkBlock($_SESSION['cedulausu'],$_POST['fecha'])){
                        $strTipoRecaudo = strClean($_POST['tipo']);
                        $strFecha = strClean($_POST['fecha']);
                        $arrData = json_decode($_POST['data'],true);
                        $arrBanco = json_decode($_POST['cuenta'],true);
                        if(!empty($arrData)){
                            $flag = true;
                            if($strTipoRecaudo == "banco"){
                                if(empty($arrBanco)){
                                    $flag = false;
                                    $arrResponse = array("status"=>false,"msg"=>"Error en cuenta bancaria");
                                }
                            }
                            if($flag){
                                $intId = searchConsec("tesosinreciboscaja","id_recibos");
                                $request = $this->insertComprobanteCab($strFecha,$arrData['concepto'],$arrData['valortotal'],$intId);
                                if($request > 0){
                                   $requestRecibo = $this->insertReciboCab($request,$strFecha,$arrData['valortotal'],$strTipoRecaudo,$arrData['id_recaudo'],$arrBanco,$intId);
                                   if($requestRecibo > 0){
                                        $requestDet = $this->insertReciboDet($requestRecibo,$arrData['tercero'],$strFecha,$arrData['det'],$arrBanco,$strTipoRecaudo);
                                        if($requestDet > 0){
                                            $this->updateRecaudo($arrData['codigo']);
                                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.");
                                        }else if($requestDet == "comp"){
                                            $arrResponse = array("status"=>false,"msg"=>"Error en detalle de comprobante, inténtelo de nuevo.");
                                        }else if($requestDet == "ptto"){
                                            $arrResponse = array("status"=>false,"msg"=>"Error en presupuesto, inténtelo de nuevo.");
                                        }else if($requestDet == "det"){
                                            $arrResponse = array("status"=>false,"msg"=>"Error en detalle de recibo, inténtelo de nuevo.");
                                        }
                                   }else{
                                        $arrResponse = array("status"=>false,"msg"=>"Error en cabecera de recibo, inténtelo de nuevo.");
                                   }
                                }else{
                                    $arrResponse = array("status"=>false,"msg"=>"Error en cabecera de comprobante, inténtelo de nuevo.");
                                }
                            }
                        } else{
                            $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Usuario, esta fecha se encuentra bloqueda.");
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getEdit(){
            if(!empty($_SESSION)){
                if($_POST){

                }
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                if($_POST){

                }
            }
            die();
        }
        public function changeData(){
            if(!empty($_SESSION)){
                if($_POST){
                    if(empty($_POST['id']) || empty($_POST['id_comp'])){
                        $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                    }else{
                        $intId = intval($_POST['id']);
                        $intIdComp = intval($_POST['id_comp']);
                        $request = $this->selectRecaudo($intId);
                        if(!empty($request)){
                            $request = $this->updateRecaudo($intId,$intIdComp);
                            if($request == 3){
                                $arrResponse = array("status"=>true,"msg"=>"Se ha anulado correctamente.");
                            }else{
                                $arrResponse = array("status"=>false,"msg"=>"No se ha podido anular, intentelo de nuevo.");
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"El recaudo no existe.");
                        }
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }

    if($_POST){
        $obj = new IngresoInternoController();
        if($_POST['action'] == "get"){
            $obj->initialData();
        }else if($_POST['action']=="save"){
            $obj->save();
        }else if($_POST['action']=="edit"){
            $obj->getEdit();
        }else if($_POST['action']=="gen"){
            $obj->getSearch();
        }else if($_POST['action']=="change"){
            $obj->changeData();
        }
    }

?>
