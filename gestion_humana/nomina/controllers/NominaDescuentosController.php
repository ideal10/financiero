<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/NominaDescuentosModel.php';
    session_start();

    class NominaDescuentosController extends NominaDescuentosModel{
        public function getData(){
            if(!empty($_SESSION)){
                $arrResponse = [
                    "variables_pago"=>$this->selectVariablesPago(),
                    "variables_ret"=>$this->selectVariablesRetenciones(),
                    "variables_ssf"=>$this->selectVariablesSsf(),
                    "contratos"=>$this->selectContratos(),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }
        public function save(){
            if(!empty($_SESSION)){
                if(empty($_POST['descripcion']) || empty($_POST['codigo']) || empty($_POST['cuotas']) || empty($_POST['valor_cuota']) || empty($_POST['valor'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $strDescripcion = replaceChar(strClean($_POST['descripcion']));
                    $strFecha = strClean($_POST['fecha']);
                    $strVariablePago = strClean($_POST['variable_pago']);
                    $strModoPago = strClean($_POST['modo_pago']);
                    $strVariableRetencion = $strModoPago == "CSF" ? strClean($_POST['variable_retencion']) : strClean($_POST['variable_ssf']);
                    $strTercero = strClean($_POST['tercero']);
                    $intContrato = intval($_POST['codigo']);
                    $intValorDeuda = floatval($_POST['valor']);
                    $intValorCuota = floatVal($_POST['valor_cuota']);
                    $intCuotas = intval($_POST['cuotas']);
                    $intConsecutivo = intval($_POST['consecutivo']);

                    $opcion="";
                    if($intConsecutivo == 0){
                        $opcion = 1;
                        $request = $this->insertData(
                            $strDescripcion,
                            $strFecha,
                            $intContrato,
                            $intValorDeuda,
                            $intValorCuota,
                            $intCuotas,
                            $strModoPago,
                            $strVariablePago,
                            $strVariableRetencion,
                            $strTercero
                        );
                    }else{
                        $opcion = 2;
                        $request = $this->updateData(
                            $intConsecutivo,
                            $strDescripcion,
                            $strFecha,
                            $intContrato,
                            $intValorDeuda,
                            $intValorCuota,
                            $intCuotas,
                            $strModoPago,
                            $strVariablePago,
                            $strVariableRetencion,
                            $strTercero
                        );
                    }
                    if($request > 0){
                        if($opcion == 1){
                            insertAuditoria("hum_auditoria","hum_funciones_id",1,"Crear",$request);
                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                        }else{
                            insertAuditoria("hum_auditoria","hum_funciones_id",1,"Editar",$intConsecutivo);
                            $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                        }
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
                    $arrResponse = array(
                    "status"=>true,
                    "data"=>$request,
                    "variables_pago"=>$this->selectVariablesPago(),
                    "variables_ret"=>$this->selectVariablesRetenciones(),
                    "variables_ssf"=>$this->selectVariablesSsf(),
                    "contratos"=>$this->selectContratos(),
                    "consecutivos"=>getConsecutivos("humretenempleados","id"));
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("humretenempleados ","id")-1);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strDocumento = strClean($_POST['documento']);
                $intContrato = strClean($_POST['contrato']);
                $strDescripcion = strClean($_POST['descripcion']);
                $request = $this->selectSearch($strFechaInicial,$strFechaFinal,$strDocumento,$intContrato,$strDescripcion);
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
                    insertAuditoria("hum_auditoria","hum_funciones_id",1,"Editar estado",$id);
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
        $obj = new NominaDescuentosController();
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
