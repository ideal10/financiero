<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/LiquidacionTramiteModel.php';

    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    class LiquidacionTramiteController extends LiquidacionTramiteModel{

        public function save(){
            if(!empty($_SESSION)){
                $strMov = strClean($_POST['mov']);
                if($strMov == "101"){
                    $arrAuto = json_decode($_POST['auto'],true);
                    $arrData = json_decode($_POST['data'],true);
                    if(checkBlock($_SESSION['cedulausu'],$_POST['fecha'])){
                        if(empty($arrAuto) || empty($arrData)){
                            $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                        }else{
                            if(!is_array($arrData) || empty($arrData)){
                                $arrResponse = array("status"=>false,"msg"=>"No hay ingresos para guardar.");
                            }else{
                                $intCausacion = intval($_POST['causacion']);
                                $intIngreso = strClean($_POST['ingreso']);
                                $strFecha = strClean($_POST['fecha']);
                                $strPlaca = $arrAuto['placa'];
                                $strPropietario = $arrAuto['propietario'];
                                $strConcepto = strClean(replaceChar($_POST['nombre_ingreso']));
                                $strConcepto = $strConcepto." placa ".$strPlaca;
                                $strConcepto = $intCausacion == 2 ? "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - ".$strConcepto : $strConcepto;
                                $strConcepto = strtoupper($strConcepto);
                                $strTercero = strClean($_POST['tercero']);
                                $strTercero = $intIngreso == 4 || $intIngreso == 5 ? $strTercero : $strPropietario;
                                $strMedioPago = strClean($_POST['mediopago']) == "CSF" ? 1 : 2;
                                $floatTotal = floatval($_POST['total']);
                                $intConsecutivo = searchConsec("trans_sin_recaudos_cab", "id_recaudo");
                                $request = $this->insertComprobanteCab($intConsecutivo,$strFecha,$strConcepto,$floatTotal);
                                if($request > 0){
                                    $request = $this->insertLiquidacionCab($request,$strFecha,$floatTotal,$strConcepto,$strTercero, $strMedioPago,$strPropietario,$strPlaca,$intIngreso);
                                    if($request > 0){
                                        $request = $this->insertLiquidacionDet($request,$arrData,$intCausacion,$intConsecutivo,$strTercero);
                                        if($request > 0){
                                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados","id"=>$intConsecutivo);
                                            $arrAuto['propietario'] = $strTercero;
                                            $arrAuto['tipo_tramite_id'] = $intIngreso;
                                            $this->InsertEditRegistroAutomotor($arrAuto);
                                        }else{
                                            $arrResponse = array("status"=>false,"msg"=>"Error en el detalle");
                                        }
                                    }else{
                                        $arrResponse =  array("status"=>false,"msg"=>"Error en la cabecera del recaudo");
                                    }
                                }else{
                                    $arrResponse = array("status"=>false,"msg"=>"Error en la cabecera del comprobante");
                                }
                            }
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Usuario, esta fecha se encuentra bloqueda.");
                    }
                }else{
                    if(checkBlock($_SESSION['cedulausu'],$_POST['fecha_rev'])){
                        if(empty($_POST['fecha_rev']) || empty($_POST['concepto_rev']) || empty($_POST['id_rev'])){
                            $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                        }else{
                            $strFechaRev = strClean($_POST['fecha_rev']);
                            $strConceptoRev = strtoupper(strClean(replaceChar($_POST['concepto_rev'])));
                            $intId = floatval($_POST['id_rev']);
                            $request = $this->selectRecaudo($intId);
                            if(!empty($request)){
                                $requestRev = $this->insertReversar($intId,$strFechaRev,$strConceptoRev,$request);
                                if($requestRev > 0){
                                    $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente","id"=>$intId);
                                }else if($request == "recaudo"){
                                    $arrResponse = array("status"=>false,"msg"=>"Error al actualizar cabecera de liquidacion");
                                }else if($request == "recaudo_cab"){
                                    $arrResponse = array("status"=>false,"msg"=>"Error al guardar cabecera de liquidacion");
                                }else if($request == "comp_det"){
                                    $arrResponse = array("status"=>false,"msg"=>"Error al guardar detalle de comprobante de ingreso reversado");
                                }else if($request == "comp"){
                                    $arrResponse = array("status"=>false,"msg"=>"Error al guardar cabecera de comprobante de ingreso reversado");
                                }else if($request == "existe"){
                                    $arrResponse = array("status"=>false,"msg"=>"Esta liquidación ya se ha reversado, intente con otro.");
                                }
                            }
                        }

                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Usuario, esta fecha se encuentra bloqueda.");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getEdit(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->selectEdit($intId);
                    if(!empty($request)){
                        $arrData['recibo'] = array_values(array_filter(is_array($request ?? null) ? $request : [],function($e){return $e['tipo_mov'] == 101;}))[0];
                        if(count(is_array($request ?? null) ? $request : []) > 1){
                            $arrData['reversado'] = array_values(array_filter(is_array($request ?? null) ? $request : [],function($e){return $e['tipo_mov'] == 301;}))[0];
                        }
                        $arrResponse = array(
                            "status"=>true,
                            "data"=>$arrData,
                            "ingresos"=>$this->selectIngresosTramites(),
                            "consecutivos"=>getConsecutivos("trans_sin_recaudos_cab","id_recaudo")
                        );
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("trans_sin_recaudos_cab ","id_recaudo")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getInitialData(){
            if(!empty($_SESSION)){
                $arrData = array(
                    "ingresos"=>$this->selectIngresosTramites()
                );
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getIngresoDet(){
            if(!empty($_SESSION)){
                $intCodigo = intval($_POST['codigo']);
                $request = $this->selectIngreso($intCodigo);
                if(!empty($request)){
                    $arrResponse = array("status"=>true,"data"=>$request);
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"Datos no encontrados");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = replaceChar(strClean($_POST['buscar']));
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strCodigo = strClean($_POST['codigo']);
                $strTercero = strtolower(replaceChar(strClean($_POST['tercero'])));
                $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                $strPlaca = strtoupper(replaceChar(strClean($_POST['placa'])));
                if($strTipo == "buscar"){
                    $request = $this->selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strBuscar,$strPlaca,$strTercero,$strCodigo);
                }else if($strTipo == "terceros"){
                    $request = getPaginacionTerceros($intPaginas,$intPaginaNow, $strBuscar);
                }else if($strTipo == "placas"){
                    $request = getPaginacionPlacas($intPaginas,$intPaginaNow, $strBuscar);
                }else if($strTipo == "liquidacion"){
                    $request = $this->selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strBuscar,$strPlaca,$strTercero,$strCodigo,"S");
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function changeData(){
            if(!empty($_SESSION)){
                $intConsecutivo = intval($_POST['id']);
                $request = $this->selectEdit($intConsecutivo)[0];
                if(!empty($request)){
                    if(checkBlock($_SESSION['cedulausu'],$request['fecha'] )){
                        $request = $this->updateStatus($request['id_recaudo'],$request['id_comp'],$request['auto']);
                        if($request>0){
                            insertAuditoria("trans_auditoria","trans_funciones_id",40,"Anular",$intConsecutivo,"Liquidacion ingresos internos","trans_funciones");
                            $arrResponse = array("status"=>true,"msg"=>"La liquidación se anuló correctamente.");
                        }else if($request =="existe"){
                            $arrResponse = array("status"=>false,"msg"=>"Esta liquidación ya tiene un ingreso activo, debe anular primero el ingreso.");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"La liquidación no se ha podido anular, intente de nuevo.");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No es posible anular, la fecha está bloqueada.");
                    }
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"No existe esta liquidación de ingreso.");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new LiquidacionTramiteController();
        if($_POST['action'] == "search"){
            $obj->getSearch();
        }else if($_POST['action']=="save"){
            $obj->save();
        }else if($_POST['action']=="edit"){
            $obj->getEdit();
        }else if($_POST['action']=="anular"){
            $obj->changeData();
        }else if($_POST['action'] =="initial"){
            $obj->getInitialData();
        }else if($_POST['action']=="ingreso"){
            $obj->getIngresoDet();
        }
    }

?>
