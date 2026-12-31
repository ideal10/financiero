<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../Librerias/core/Helpers.php';
    require_once '../models/PazSalvoImpuestoModel.php';

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    class PazSalvoImpuestoController extends PazSalvoImpuestoModel{
        public function save(){
            if(!empty($_SESSION)){
                $arrImpuestos = json_decode($_POST['impuestos'],true);
                $arrAuto = json_decode($_POST['automotor'],true);
                if(!empty($arrImpuestos)){
                    $arrResponse = ["status"=>false,"msg"=>"La placa no está al día con los impuestos."];
                }else if(empty($arrAuto)){
                    $arrResponse = ["status"=>false,"msg"=>"Error de datos."];
                }else{
                    $strFecha = date_format(date_create("now"),"Y-m-d");
                    $request = $this->insertData($strFecha,$arrAuto);
                    if($request > 0){
                        insertAuditoria("trans_auditoria","trans_funciones_id",50,"Crear",$request,"Paz y salvo impuesto vehicular","trans_funciones");
                        $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo."];
                    }
                }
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
    }

    if($_POST){
        $obj = new PazSalvoImpuestoController();
        if($_POST['action'] == "search"){
            $obj->getSearch();
        }else if($_POST['action']=="save"){
            $obj->save();
        }

    }

?>
