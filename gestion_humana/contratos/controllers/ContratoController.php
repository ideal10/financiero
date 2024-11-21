<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/ContratoModel.php';
    session_start();

    class ContratoController extends ContratoModel{
        public function initialData(){
            if(!empty($_SESSION)){
                $arrResponse = array(
                    "cargos"=>$this->selectCargos(),
                    "terceros"=>getTerceros(),
                    "unidades"=>$this->selectUnidades(),
                    "secciones"=>$this->selecSecciones(),
                    "bancos"=>$this->selectBancos(),
                    "periodos"=>$this->selectPeriodos(),
                    "centros"=>$this->selectCentros(),
                    "riesgos"=>$this->selectRiesgos()
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function save(){
            //dep($_POST);exit;
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'],true);
                if(!empty($arrData)){
                    $intConsecutivo = intval($_POST['consecutivo']);
                    $arrPeriodo = $arrData['periodo'];
                    $arrCuenta = $arrData['cuenta_bancaria'];
                    $arrCargo = $arrData['cargo'];
                    $arrTercero = $arrData['tercero'];
                    $strJornada = json_encode(array("jornada"=>$arrData['jornada'],"horario"=>$arrData['horario']),JSON_UNESCAPED_UNICODE);
                    $strContrato = json_encode(array("obligaciones"=>$arrData['obligaciones'],"clausulas"=>$arrData['clausulas']),JSON_UNESCAPED_UNICODE);
                    if($arrTercero['codigo'] == "" || $arrCargo['codigo']=="" || $arrCuenta['numero'] == ""){
                        $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                    }else{
                        $strTercero = strClean($arrTercero['codigo']);
                        $intTipoContrato = intval($arrData['contrato']);
                        $intPeriodoId = intval($arrPeriodo['codigo']);
                        $strFechaInicio = $arrData['fecha_ingreso'];
                        $strFechaFinal = $arrData['fecha_terminacion'];
                        $strBancoId = $arrCuenta['banco']['codigo'];
                        $strCuentaBanco = $arrCuenta['numero'];
                        $intCargoId = $arrCargo['codigo'];
                        $intAutomatico = intval($_POST['automatico']);
                        if($intConsecutivo == 0){
                            $request = $this->insertContrato(
                                $strTercero,
                                $intTipoContrato,
                                $intPeriodoId,
                                $strFechaInicio,
                                $strFechaFinal,
                                $strBancoId,
                                $strCuentaBanco,
                                $intCargoId,
                                $strJornada,
                                $strContrato,
                                $intAutomatico
                            );
                        }else{
                            if($_FILES['pdf']){
                                $ruta = 'contrato_'.$intConsecutivo.'_'.bin2hex(random_bytes(6)).'.pdf';
                                uploadFile($_FILES['pdf'],$ruta);
                                $request = $this->updateRuta($intConsecutivo,$ruta);
                            }
                            $request = $this->updateContrato($intConsecutivo,$arrTercero['codigo'],$intAutomatico);
                        }

                        if($request > 0){
                            if($intConsecutivo == 0){
                                if($_FILES['pdf']){
                                    $ruta = 'contrato_'.$request.'_'.bin2hex(random_bytes(6)).'.pdf';
                                    uploadFile($_FILES['pdf'],$ruta);
                                    $this->insertRuta($request,$ruta);
                                }
                                $arrResponse = array("status"=>true,"msg"=>"Contrato creado correctamente","id"=>$request);
                            }else{
                                $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                            }
                        }else if($request =="existe" && $intConsecutivo == 0){
                            $arrResponse = array("status"=>false,"msg"=>"El tercero ya tiene un contrato asignado. En caso de modificaciones debe dirigirse a novedades de contrato");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"Error al guardar, inténtelo de nuevo.");
                        }
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getEdit(){
            if(!empty($_SESSION)){
                $intId = intval($_POST['codigo']);
                $request = $this->selectEdit($intId);
                if(!empty($request)){
                    $arrResponse = array("status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("hum_contratos","id"));
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("hum_contratos ","id")-1);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                $request = $this->selectSearch();
                if(!empty($request)){
                    $arrTipoContrato = [
                        1=>"INDEFINIDO",
                        2=>"FIJO",
                        3=>"OBRA O LABOR"
                    ];
                    $total = count($request);
                    for ($i=0; $i < $total; $i++) {
                        if($request[$i]['tipo'] == 2 ){
                            $request[$i]['automatico'] = $request[$i]['automatico'] == 1 ? "Si" : "No";
                        }else{
                            $request[$i]['automatico'] = "N/A";
                        }
                        $request[$i]['fecha_final'] = $request[$i]['tipo'] == 1 ? "N/A" : $request[$i]['fecha_final'];
                        $request[$i]['tipo'] = $arrTipoContrato[$request[$i]['tipo']];
                        $request[$i]['estado'] = strtolower(($request[$i]['estado']));
                    }
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new ContratoController();
        if($_POST['action'] == "get"){
            $obj->initialData();
        }else if($_POST['action'] == "save"){
            $obj->save();
        }else if($_POST['action']=="edit"){
            $obj->getEdit();
        }else if($_POST['action']=="search"){
            $obj->getSearch();
        }
    }

?>
