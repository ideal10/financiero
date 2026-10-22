<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/LiquidacionIngresoModel.php';
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

    class LiquidacionIngresoController extends LiquidacionIngresoModel{
        public function initialData(){
            if(!empty($_SESSION)){
                $arrResponse = array(
                    "terceros"=>$this->selectTerceros(),
                    "centros"=>$this->selectCentroCostos(),
                    "ingresos"=>$this->selectIngresos(),
                    "liquidaciones"=>$this->selectLiquidaciones(),
                    "secciones"=>$this->selectSeccionesPresupuestales()
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectIngreso(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intCausacion = intval($_POST['codigoSearch']);
                    $request = $this->searchIngreso($intCausacion);
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function save(){
            if(!empty($_SESSION)){
                if($_POST){
                    $strMov = strClean($_POST['mov']);
                    if($strMov == "101"){
                        if(checkBlock($_SESSION['cedulausu'],$_POST['fecha'])){
                            if(empty($_POST['concepto']) || empty($_POST['tercero'])){
                                $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                            }else{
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
                                    $strMedioPago = strClean($_POST['mediopago']) == "CSF" ? 1 : 2;
                                    $floatTotal = floatval($_POST['total']);
                                    $intConsecutivo = searchConsec("trans_sin_recaudos_cab", "id_recaudo");
                                    $request = $this->insertComprobanteCab($intConsecutivo,$strFecha,$strConcepto,$floatTotal);
                                    if($request > 0){
                                        $request = $this->insertLiquidacionCab($request,$strFecha,$floatTotal,$strConcepto,$strTercero, $strMedioPago);
                                        if($request > 0){
                                            $request = $this->insertLiquidacionDet($request,$arrData,$intCausacion,$intConsecutivo,$strTercero);
                                            if($request > 0){
                                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados","id"=>$intConsecutivo);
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
            }
            die();
        }
        public function reflect(){
            if(!empty($_SESSION)){
                if($_POST){
                    $strMov = strClean($_POST['mov']);
                    if($strMov == "101"){
                        if(checkBlock($_SESSION['cedulausu'],$_POST['fecha'])){
                            if(empty($_POST['concepto']) || empty($_POST['tercero'])){
                                $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                            }else{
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
                                    $strMedioPago = strClean($_POST['mediopago']) == "CSF" ? 1 : 2;
                                    $floatTotal = floatval($_POST['total']);
                                    $intConsecutivo = searchConsec("trans_sin_recaudos_cab", "id_recaudo");
                                    $consecutivo = $_POST['consecutivo'];
                                    
                                    $request = $this->insertLiquidacionDetReflect($consecutivo,$arrData,$intCausacion,$strTercero);
                                    if($request > 0){
                                        $arrResponse = array("status"=>true,"msg"=>"Datos Reflejados a contabilidad correctamente","id"=>$consecutivo);
                                    }else{
                                        $arrResponse = array("status"=>false,"msg"=>"Error en el detalle");
                                    }
                                    
                                }
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"Usuario, esta fecha se encuentra bloqueda.");
                        }
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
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
                        $arrResponse = array("status"=>true,"data"=>$arrData,"consecutivos"=>getConsecutivos("trans_sin_recaudos_cab","id_recaudo"));
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("trans_sin_recaudos_cab ","id_recaudo")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                if($_POST){
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strSearch = strClean($_POST['search']);
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                    $request = $this->selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strSearch);
                    $arrData = $request['data'];
                    $totalPaginas = $request['total'];
                    $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
                    if ($startPage + CANT_BTNS - 1 > $totalPaginas) {
                        $startPage = max(1, $totalPaginas - CANT_BTNS + 1);
                    }
                    $limitPages = min($startPage + CANT_BTNS, $totalPaginas+1);
                    $arrResponse = array("data"=>$arrData,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPaginas);
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function changeData(){
            if(!empty($_SESSION)){
                $intConsecutivo = intval($_POST['id']);
                $request = $this->selectEdit($intConsecutivo)[0];
                if(!empty($request)){
                    if(checkBlock($_SESSION['cedulausu'],$request['fecha'] )){
                        $request = $this->updateStatus($request['id_recaudo'],$request['id_comp']);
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
        $obj = new LiquidacionIngresoController();
        if($_POST['action'] == "get"){
            $obj->initialData();
        }else if ($_POST['action'] == "selectIng"){
            $obj->selectIngreso();
        }else if($_POST['action']=="save"){
            $obj->save();
        }else if($_POST['action']=="reflect"){
            $obj->reflect();
        }else if($_POST['action']=="edit"){
            $obj->getEdit();
        }else if($_POST['action']=="gen"){
            $obj->getSearch();
        }else if($_POST['action']=="anular"){
            $obj->changeData();
        }
    }

?>
