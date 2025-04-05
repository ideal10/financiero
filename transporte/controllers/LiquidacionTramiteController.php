<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/LiquidacionTramiteModel.php';

    session_start();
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
                                    $request = $this->insertLiquidacionCab($request,$strFecha,$floatTotal,$strConcepto,$strTercero, $strMedioPago,$strPropietario,$strPlaca);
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
                }
            }
            die();
        }
        public function getEdit(){
            if(!empty($_SESSION)){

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
                if($strTipo == "buscar"){
                    $request = $this->selectSearch($intPaginas,$intPaginaNow,$strBuscar,$strFechaInicial,$strFechaFinal,$strCodigo,$strTercero);
                }else if($strTipo == "terceros"){
                    $request = getPaginacionTerceros($intPaginas,$intPaginaNow, $strBuscar);
                }else if($strTipo == "placas"){
                    $request = getPaginacionPlacas($intPaginas,$intPaginaNow, $strBuscar);
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function changeData(){
            if(!empty($_SESSION)){
                $id = intval($_POST['id']);
                $estado = strClean($_POST['estado']);
                $request = $this->updateStatus($id,$estado);
                if($request == 1){
                    insertAuditoria("teso_auditoria","teso_funciones_id",15,"Editar estado",$id,"Notificacion de embargo","teso_funciones");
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
        $obj = new LiquidacionTramiteController();
        if($_POST['action'] == "search"){
            $obj->getSearch();
        }else if($_POST['action']=="save"){
            $obj->save();
        }else if($_POST['action']=="edit"){
            $obj->getEdit();
        }else if($_POST['action']=="change"){
            $obj->changeData();
        }else if($_POST['action'] =="initial"){
            $obj->getInitialData();
        }else if($_POST['action']=="ingreso"){
            $obj->getIngresoDet();
        }
    }

?>
