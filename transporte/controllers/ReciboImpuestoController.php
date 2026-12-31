<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../Librerias/core/Helpers.php';
    require_once '../models/ReciboImpuestoModel.php';

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    class ReciboImpuestoController extends ReciboImpuestoModel{

        public function getInitialDataCreate(){
            if(!empty($_SESSION)){
                $arrResponse = [
                    "cuentas_bancarias" => $this->getCuentasBancoTransito(),
                    "fecha_min" => getFechaBlock($_SESSION["cedulausu"])
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDataLiquidaciones() {
            if(!empty($_SESSION)){
                $txt_search = $_POST["txt_search"];
                $limite_pagina = $_POST["limite_pagina"];
                $pagina_actual = $_POST["pagina_actual"];
                $request = $this->getAllLiquidacionImpuestos($txt_search, $pagina_actual, $limite_pagina);
                $total_paginas = $request['total'];
                $startPage = max(1, $pagina_actual - floor(CANT_BTNS / 2));
                if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                    $startPage = max(1, $total_paginas - CANT_BTNS + 1);
                }
                $limitPages = min($startPage + CANT_BTNS, $total_paginas+1);
                $arrResponse = [
                    "liquidaciones" => $request["liquidaciones"],
                    "start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$total_paginas
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function saveCreate() {
            if(!empty($_SESSION)) {
                $strFecha = strClean($_POST["fecha"]);
                $strCuentaContable = strClean($_POST["cuenta_contable"]);
                $intValorTotal = intval($_POST["valor"]);
                $intIdLiquidacion = intval($_POST["liquidacion_id"]);
                $intConsecutivo = intval($_POST['consecutivo']);
                $arrLiquidacion = $this->selectLiquidacion($intIdLiquidacion);
                $intVigenciaActual = date_format(date_create("now"),"Y");
                $arrDetalle = $arrLiquidacion['detalle'];
                $total = count(is_countable($arrDetalle) ? $arrDetalle : (array) $arrDetalle);
                for ($i=0; $i < $total; $i++) {
                    $data = $arrDetalle[$i];
                    $intInteresMora = $data['interes_mora'];
                    $intDescuento = $data['impuesto_descuento'];
                    $intSancion = $data['sancion'];
                    $intVigencia = $data['vigencia'];
                    $arrIngresos = [$intVigencia == $intVigenciaActual ? 1 : 2,$intInteresMora > 0 ? 3 : 0,$intDescuento > 0 ? 4 : 0,$intSancion > 0 ? 5 : 0];
                    $arrDetalle[$i]['ingresos'] = $arrIngresos;
                }
                $arrLiquidacion['detalle'] = $arrDetalle;
                $data = [
                    "fecha" => $strFecha,
                    "liquidacion_id" => $intIdLiquidacion,
                    "medio_pago" => (string) $_POST["medio_pago"],
                    "cuenta_bancaria" => (string) $_POST["cuenta_bancaria"],
                    "cuenta_contable" => $strCuentaContable,
                    "valor_recaudo" => $intValorTotal,
                    "detalle" => (string) $_POST["detalle"],
                    "estado" => "S"
                ];
                if($intConsecutivo == 0){
                    // The collection is kept only when its voucher is written.
                    $this->beginTransaction();
                    $request = $this->insertRecaudo($data);
                    if ($request > 0) {
                        $strConcepto = "Recaudo de impuesto vehicular placa ".$arrLiquidacion['placa'];
                        $requestComp = setComprobanteCab($request,$strFecha,$strConcepto,$intValorTotal,88);
                        if($requestComp > 0){
                            $strVigencia = explode("-",$strFecha)[0];
                            $requestDet = $this->insertComprobanteDet($request,$arrLiquidacion,$strVigencia,$strCuentaContable,$intValorTotal);
                            $arrGuardado = $requestDet > 0 ? guardarComprobante(88,$request) : ["status"=>false,"msg"=>""];
                            if($arrGuardado['status']){
                                $this->commit();
                                $arrResponse = ["status" => true,"msg" => "Recaudo impuesto guardado con código $request","id" => $request];
                            }else{
                                $this->rollback();
                                $arrResponse = ["status"=>false,"msg"=>$requestDet > 0 ? "No se guardó el recaudo: ".$arrGuardado['msg'] : "Error al guardar vigencias."];
                            }
                        }else{
                            $this->rollback();
                            $arrResponse = ["status"=>false,"msg"=>"Error en la cabecera del comprobante"];
                        }
                    }else {
                        $this->rollback();
                        $arrResponse = [
                            "status" => false,
                            "msg" => "Error en guardado de recaudo impuesto"
                        ];
                    }
                }else{
                    $strConcepto = "Recaudo de impuesto vehicular placa ".$arrLiquidacion['placa'];
                    $requestComp = setComprobanteCab($intConsecutivo,$strFecha,$strConcepto,$intValorTotal,88,1,true);
                    if($requestComp > 0){
                        $strVigencia = explode("-",$strFecha)[0];
                        $requestDet = $this->insertComprobanteDet($intConsecutivo,$arrLiquidacion,$strVigencia,$strCuentaContable,$intValorTotal);
                        $arrGuardado = $requestDet > 0 ? guardarComprobante(88,$intConsecutivo) : ["status"=>false,"msg"=>""];
                        if($requestDet > 0 && !$arrGuardado['status']){
                            $arrResponse = ["status"=>false,"msg"=>"No se reflejó el recaudo: ".$arrGuardado['msg']];
                        }else if($requestDet > 0){
                            insertAuditoria("trans_auditoria","trans_funciones_id",41,"Reflejar",$intConsecutivo,"Recaudo impuesto","trans_funciones");
                            $arrResponse = ["status"=>true,"msg"=>"Datos reflejados correctamente.","id"=>$intConsecutivo];
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"Error al reflejar detalle."];
                        }
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Error en la cabecera del comprobante"];
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }
        public function reflejarMasivo(){
            if(!empty($_SESSION)) {
                $request = $this->getAllRecaudos("", 1, 1)['full_data'];
                foreach ($request as $data) {
                    if($data['estado'] =="S"){
                        $strFecha = $data['fecha'];
                        $strCuentaContable = $data['cuenta_contable'];
                        $intValorTotal = $data['valor_recaudo'];
                        $intIdLiquidacion = $data['liquidacion_id'];
                        $intConsecutivo = $data['id'];
                        $arrLiquidacion = $this->selectLiquidacion($intIdLiquidacion);
                        $intVigenciaActual = date_format(date_create("now"),"Y");
                        $arrDetalle = $arrLiquidacion['detalle'];
                        $total = count(is_countable($arrDetalle) ? $arrDetalle : (array) $arrDetalle);
                        for ($i=0; $i < $total; $i++) {
                            $data = $arrDetalle[$i];
                            $intInteresMora = $data['interes_mora'];
                            $intDescuento = $data['impuesto_descuento'];
                            $intSancion = $data['sancion'];
                            $intVigencia = $data['vigencia'];
                            $arrIngresos = [$intVigencia == $intVigenciaActual ? 1 : 2,$intInteresMora > 0 ? 3 : 0,$intDescuento > 0 ? 4 : 0,$intSancion > 0 ? 5 : 0];
                            $arrDetalle[$i]['ingresos'] = $arrIngresos;
                        }
                        $arrLiquidacion['detalle'] = $arrDetalle;
                        $strConcepto = "Recaudo de impuesto vehicular placa ".$arrLiquidacion['placa'];
                        $requestComp = setComprobanteCab($intConsecutivo,$strFecha,$strConcepto,$intValorTotal,88,1,true);
                        if($requestComp > 0){
                            $strVigencia = explode("-",$strFecha)[0];
                            $requestDet = $this->insertComprobanteDet($intConsecutivo,$arrLiquidacion,$strVigencia,$strCuentaContable,$intValorTotal);
                            $arrGuardado = $requestDet > 0 ? guardarComprobante(88,$intConsecutivo) : ["status"=>false,"msg"=>""];
                            if($requestDet > 0 && !$arrGuardado['status']){
                                $arrResponse = ["status"=>false,"msg"=>"No se reflejó el recaudo No. ".$intConsecutivo.": ".$arrGuardado['msg']];
                                break;
                            }else if($requestDet > 0){
                                insertAuditoria("trans_auditoria","trans_funciones_id",41,"Reflejar",$intConsecutivo,"Recaudo impuesto","trans_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos reflejados correctamente."];
                            }else{
                                $arrResponse = ["status"=>false,"msg"=>"Error al reflejar detalle."];
                                break;
                            }
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"Error al reflejar el recaudo No. ".$intConsecutivo];
                            break;
                        }
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getInitialDataSearch() {
            if(!empty($_SESSION)){
                $txt_search = $_POST["txt_search"];
                $limite_pagina = $_POST["limite_pagina"];
                $pagina_actual = $_POST["pagina_actual"];
                $request = $this->getAllRecaudos($txt_search, $pagina_actual, $limite_pagina);
                $total_paginas = $request['total'];
                $startPage = max(1, $pagina_actual - floor(CANT_BTNS / 2));
                if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                    $startPage = max(1, $total_paginas - CANT_BTNS + 1);
                }
                $limitPages = min($startPage + CANT_BTNS, $total_paginas+1);
                $arrResponse = [
                    "recaudos" => $request["recaudos"],
                    "start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$total_paginas,
                    "fecha_min" => getFechaBlock($_SESSION["cedulausu"])
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function anulaRecaudo() {
            if(!empty($_SESSION)){
                $id = $_POST["id"];
                $request = $this->selectEdit($id);
                $arrAnulado = checkBlock($_SESSION['cedulausu'],$request['fecha']) ? anularComprobante(88,intval($id)) : null;
                if($arrAnulado !== null && !$arrAnulado['status']){
                    $arrResponse = ["status"=>false,"msg"=>$arrAnulado['msg']];
                }else if($arrAnulado !== null){
                    $request = $this->anularRecaudo($id);
                    if ($request > 0) {
                        $arrResponse = [
                            "status" => true,
                            "msg" => "Recaudo $id anulado con exito",
                        ];
                    } else {
                        $arrResponse = [
                            "status" => false,
                            "msg" => "Error en anular"
                        ];
                    }
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"Usuario, esta fecha se encuentra bloqueda."];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getInitialDataEdit() {
            if(!empty($_SESSION)){
                $intId = intval($_POST['id']);
                $request = $this->selectEdit($intId);
                if(!empty($request)){
                    $arrResponse = ["status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("trans_recaudo_impuesto","id")];
                }else{
                    $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("trans_recaudo_impuesto","id")-1];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new ReciboImpuestoController();
        if($_POST['action'] == "getDataCreate"){
            $obj->getInitialDataCreate();
        } else if ($_POST["action"] == "getDataSearch") {
            $obj->getInitialDataSearch();
        } else if ($_POST["action"] == "getDataEdit") {
            $obj->getInitialDataEdit();
        } else if ($_POST["action"] == "getDataLiquidaciones") {
            $obj->getDataLiquidaciones();
        } else if ($_POST["action"] == "save") {
            $obj->saveCreate();
        } else if ($_POST["action"] == "anulaRecaudo") {
            $obj->anulaRecaudo();
        } else if($_POST['action']=="reflejar"){
            $obj->reflejarMasivo();
        }
    }

?>
