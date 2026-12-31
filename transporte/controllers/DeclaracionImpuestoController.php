<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../Librerias/core/Helpers.php';
    require_once '../models/DeclaracionImpuestoModel.php';

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    class DeclaracionImpuestoController extends DeclaracionImpuestoModel{
        public function getData(){
            if(!empty($_SESSION)){
                $arrResponse = [
                    "vigencias"=>$this->selectVigencias(),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function save(){
            if(!empty($_SESSION)){
                $arrImpuestos = json_decode($_POST['impuestos'],true);
                $arrAuto = json_decode($_POST['automotor'],true);
                $arrTotales = json_decode($_POST['totales'],true);
                if(empty($arrImpuestos)){
                    $arrResponse = ["status"=>false,"msg"=>"Error de datos."];
                }else{
                    $strFecha = strClean($_POST['fecha']);
                    $strConcepto = "Liquidacion de impuesto vehicular placa ".$arrAuto['placa'];
                    $intConsecutivo = intval($_POST['consecutivo']);
                    if($intConsecutivo == 0){
                        // The declaration is kept only when its voucher is written.
                        $this->beginTransaction();
                        $request = $this->insertData($strFecha,$arrAuto,$arrTotales);
                        if($request > 0){
                            $requestComp = setComprobanteCab($request,$strFecha,$strConcepto,$arrTotales['total'],87);
                            if($requestComp > 0){
                                $strVigencia = explode("-",$strFecha)[0];
                                $requestDet = $this->insertDet($request,$arrImpuestos,$arrAuto,$strVigencia);
                                $arrGuardado = $requestDet > 0 ? guardarComprobante(87,$request) : ["status"=>false,"msg"=>""];
                                if($arrGuardado['status']){
                                    $this->commit();
                                    insertAuditoria("trans_auditoria","trans_funciones_id",41,"Crear",$request,"Impuesto vehicular","trans_funciones");
                                    $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request];
                                }else{
                                    $this->rollback();
                                    $arrResponse = ["status"=>false,"msg"=>$requestDet > 0 ? "No se guardó la declaración: ".$arrGuardado['msg'] : "Error al guardar vigencias."];
                                }
                            }else{
                                $this->rollback();
                                $arrResponse = ["status"=>false,"msg"=>"Error en la cabecera del comprobante"];
                            }
                        }else{
                            $this->rollback();
                            $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo."];
                        }
                    }else{
                        $requestComp = setComprobanteCab($intConsecutivo,$strFecha,$strConcepto,$arrTotales['total'],87,1,true);
                        if($requestComp > 0){
                            $strVigencia = explode("-",$strFecha)[0];
                            $requestDet = $this->insertComprobanteDet($intConsecutivo,$arrImpuestos,$arrAuto,$strVigencia);
                            $arrGuardado = $requestDet > 0 ? guardarComprobante(87,$intConsecutivo) : ["status"=>false,"msg"=>""];
                            if($requestDet > 0 && !$arrGuardado['status']){
                                $arrResponse = ["status"=>false,"msg"=>"No se reflejó la declaración: ".$arrGuardado['msg']];
                            }else if($requestDet > 0){
                                insertAuditoria("trans_auditoria","trans_funciones_id",41,"Reflejar",$intConsecutivo,"Impuesto vehicular","trans_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos reflejados correctamente.","id"=>$intConsecutivo];
                            }else{
                                $arrResponse = ["status"=>false,"msg"=>"Error al guardar vigencias."];
                            }
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"Error en la cabecera del comprobante"];
                        }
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
                    $intVigenciaActual = date_format(date_create("now"),"Y");
                    $arrDetalle = $request['detalle'];
                    $total = count(is_countable($arrDetalle) ? $arrDetalle : (array) $arrDetalle);
                    for ($i=0; $i < $total; $i++) {
                        $data = $arrDetalle[$i];
                        $intInteresMora = $data['interes_mora'];
                        $intDescuento = $data['impuesto_descuento'];
                        $intSancion = $data['sancion'];
                        $intVigencia = $data['vigencia'];
                        $arrIngresos = [$intVigencia == $intVigenciaActual ? 1 : 2,$intInteresMora > 0 ? 3 : 0,$intDescuento > 0 ? 4 : 0,$intSancion > 0 ? 5 : 0];
                        $arrDetalle[$i]['ingresos'] = $arrIngresos;
                        $arrDetalle[$i]['selected'] = true;
                    }
                    $request['detalle'] = $arrDetalle;
                    $arrResponse = ["status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("trans_impuesto_cab","id")];
                }else{
                    $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("trans_impuesto_cab","id")-1];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                $strBuscar = strtolower(replaceChar(strClean($_POST['buscar'])));
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strCodigo = strClean($_POST['codigo']);
                $strPlaca = strtoupper(replaceChar(strClean($_POST['placa'])));
                $strDocumento = strtoupper(replaceChar(strClean($_POST['documento'])));
                if($strTipo=="placas"){
                    $request = $this->selectPlacas($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipo=="buscar"){
                    $request = $this->selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo,$strPlaca,$strDocumento);
                }
                $arrData = $request['data'];
                $totalPaginas = $request['total'];
                $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
                if ($startPage + CANT_BTNS - 1 > $totalPaginas) {
                    $startPage = max(1, $totalPaginas - CANT_BTNS + 1);
                }
                $limitPages = min($startPage + CANT_BTNS, $totalPaginas+1);
                $arrResponse = ["data"=>$arrData,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPaginas];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function changeData(){
            if(!empty($_SESSION)){
                $id = intval($_POST['id']);
                $request = $this->selectEdit($id);
                $arrAnulado = checkBlock($_SESSION['cedulausu'],$request['fecha']) ? anularComprobante(87,$id) : null;
                if($arrAnulado !== null && !$arrAnulado['status']){
                    $arrResponse = ["status"=>false,"msg"=>$arrAnulado['msg']];
                }else if($arrAnulado !== null){
                    $request = $this->updateStatus($id);
                    if($request == 1){
                        insertAuditoria("trans_auditoria","trans_funciones_id",41,"Anular",$id,"Impuesto vehicular","trans_funciones");
                        $arrResponse = ["status"=>true];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Error"];
                    }
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"Usuario, esta fecha se encuentra bloqueda."];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getImpuesto(){
            if(!empty($_SESSION)){
                $arrBaseVigencias = $this->selectVigencias();
                $arrSalarioVigencias = $this->selectSalarioVigencias();
                $intVigenciaSalarioMinima = $arrSalarioVigencias[count(is_countable($arrSalarioVigencias) ? $arrSalarioVigencias : (array) $arrSalarioVigencias)-1]['vigencia'];
                $intVigenciaMinima = $arrBaseVigencias[count(is_countable($arrBaseVigencias) ? $arrBaseVigencias : (array) $arrBaseVigencias)-1]['nombre'];
                $objFechaActual = new DateTime("now");
                $intVigenciaActual = date_format($objFechaActual,"Y");
                $intMesActual = date_format($objFechaActual,"n");
                $arrData = json_decode($_POST['data'],true);
                $request = $this->selectPlaca($arrData['placa']);
                $strFecha = strClean($_POST['fecha']);
                $objFechaPago = new DateTime(strClean($strFecha));
                $intAvaluoActual = 0;
                if(!empty($request)){
                    if($request['fecha_tramite'] != "" ){
                        $objFechaTramite = new DateTime($request['fecha_tramite']);
                        $intDiasMora = $objFechaTramite->diff($objFechaPago)->days;
                        $intVigenciaTramite = date_format(new DateTime($request['fecha_tramite']),"Y");
                        $arrVigencias = [];
                        for ($i=$intVigenciaTramite; $i <= $intVigenciaActual; $i++) {
                            array_unshift($arrVigencias,$i);
                        }
                        $arrCartera = $this->selectCartera($request['placa']);
                        $arrImpuestos = [];
                        foreach ($arrVigencias as $det) {
                            $intVigencia = $det;
                            $objFechaMora = new DateTime(($intVigencia+1)."-01-01");
                            if(!in_array($intVigencia,$arrCartera)){
                                $intAvaluo = $this->selectAvaluo($arrData['clase_id'],$arrData['marca_id'],$arrData['linea_id'],$arrData['modelo'],$arrData['cilindraje_id'],$intVigencia,$request['avaluo'],$intVigenciaMinima,$intAvaluoActual,$arrData['cilindraje'],$arrData['tipo_id']);
                                $intAvaluo = $arrData['antiguo'] == "S" ? $intAvaluo/2 : $intAvaluo;
                                $intAvaluo = $arrData['blindaje'] == "S" ? $intAvaluo*1.10 : $intAvaluo;;
                                $intAvaluo = round($intAvaluo);
                                $intTarifa = $this->selectTarifa($arrData['tipo_id'],$intAvaluo);
                                $intDescuento = 0;
                                $intImpuesto = round($intAvaluo*($intTarifa/100));
                                $intDiasImpuesto = 1;

                                $intImpuestoDesc = 0;
                                $intSancion = 0;

                                $intSemaforizacion = 0;
                                $intDiasMora = 0;
                                $intInteresMora = 0;

                                //Calculo impuesto vigencia de matrícula
                                if($intVigenciaTramite == $intVigencia){
                                    $diff = $objFechaTramite->diff(new DateTime($intVigencia."-12-31"));
                                    $intDiasImpuesto = $diff->days;
                                    $intImpuesto = round($intImpuesto/365);
                                    $intImpuesto = $intImpuesto*$intDiasImpuesto;
                                }
                                //Calculo de sancion
                                if($intVigenciaActual != $intVigencia){
                                    $intDiasMora = $objFechaMora->diff($objFechaPago)->days;
                                    $intInteresMora = $this->selectInteres($intMesActual,$intVigenciaActual,$intDiasMora,$intImpuesto);
                                    //Se comenta sanción a petición de vichada por estatuto
                                    //$intSancion = $this->selectSancion($intVigencia+1,$intImpuesto,$intVigenciaSalarioMinima);
                                }
                                //Calculo impuesto actual
                                if($intVigenciaActual == $intVigencia){
                                    $intAvaluoActual = $intAvaluo;
                                    $intDescuento = $this->selectDescuento($strFecha);
                                    $intImpuestoDesc = round($intImpuesto*$intDescuento);
                                }

                                $intTotal = $intInteresMora+$intSancion+$intImpuesto-$intImpuestoDesc;
                                $arrIngresos = [$intVigencia == $intVigenciaActual ? 1 : 2,$intInteresMora > 0 ? 3 : 0,$intDescuento > 0 ? 4 : 0,$intSancion > 0 ? 5 : 0];
                                $data = [
                                    "vigencia"=>$intVigencia,
                                    "ingresos"=>$arrIngresos,
                                    "avaluo"=>$intAvaluo,
                                    "tarifa"=>$intTarifa,
                                    "sancion"=>$intSancion,
                                    "descuento"=>$intDescuento,
                                    "impuesto"=>$intImpuesto,
                                    "impuesto_descuento"=>$intImpuestoDesc,
                                    "semaforizacion"=>$intSemaforizacion,
                                    "interes_mora"=>$intInteresMora,
                                    "dias_mora"=>$intDiasMora,
                                    "total"=>$intTotal,
                                    "selected"=>1
                                ];
                                array_push($arrImpuestos,$data);
                            }
                        }
                        $arrResponse = ["status"=>true,"data"=>$arrImpuestos];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"La fecha de matrícula es incorrecta."];
                    }
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"La placa no existe, inténte de nuevo."];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function reflejarMasivo(){
            if(!empty($_SESSION)) {
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strCodigo = strClean($_POST['codigo']);
                $strPlaca = strtoupper(replaceChar(strClean($_POST['placa'])));
                $strDocumento = strtoupper(replaceChar(strClean($_POST['documento'])));
                $request = $this->selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo,$strPlaca,$strDocumento)['full_data'];
                foreach ($request as $data) {
                    if($data['estado'] =="S" || $data['estado'] =="P" ){
                        $strFecha = $data['fecha'];
                        $strConcepto = "Liquidacion de impuesto vehicular placa ".$data['placa'];
                        $intConsecutivo = $data['id'];
                        $intVigenciaActual = date_format(date_create("now"),"Y");
                        $arrDetalle = $data['detalle'];
                        $total = count(is_countable($arrDetalle) ? $arrDetalle : (array) $arrDetalle);
                        for ($i=0; $i < $total; $i++) {
                            $det = $arrDetalle[$i];
                            $intInteresMora = $det['interes_mora'];
                            $intDescuento = $det['impuesto_descuento'];
                            $intSancion = $det['sancion'];
                            $intVigencia = $det['vigencia'];
                            $arrIngresos = [$intVigencia == $intVigenciaActual ? 1 : 2,$intInteresMora > 0 ? 3 : 0,$intDescuento > 0 ? 4 : 0,$intSancion > 0 ? 5 : 0];
                            $arrDetalle[$i]['ingresos'] = $arrIngresos;
                        }
                        $requestComp = setComprobanteCab($intConsecutivo,$strFecha,$strConcepto,$data['total'],87,1,true);
                        if($requestComp > 0){
                            $strVigencia = explode("-",$strFecha)[0];
                            $requestDet = $this->insertComprobanteDet($intConsecutivo,$arrDetalle,$data,$strVigencia);
                            $arrGuardado = $requestDet > 0 ? guardarComprobante(87,$intConsecutivo) : ["status"=>false,"msg"=>""];
                            if($requestDet > 0 && !$arrGuardado['status']){
                                $arrResponse = ["status"=>false,"msg"=>"No se reflejó la declaración No. ".$intConsecutivo.": ".$arrGuardado['msg']];
                                break;
                            }else if($requestDet > 0){
                                insertAuditoria("trans_auditoria","trans_funciones_id",41,"Reflejar",$intConsecutivo,"Impuesto vehicular","trans_funciones");
                                $arrResponse = ["status"=>true,"msg"=>"Datos reflejados correctamente."];
                            }else{
                                $arrResponse = ["status"=>false,"msg"=>"Error al reflejar detalle."];
                                break;
                            }
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"Error al reflejar la declaración No. ".$intConsecutivo];
                            break;
                        }
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new DeclaracionImpuestoController();
        if($_POST['action'] == "get"){
            $obj->getData();
        }else if($_POST['action'] == "search"){
            $obj->getSearch();
        }else if($_POST['action']=="save"){
            $obj->save();
        }else if($_POST['action']=="edit"){
            $obj->getEdit();
        }else if($_POST['action']=="anular"){
            $obj->changeData();
        }else if($_POST['action']=="impuesto"){
            $obj->getImpuesto();
        }else if($_POST['action']=="reflejar"){
            $obj->reflejarMasivo();
        }

    }

?>
