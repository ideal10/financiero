<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/LiquidacionIngresoModel.php';
    session_start();

    class LiquidacionIngresoController extends LiquidacionIngresoModel{
        public function initialData(){
            if(!empty($_SESSION)){
                $arrResponse = array(
                    "terceros"=>$this->selectTerceros(),
                    "centros"=>$this->selectCentroCostos(),
                    "ingresos"=>$this->selectIngresos()
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function save(){
            if(!empty($_SESSION)){
                if(empty($_POST['concepto']) || empty($_POST['tercero'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }
                if(checkBlock($_SESSION['cedulausu'],$_POST['fecha'])){
                    $arrData = json_decode($_POST['data'],true);
                    if(!is_array($arrData) || empty($arrData)){
                        $arrResponse = array("status"=>false,"msg"=>"No hay ingresos para guardar.");
                    }else{
                        $intCausacion = intval($_POST['causacion']);
                        $strFecha = strClean($_POST['fecha']);
                        $strConcepto = strClean(replaceChar($_POST['concepto']));
                        $strConcepto = $intCausacion == 2 ? "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - ".$strConcepto : $strConcepto;
                        $strConcepto = strtoupper($strConcepto);
                        $strTercero = strClean($_POST['tercero']);
                        $floatTotal = floatval($_POST['total']);
                        $intConsecutivo = searchConsec("tesosinrecaudos", "id_recaudo");
                        $request = $this->insertComprobanteCab($intConsecutivo,$strFecha,$strConcepto,$floatTotal);
                        if($request > 0){
                            $request = $this->insertLiquidacionCab($request,$strFecha,$floatTotal,$strConcepto,$strTercero);
                            if($request > 0){
                                $request = $this->insertLiquidacionDet($request,$arrData,$intCausacion,$intConsecutivo,$strTercero);
                                if($request > 0){
                                    $arrResponse = array("status"=>true,"msg"=>"Datos guardados");
                                }else{
                                    $arrResponse = array("status"=>false,"msg"=>"");
                                }
                            }else{
                                $arrResponse =  array("status"=>false,"msg"=>"Error en la cabecera del recaudo");
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"Error en la cabecera del comprobante");
                        }
                    }
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"Usuario, esta fecha se encuentra bloqueda.");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new LiquidacionIngresoController();
        if($_POST['action'] == "get"){
            $obj->initialData();
        }else if($_POST['action']=="save"){
            $obj->save();
        }
    }

?>
