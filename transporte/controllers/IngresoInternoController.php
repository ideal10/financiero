<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../Librerias/core/Helpers.php';
    require_once '../models/IngresoInternoModel.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    class IngresoInternoController extends IngresoInternoModel{
        public function initialData(){
            if(!empty($_SESSION)){
                $arrResponse = [
                    "liquidaciones"=>$this->selectLiquidaciones(),
                    "ingresos_reversar"=>$this->selectIngresosReversar(),
                    "cuentas"=>$this->getCuentasBancoTransito(),
                    "mediosDePago" => getMediosDePago()
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function save(){
            if(!empty($_SESSION)){
                if($_POST){
                    $strTipoRecaudo = strClean($_POST['tipo']);
                    $strFecha = strClean($_POST['fecha']);
                    $arrData = json_decode($_POST['data'],true);
                    $arrBanco = json_decode($_POST['cuenta'],true);
                    $strMov = strClean($_POST['mov']);
                    $isSsf = $_POST['is_ssf'] == "true" ? 1 : 2;

                    if($strMov == "101"){
                        if(checkBlock($_SESSION['cedulausu'],$_POST['fecha'])){
                            if(!empty($arrData)){
                                $flag = true;
                                if($strTipoRecaudo == "banco"){
                                    if(empty($arrBanco)){
                                        $flag = false;
                                        $arrResponse = ["status"=>false,"msg"=>"Error en cuenta bancaria"];
                                    }
                                }
                                if($flag){
                                    $intId = searchConsec("trans_sin_recibos_cab","id_recibos");
                                    $request = $this->selectIngresoRecaudo($arrData['id_recaudo'],"S","101");
                                    if(empty($request)){
                                        // The income is kept only when its voucher is written. The voucher takes
                                        // the income's own number, the one its lines always used.
                                        $this->beginTransaction();
                                        $requestRecibo = $this->insertReciboCab(0,$strFecha,$arrData['valortotal'],$strTipoRecaudo,$arrData['id_recaudo'],$arrBanco,$intId, $isSsf);
                                        $request = $requestRecibo > 0 ? $this->insertComprobanteCab($strFecha,$arrData['concepto'],$arrData['valortotal'],$requestRecibo) : 0;
                                        if($request > 0){
                                            $requestDet = $this->insertReciboDet($requestRecibo,$arrData['tercero'],$strFecha,$arrData['det'],$arrBanco,$strTipoRecaudo, $isSsf);
                                            $arrGuardado = is_numeric($requestDet) && $requestDet > 0 ? $this->saveComprobanteIngreso($requestRecibo,$_SESSION['cedulausu']) : ["status"=>false,"msg"=>""];
                                            if(!$arrGuardado['status']){
                                                $this->rollBack();
                                                \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget(new \Modules\Contabilidad\Comprobante\ComprobanteKey(85, $requestRecibo));
                                            }
                                            if($arrGuardado['status']){
                                                $this->updateRecaudo($arrData['codigo']);
                                                $this->commit();
                                                $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$intId];
                                            }else if(is_numeric($requestDet) && $requestDet > 0){
                                                $arrResponse = ["status"=>false,"msg"=>"No se guardó el ingreso: ".$arrGuardado['msg']];
                                            }else if($requestDet == "comp"){
                                                $arrResponse = ["status"=>false,"msg"=>"Error en detalle de comprobante, inténtelo de nuevo."];
                                            }else if($requestDet == "ptto"){
                                                $arrResponse = ["status"=>false,"msg"=>"Error en presupuesto, inténtelo de nuevo."];
                                            }else if($requestDet == "det"){
                                                $arrResponse = ["status"=>false,"msg"=>"Error en detalle de recibo, inténtelo de nuevo."];
                                            }
                                        }else{
                                            $this->rollBack();
                                            $arrResponse = ["status"=>false,"msg"=>"Error en cabecera de recibo, inténtelo de nuevo."];
                                        }
                                    }else{
                                        $arrResponse = ["status"=>false,"msg"=>"Este ingreso ya se ha guardado, intente con otro."];
                                    }
                                }
                            } else{
                                $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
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
                                $strConceptoRev = strtoupper(strClean($_POST['concepto_rev']));
                                $intId = floatval($_POST['id_rev']);
                                $request = $this->selectIngreso($intId);
                                if(!empty($request)){
                                    $requestValid = $this->selectIngresoRecaudo($request['recibo']['cab']['id_recaudo'],"R","101",$intId);
                                    if(empty($requestValid)){
                                        $requestRev = $this->insertReversar($intId,$strFechaRev,$strConceptoRev,$request,$_SESSION['cedulausu']);
                                        if(is_array($requestRev)){
                                            $arrResponse = ["status"=>false,"msg"=>"No se reversó el ingreso: ".$requestRev['msg']];
                                        }else if(is_numeric($requestRev) && $requestRev > 0){
                                            $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente","id"=>$intId];
                                        }else if($requestRev == "recibo_cab"){
                                            $arrResponse = ["status"=>false,"msg"=>"Error al actualizar cabecera del recibo"];
                                        }else if($requestRev == "recaudo"){
                                            $arrResponse = ["status"=>false,"msg"=>"Error al actualizar recaudo"];
                                        }else if($requestRev == "ptto"){
                                            $arrResponse = ["status"=>false,"msg"=>"Error al eliminar presupuesto"];
                                        }else if($requestRev == "recibo"){
                                            $arrResponse = ["status"=>false,"msg"=>"Error al guardar ingreso reversado"];
                                        }else if($requestRev == "comp_det"){
                                            $arrResponse = ["status"=>false,"msg"=>"Error al guardar detalle de comprobante de ingreso reversado"];
                                        }else if($requestRev == "comp"){
                                            $arrResponse = ["status"=>false,"msg"=>"Error al guardar cabecera de comprobante de ingreso reversado"];
                                        }
                                    }else{
                                        $arrResponse = ["status"=>false,"msg"=>"Este ingreso ya se ha reversado, intente con otro."];
                                    }
                                }else{
                                    $arrResponse = ["status"=>false,"msg"=>"El ingreso no existe!"];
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
        public function reflect(){
            if(!empty($_SESSION)){
                if($_POST){
                    $strTipoRecaudo = strClean($_POST['tipo']);
                    $strFecha = strClean($_POST['fecha']);
                    $arrData = json_decode($_POST['data'],true);
                    $arrBanco = json_decode($_POST['cuenta'],true);
                    $strMov = strClean($_POST['mov']);
                    $isSsf = $_POST['is_ssf'] == "true" ? 1 : 2;

                    if($strMov == "101"){
                        if(checkBlock($_SESSION['cedulausu'],$_POST['fecha'])){
                            if(!empty($arrData)){
                                $flag = true;
                                if($strTipoRecaudo == "banco"){
                                    if(empty($arrBanco)){
                                        $flag = false;
                                        $arrResponse = ["status"=>false,"msg"=>"Error en cuenta bancaria"];
                                    }
                                }
                                if($flag){
                                    $intId = $_POST['id_recibo'];
                                    // The budget lines and the voucher are reflected together or not at all.
                                    $this->beginTransaction();
                                    $requestDet = $this->insertReflect($intId,$arrData['tercero'],$strFecha,$arrData['det'],$arrBanco,$strTipoRecaudo, $isSsf,$_SESSION['cedulausu']);
                                    if(is_numeric($requestDet) && $requestDet > 0){
                                        $this->commit();
                                    }else{
                                        $this->rollBack();
                                    }
                                    if(is_array($requestDet)){
                                        $arrResponse = ["status"=>false,"msg"=>"No se reflejó el ingreso: ".$requestDet['msg']];
                                    }else if(is_numeric($requestDet) && $requestDet > 0){
                                        //$this->updateRecaudo($arrData['codigo']);
                                        $arrResponse = ["status"=>true,"msg"=>"Datos reflejados correctamente.","id"=>$intId];
                                    }else if($requestDet == "comp"){
                                        $arrResponse = ["status"=>false,"msg"=>"Error en detalle de comprobante, inténtelo de nuevo."];
                                    }else if($requestDet == "ptto"){
                                        $arrResponse = ["status"=>false,"msg"=>"Error en presupuesto, inténtelo de nuevo."];
                                    }else if($requestDet == "det"){
                                        $arrResponse = ["status"=>false,"msg"=>"Error en detalle de recibo, inténtelo de nuevo."];
                                    }
                                    
                                }
                            } else{
                                $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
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
                    $request = $this->selectEdit($intId);
                    if(!empty($request)){
                        $arrData['recibo'] = array_first(is_array($request) ? array_filter($request,fn($e) => $e['tipo_mov'] == 101) : []);
                        if(count(is_countable($request) ? $request : (array) $request) > 1){
                            $arrData['reversado'] = array_first(is_array($request) ? array_filter($request,fn($e) => $e['tipo_mov'] == 301) : []);
                        }
                        $arrResponse = ["status"=>true,"data"=>$arrData,"consecutivos"=>getConsecutivos(" trans_sin_recibos_cab","id_recibos"),"cuentas"=>getCuentasBancos(),"mediosDePago" => getMediosDePago()];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>searchConsec(" trans_sin_recibos_cab ","id_recibos")-1];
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
                    $arrResponse = ["data"=>$arrData,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPaginas];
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
                        $request = $this->updateStatus($request['id_recibos'],$request['id_comp'],$request['id_recaudo'],$_SESSION['cedulausu']);
                        if(is_array($request)){
                            $arrResponse = ["status"=>false,"msg"=>"No se anuló el ingreso: ".$request['msg']];
                        }else if($request>0){
                            insertAuditoria("trans_auditoria","trans_funciones_id",45,"Anular",$intConsecutivo,"Ingresos internos","trans_funciones");
                            $arrResponse = ["status"=>true,"msg"=>"El ingreso se anuló correctamente."];
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"El ingreso no se ha podido anular, intente de nuevo."];
                        }
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"No es posible anular, la fecha está bloqueada."];
                    }
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"No existe el ingreso."];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new IngresoInternoController();
        if($_POST['action'] == "get"){
            $obj->initialData();
        }else if($_POST['action']=="save"){
            $obj->save();
        }else if($_POST['action']=="edit"){
            $obj->getEdit();
        }else if($_POST['action']=="reflect"){
            $obj->reflect();
        }else if($_POST['action']=="gen"){
            $obj->getSearch();
        }else if($_POST['action']=="anular"){
            $obj->changeData();
        }
    }

?>
