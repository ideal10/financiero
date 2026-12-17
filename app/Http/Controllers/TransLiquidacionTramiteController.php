<?php
namespace App\Http\Controllers;

    class TransLiquidacionTramiteController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
        }
        //Vistas
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"exportData('buscar')"],
                ];
                $data['titulo_pagina'] = "liquidación de trámites";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 3;
                $data['js'] = "trans_liquidacion_tramite.js";
                $this->view->getView($this,"trans-liquidacion-tramite-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver(string $consecutivo = ''){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/crear"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                ];
                $data['titulo_pagina'] = "liquidación de trámites ".$consecutivo;
                $data['nombre_tipo_pagina'] = "Ver";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 2;
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "trans_liquidacion_tramite.js";
                $this->view->getView($this,"trans-liquidacion-tramite-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                ];
                $data['titulo_pagina'] = "liquidación de trámites";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 1;
                $data['js'] = "trans_liquidacion_tramite.js";
                $this->view->getView($this,"trans-liquidacion-tramite-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        //Métodos
        public function save(){
            if(!empty($_SESSION)){
                if($_POST){
                    $strMov = strClean($_POST['mov']);
                    if($strMov == "101"){
                        $arrAuto = json_decode($_POST['auto'],true);
                        $arrData = json_decode($_POST['data'],true);
                        if(checkBlock($_SESSION['cedulausu'],$_POST['fecha'])){
                            if(empty($arrAuto) || empty($arrData)){
                                $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                            }else{
                                if(!is_array($arrData) || empty($arrData)){
                                    $arrResponse = ["status"=>false,"msg"=>"No hay ingresos para guardar."];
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
                                    // The liquidation is kept only when its voucher is written.
                                    $this->model->beginTransaction();
                                    $request = $this->model->insertComprobanteCab($intConsecutivo,$strFecha,$strConcepto,$floatTotal);
                                    if($request > 0){
                                        $request = $this->model->insertLiquidacionCab($intConsecutivo,$strFecha,$floatTotal,$strConcepto,$strTercero, $strMedioPago,$strPropietario,$strPlaca,$intIngreso);
                                        if($request > 0){
                                            $intIdRecaudo = $request;
                                            $request = $this->model->insertLiquidacionDet($request,$arrData,$intCausacion,$intConsecutivo,$strTercero);
                                            $arrGuardado = $request > 0 ? $this->model->saveComprobanteLiquidacion($intConsecutivo,$intIdRecaudo,$_SESSION['cedulausu']) : ["status"=>false,"msg"=>""];
                                            if($arrGuardado['status']){
                                                $this->model->commit();
                                                $arrResponse = ["status"=>true,"msg"=>"Datos guardados","id"=>$intConsecutivo];
                                                $arrAuto['propietario'] = $strTercero;
                                                $arrAuto['tipo_tramite_id'] = $intIngreso;
                                                $this->model->InsertEditRegistroAutomotor($arrAuto);
                                            }else{
                                                $this->model->rollBack();
                                                \App\Accounting\Voucher\LegacyVoucherDrafts::forget(new \App\Accounting\Voucher\VoucherKey(86, $intConsecutivo));
                                                $arrResponse = ["status"=>false,"msg"=>$request > 0 ? "No se guardó la liquidación: ".$arrGuardado['msg'] : "Error en el detalle"];
                                            }
                                        }else{
                                            $this->model->rollBack();
                                            $arrResponse =  ["status"=>false,"msg"=>"Error en la cabecera del recaudo"];
                                        }
                                    }else{
                                        $this->model->rollBack();
                                        $arrResponse = ["status"=>false,"msg"=>"Error en la cabecera del comprobante"];
                                    }
                                }
                            }
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"Usuario, esta fecha se encuentra bloqueda."];
                        }
                    }else{
                        if(checkBlock($_SESSION['cedulausu'],$_POST['fecha_rev'])){
                            if(empty($_POST['fecha_rev']) || empty($_POST['concepto_rev']) || empty($_POST['id_rev'])){
                                $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                            }else{
                                $strFechaRev = strClean($_POST['fecha_rev']);
                                $strConceptoRev = strtoupper(strClean(replaceChar($_POST['concepto_rev'])));
                                $intId = floatval($_POST['id_rev']);
                                $request = $this->model->selectRecaudo($intId);
                                if(!empty($request)){
                                    $requestRev = $this->model->insertReversar($intId,$strFechaRev,$strConceptoRev,$request,$_SESSION['cedulausu']);
                                    if(is_array($requestRev)){
                                        $arrResponse = ["status"=>false,"msg"=>"No se reversó la liquidación: ".$requestRev['msg']];
                                    }else if(is_numeric($requestRev) && $requestRev > 0){
                                        $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente","id"=>$intId];
                                    }else if($requestRev == "recaudo"){
                                        $arrResponse = ["status"=>false,"msg"=>"Error al actualizar cabecera de liquidacion"];
                                    }else if($requestRev == "recaudo_cab"){
                                        $arrResponse = ["status"=>false,"msg"=>"Error al guardar cabecera de liquidacion"];
                                    }else if($requestRev == "comp_det"){
                                        $arrResponse = ["status"=>false,"msg"=>"Error al guardar detalle de comprobante de ingreso reversado"];
                                    }else if($requestRev == "comp"){
                                        $arrResponse = ["status"=>false,"msg"=>"Error al guardar cabecera de comprobante de ingreso reversado"];
                                    }else if($requestRev == "existe"){
                                        $arrResponse = ["status"=>false,"msg"=>"Esta liquidación ya se ha reversado, intente con otro."];
                                    }
                                }
                            }

                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"Usuario, esta fecha se encuentra bloqueda."];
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
                    $request = $this->model->selectEdit($intId);
                    if(!empty($request)){
                        $arrData['recibo'] = array_first(is_array($request) ? array_filter($request,fn($e) => $e['tipo_mov'] == 101) : []);
                        if(count(is_countable($request) ? $request : (array) $request) > 1){
                            $arrData['reversado'] = array_first(is_array($request) ? array_filter($request,fn($e) => $e['tipo_mov'] == 301) : []);
                        }
                        $arrResponse = [
                            "status"=>true,
                            "data"=>$arrData,
                            "ingresos"=>$this->model->selectIngresosTramites(),
                            "consecutivos"=>getConsecutivos("trans_sin_recaudos_cab","id_recaudo")
                        ];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("trans_sin_recaudos_cab ","id_recaudo")-1];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getInitialData(){
            if(!empty($_SESSION)){
                $arrData = [
                    "ingresos"=>$this->model->selectIngresosTramites(),
                ];
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getIngresoDet(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intCodigo = intval($_POST['codigo']);
                    $request = $this->model->selectIngreso($intCodigo);
                    if(!empty($request)){
                        $arrResponse = ["status"=>true,"data"=>$request];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Datos no encontrados"];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strBuscar = replaceChar(strClean($_POST['buscar']));
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strCodigo = strClean($_POST['codigo']);
                    $strEstado = strtoupper(strClean($_POST['estado']));
                    $strTercero = strtolower(replaceChar(strClean($_POST['tercero'])));
                    $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                    $strPlaca = strtoupper(replaceChar(strClean($_POST['placa'])));
                    if($strTipo == "buscar"){
                        $request = $this->model->selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strBuscar,$strPlaca,$strTercero,$strCodigo,$strEstado);
                    }else if($strTipo == "terceros"){
                        $request = getPaginacionTerceros($intPaginas,$intPaginaNow, $strBuscar);
                    }else if($strTipo == "placas"){
                        $request = getPaginacionPlacas($intPaginas,$intPaginaNow, $strBuscar);
                    }else if($strTipo == "liquidacion"){
                        $request = $this->model->selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strBuscar,$strPlaca,$strTercero,$strCodigo,"S");
                    }
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function changeData(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intConsecutivo = intval($_POST['id']);
                    $request = $this->model->selectEdit($intConsecutivo)[0];
                    if(!empty($request)){
                        if(checkBlock($_SESSION['cedulausu'],$request['fecha'] )){
                            $request = $this->model->updateStatus($request['id_recaudo'],$request['id_comp'],$request['auto'],$_SESSION['cedulausu']);
                            if(is_array($request)){
                                $arrResponse = ["status"=>false,"msg"=>"No se anuló la liquidación: ".$request['msg']];
                            }else if($request !== "existe" && $request > 0){
                                insertAuditoria("trans_auditoria","trans_funciones_id",40,"Anular",$intConsecutivo,"Liquidacion ingresos internos","trans_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"La liquidación se anuló correctamente."];
                            }else if($request =="existe"){
                                $arrResponse = ["status"=>false,"msg"=>"Esta liquidación ya tiene un ingreso activo, debe anular primero el ingreso."];
                            }else{
                                $arrResponse = ["status"=>false,"msg"=>"La liquidación no se ha podido anular, intente de nuevo."];
                            }
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"No es posible anular, la fecha está bloqueada."];
                        }
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"No existe esta liquidación de ingreso."];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

    }
?>
