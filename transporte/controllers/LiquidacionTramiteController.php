<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/LiquidacionTramiteModel.php';

    session_start();
    class LiquidacionTramiteController extends LiquidacionTramiteModel{

        public function save(){
            if(!empty($_SESSION)){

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
                }else if($strTipo == "ingresos"){
                    $request = getPaginacionIngresos($intPaginas,$intPaginaNow, $strBuscar,$strTipo);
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
        }
    }

?>
