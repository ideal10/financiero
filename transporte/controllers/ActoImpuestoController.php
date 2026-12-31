<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../Librerias/core/Helpers.php';
    require_once '../models/ActoImpuestoModel.php';

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    class ActoImpuestoController extends ActoImpuestoModel{
        public function save(){
            if(!empty($_SESSION)){
                $arrImpuestos = json_decode($_POST['impuestos'],true);
                $arrAuto = json_decode($_POST['automotor'],true);
                $arrTotales = json_decode($_POST['totales'],true);
                if(empty($arrImpuestos) || empty($arrAuto)){
                    $arrResponse = ["status"=>false,"msg"=>"Error de datos."];
                }else{
                    $strFecha = date_format(date_create("now"),"Y-m-d");
                    $intVigencia = intval($_POST['vigencia']);
                    $strConcepto = ucfirst(strtolower(replaceChar(strClean($_POST['concepto']))));
                    $request = $this->insertData($intVigencia,$strFecha,$arrAuto,$strConcepto,$arrTotales['total']);
                    if($request > 0){
                        $requestDet = $this->insertDataDet($request,$intVigencia,$strFecha,$arrAuto,$arrImpuestos);
                        if($requestDet > 0){
                            insertAuditoria("trans_auditoria","trans_funciones_id",51,"Crear",$request,"Acto administrativo - impuesto vehicular","trans_funciones");
                            $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request];
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"No se pudo actualizar la cartera."];
                        }
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo."];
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
                    $arrResponse = ["status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("trans_acto_impuesto","id")];
                }else{
                    $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("trans_acto_impuesto","id")-1];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrResponse = [
                    "vigencias"=>$this->selectVigencias(),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strCodigo = strClean($_POST['codigo']);
                $strPlaca = strtoupper(replaceChar(strClean($_POST['placa'])));
                $strDocumento = strtoupper(replaceChar(strClean($_POST['documento'])));
                $request = $this->selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo,$strPlaca,$strDocumento);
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
                $request = $this->updateStatus($id);
                if($request == 1){
                    insertAuditoria("trans_auditoria","trans_funciones_id",51,"Anular",$id,"Acto administrativo - impuesto vehicular","trans_funciones");
                    $arrResponse = ["status"=>true];
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"No se ha podido anular, intente de nuevo."];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new ActoImpuestoController();
        if($_POST['action'] == "search"){
            $obj->getSearch();
        }else if($_POST['action']=="save"){
            $obj->save();
        }else if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action']=="edit"){
            $obj->getEdit();
        }else if($_POST['action']=="anular"){
            $obj->changeData();
        }

    }

?>
