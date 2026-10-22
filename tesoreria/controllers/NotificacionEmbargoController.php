<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/NotificacionEmbargoModel.php';

    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    class NotificacionEmbargoController extends NotificacionEmbargoModel{

        public function save(){
            if(!empty($_SESSION)){
                if(empty($_POST['concepto']) || empty($_POST['fecha']) || empty($_POST['documento']) || (!isset($_FILES['file']) && $_POST['consecutivo'] == 0 )){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $intConsecutivo = intval($_POST['consecutivo']);
                    $strConcepto = ucfirst(strtolower(replaceChar(strClean($_POST['concepto']))));
                    $strDocumento = strClean($_POST['documento']);
                    $strFecha = strClean($_POST['fecha']);
                    $strRuta = 'notificacion_'.searchConsec("teso_notificacion_embargo","id").'_'.$strDocumento."_".$strFecha.'.pdf';

                    $opcion="";
                    if($intConsecutivo == 0){
                        $opcion = 1;
                        $request = $this->insertData($strFecha,$strConcepto,$strDocumento,$strRuta);
                    }else{
                        if(isset($_FILES['file']) && !isset($_FILES['file']['tmp_name'])){ $strRuta = strClean($_POST['ruta']);}
                        $opcion = 2;
                        $request = $this->updateData($intConsecutivo,$strFecha,$strConcepto,$strDocumento,$strRuta);
                    }
                    if($request > 0){
                        if($opcion == 1){
                            insertAuditoria("teso_auditoria","teso_funciones_id",15,"Crear",$request,"Notificacion de embargo","teso_funciones");
                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                        }else{
                            insertAuditoria("teso_auditoria","teso_funciones_id",15,"Editar",$intConsecutivo,"Notificacion de embargo","teso_funciones");
                            $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                        }
                        if(isset($_FILES['file']) && isset($_FILES['file']['tmp_name'])){uploadFile($_FILES['file'],$strRuta);}
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.");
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
                    $arrResponse = array("status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("teso_notificacion_embargo","id"));
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("teso_notificacion_embargo","id")-1);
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
        $obj = new NotificacionEmbargoController();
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
