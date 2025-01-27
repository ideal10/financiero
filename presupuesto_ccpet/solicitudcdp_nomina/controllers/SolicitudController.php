<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/SolicitudModel.php';
    session_start();

    class SolicitudController extends SolicitudModel{
        public function getData(){
            if(!empty($_SESSION)){
                $arrData = array(
                    "liquidaciones"=>$this->getLiquidaciones()
                );
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
        }
        public function getLiquidaciones(){
            $arrLiquidaciones = $this->selectLiquidaciones();
            $arrCuentasCcpet = $this->selectCcpetNomina();
            $arrData = [];
            foreach ($arrLiquidaciones as $cab) {
                $detalle = $cab['detalle'];
                $arrCuentas = [];
                foreach ($arrCuentasCcpet as $cuenta) {
                    $total = 0;
                    foreach ($detalle as $det) {
                        $pttoSalario = $det['ptto_salario'];
                        $pttoPara = $det['ptto_para'];
                        $pttoPago = $det['ptto_pago'];

                        if($det['ptto_salario'] == "I"){
                            $pttoSalario = "IN";
                        }else if($det['ptto_salario'] == "G"){
                            $pttoSalario = "GP";
                        }
                        if($det['ptto_para'] == "I"){
                            $pttoPara = "IN";
                        }else if($det['ptto_para'] == "G"){
                            $pttoPara = "GP";
                        }
                        if($det['ptto_pago'] == "I"){
                            $pttoPago = "IN";
                        }else if($det['ptto_pago'] == "G"){
                            $pttoPago = "GP";
                        }

                        $det['ptto_salario'] = $pttoSalario;
                        $det['ptto_para'] = $pttoPara;
                        $det['ptto_pago'] = $pttoPago;

                        //Salario
                        if($det['tipo_pago'] == "01" && $cuenta['tipo_pago'] == "01" && $det['ptto_salario'] == $cuenta['tipo']){
                            $total += $det['valor_neto'];
                        }
                        //Otros pagos
                        if($det['tipo_pago'] == $cuenta['tipo_pago'] && $det['tipo_pago'] != "01" && $det['ptto_pago'] == $cuenta['tipo']){
                            $total += $det['valor_neto'];
                        }
                        //Pension
                        if(25 == $cuenta['tipo_pago']  && $det['ptto_para'] == $cuenta['tipo']){
                            $total += $det['valor_total_pension'];
                        }
                        //Salud
                        if(26 == $cuenta['tipo_pago']  && $det['ptto_para'] == $cuenta['tipo']){
                            $total += $det['valor_total_salud'];
                        }
                        //CCF
                        if(28 == $cuenta['tipo_pago']  && $det['ptto_para'] == $cuenta['tipo']){
                            $total += $det['valor_aporte_ccf'];
                        }
                        //ARL
                        if(29 == $cuenta['tipo_pago']  && $det['ptto_para'] == $cuenta['tipo']){
                            $total += $det['valor_arl'];
                        }
                        //ICBF
                        if(30 == $cuenta['tipo_pago']  && $det['ptto_para'] == $cuenta['tipo']){
                            $total += $det['valor_aporte_icbf'];
                        }
                        //SENA
                        if(31 == $cuenta['tipo_pago']  && $det['ptto_para'] == $cuenta['tipo']){
                            $total += $det['valor_aporte_sena'];
                        }
                        //ESAP
                        if(32 == $cuenta['tipo_pago']  && $det['ptto_para'] == $cuenta['tipo']){
                            $total += $det['valor_aporte_esap'];
                        }
                        //Institutos
                        if(33 == $cuenta['tipo_pago']  && $det['ptto_para'] == $cuenta['tipo']){
                            $total += $det['valor_aporte_inst'];
                        }

                    }
                    array_push($arrCuentas,array(
                        "codigo"=>$cuenta['cuenta'],
                        "nombre"=>$cuenta['nombre'],
                        "tipo_pago"=>$cuenta['tipo_pago'],
                        "valor"=>$total,
                    ));
                }
                $arrCuentas = array_values(array_filter($arrCuentas,function($e){return $e['valor'] > 0;}));
                usort($arrCuentas, 'tipo_pago');
                $cab['detalle'] = $arrCuentas;
                array_push($arrData,$cab);
            }
            return $arrData;
        }
        public function save(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'],true);
                if(empty($_POST['fecha'] || empty($_POST['liquidacion']))){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $intTotal = intval($_POST['total']);
                    $intLiquidacion = intval($_POST['liquidacion']);
                    $intConsecutivo = intval($_POST['consecutivo']);
                    $strDescripcion = ucfirst(strClean(replaceChar($arrData['descripcion'])));
                    $strFecha = $_POST['fecha'];
                    $opcion="";
                    if($intConsecutivo == 0){
                        $opcion = 1;
                        $request = $this->insertData($strFecha,$strDescripcion,$intLiquidacion,$intTotal);
                        $intConsecutivo = $request;
                    }else{
                        $opcion = 2;
                        $request = $this->updateData($intConsecutivo,$strFecha);
                    }
                    if($request > 0){
                        if($opcion == 1){
                            insertAuditoria("ccpet_auditoria","ccpet_funciones_id",3,"Crear",$request,"Solicitud cdp nomina","ccpet_funciones");
                            $this->insertDet($request,$arrData['detalle']);
                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                        }else{
                            insertAuditoria("ccpet_auditoria","ccpet_funciones_id",3,"Editar",$intConsecutivo,"Solicitud cdp nomina","ccpet_funciones");
                            $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                        }
                    }else if($request =="existe"){
                        $arrResponse = array("status"=>false,"msg"=>"La liquidación ".$intLiquidacion." ya tiene solicitud de cdp.");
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
                    $arrResponse = array("status"=>true,"data"=>$request,"consecutivos"=>$this->selectConsecutivos());
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>$this->selectConsecutivo()-1);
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
                $request = $this->selectSearch($strFechaInicial,$strFechaFinal,$strCodigo);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function changeData(){
            if(!empty($_SESSION)){
                $id = intval($_POST['id']);
                $request = $this->updateStatus($id);
                if($request == 1){
                    insertAuditoria("ccpet_auditoria","ccpet_funciones_id",3,"Anular",$request,"Solicitud cdp nomina","ccpet_funciones");
                    $arrResponse = array("status"=>true);
                }else if($request == "existe"){
                    $arrResponse = array("status"=>false,"msg"=>"La solicitud ya tiene cdp, deberá anularlo.");
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"Ha ocurrido un error, inténtelo de nuevo.");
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
