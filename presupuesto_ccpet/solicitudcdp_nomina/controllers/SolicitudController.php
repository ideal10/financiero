<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/SolicitudModel.php';
    session_start();

    class SolicitudController extends SolicitudModel{
        public function getData(){
            if(!empty($_SESSION)){
                dep($this->getLiquidaciones());exit;
                $arrData = array(
                    "liquidaciones"=>$this->selectLiquidaciones()
                );
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
        }
        public function getLiquidaciones(){
            $arrLiquidaciones = $this->selectLiquidaciones();
            $arrData = [];
            foreach ($arrLiquidaciones as $cab) {
                foreach ($cab['detalle'] as $det) {
                    # code...
                }
            }
            dep($arrLiquidaciones);exit;
        }
        public function save(){
            if(!empty($_SESSION)){
                if(empty($_POST['valor'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $intValor = intval($_POST['valor']);
                    $intConsecutivo = intval($_POST['consecutivo']);
                    $opcion="";
                    if($intConsecutivo == 0){
                        $opcion = 1;
                        $request = $this->insertData($intValor);
                    }else{
                        $opcion = 2;
                        $request = $this->updateData($intConsecutivo,$intValor);
                    }
                    if($request > 0){
                        if($opcion == 1){
                            insertAuditoria("hum_auditoria","hum_funciones_id",8,"Crear",$request,"Horas mensuales","hum_funciones");
                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                        }else{
                            insertAuditoria("hum_auditoria","hum_funciones_id",8,"Editar",$intConsecutivo,"Horas mensuales","hum_funciones");
                            $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                        }
                    }else if($request =="existe"){
                        $arrResponse = array("status"=>false,"msg"=>"Este valor ya existe, pruebe con otro.");
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getEdit(){
            if(!empty($_SESSION)){
                $intId = intval($_POST['codigo']);
                $request = $this->selectEdit($intId);
                if(!empty($request)){
                    $arrResponse = array("status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("hum_horas_mesuales","id"));
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("hum_horas_mesuales ","id")-1);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                $request = $this->selectSearch();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function changeData(){
            if(!empty($_SESSION)){
                $id = intval($_POST['id']);
                $estado = $_POST['estado'];
                $request = $this->updateStatus($id,$estado);
                if($request == 1){
                    insertAuditoria("hum_auditoria","hum_funciones_id",8,"Editar estado",$id,"Horas mensuales","hum_funciones");
                    $arrResponse = array("status"=>true);
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"Error");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new SolicitudController();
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
