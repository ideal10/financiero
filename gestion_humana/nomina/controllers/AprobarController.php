<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/AprobarModel.php';
    session_start();

    class AprobarController extends AprobarModel{
        public function save(){
            if(!empty($_SESSION)){
                $arrTercero = json_decode($_POST['tercero'],true);
                $arrLiquidacion = json_decode($_POST['liquidacion'],true);
                if(empty($arrTercero) || empty($arrLiquidacion)){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else if($arrLiquidacion['total_solicitud'] != $arrLiquidacion['total_cdp'] || $arrLiquidacion['total_solicitud'] != $arrLiquidacion['total_rp'] ){
                    $arrResponse = array("status"=>false,"msg"=>"El valor de la solicitud, CDP y RP deben ser iguales.");
                }else{
                    $strFecha = strClean($_POST['fecha']);
                    $request = $this->insertData($arrTercero,$arrLiquidacion,$strFecha);
                    if($request > 0){
                        insertAuditoria("hum_auditoria","hum_funciones_id",9,"Crear",$request,"Aprobar nomina","hum_funciones");
                        $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                    }else if($request =="existe"){
                        $arrResponse = array("status"=>false,"msg"=>"Esta liquidación ya fue aprobada, pruebe con otra.");
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrData = array(
                    "liquidaciones" =>$this->selectLiquidaciones(),
                    "terceros"=>getTerceros(),
                );
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getEdit(){
            if(!empty($_SESSION)){
                $intId = intval($_POST['codigo']);
                $request = $this->selectEdit($intId);
                if(!empty($request)){
                    $arrResponse = array("status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("humnomina_aprobado","id_aprob"));
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("humnomina_aprobado ","id_aprob")-1);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strCodigo = strClean($_POST['codigo']);
                $strLiquidacion = strClean($_POST['liquidacion']);
                $request = $this->selectSearch($strFechaInicial,$strFechaFinal,$strCodigo,$strLiquidacion);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function changeData(){
            if(!empty($_SESSION)){
                $id = intval($_POST['id']);
                $nomina = intval($_POST['nomina']);
                $request = $this->updateStatus($id,$nomina);
                if($request == 1){
                    insertAuditoria("hum_auditoria","hum_funciones_id",9,"Anular",$id,"Aprobar nomina","hum_funciones");
                    $arrResponse = array("status"=>true);
                }else if($request == "existe"){
                    $arrResponse = array("status"=>false,"msg"=>"La liquidación ".$nomina." ya tiene egreso, no puede anular.");
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"Error");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new AprobarController();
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
