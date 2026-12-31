<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
/**
 * RETIRED: the backend of an unfinished Vue search that nothing linked to,
 * replaced by Modules\Tesoreria\RecaudoPorClasificar (see docs/es/tesoreria/recaudo-por-clasificar.md). It built its SQL from the
 * request, so it answers nothing; the code below is kept only as a record.
 */
http_response_code(410);
exit;
?>
<?php
 require_once '../../../Librerias/core/Helpers.php';
 require_once '../models/RecaudoSinIdentificarModel.php';

 if (session_status() === PHP_SESSION_NONE) {
     session_start();
 }

 class RecaudoSinIdentificarController extends RecaudoSinIdentificarModel {
    
    public function getSearch(){
        if(!empty($_SESSION)){
            if($_POST){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $Search = strClean($_POST['buscar']);
                $Id = strClean($_POST['Id']);
                $intOrden = strClean($_POST['Orden']);
                $intOrden=str_replace('.','', strval($intOrden));  
                filter_var($intOrden,FILTER_SANITIZE_STRING) ? floatval($intOrden) : $intOrden;
                $limite_pagina = $_POST["limite_pagina"];
                $pagina_actual = $_POST["pagina_actual"];
                $estado_actual = $_POST["estado_actual"];
                
                $request = $this->selectSearch($limite_pagina, $pagina_actual, $strFechaInicial,$strFechaFinal,$Search,$Id, $estado_actual,$intOrden);
                
                $arrData = $request['data'];
                $arrFullData = $request['full_data'];
                $total_paginas = $request['valortotal'];
                $startPage = max(1, $pagina_actual - floor(CANT_BTNS / 2));

                if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                    $startPage = max(1, $total_paginas - CANT_BTNS + 1);
                }

                $limitPages = min($startPage + CANT_BTNS, $total_paginas+1);

                $arrResponse = ["data" => $arrData,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$total_paginas,"full_data" =>$arrFullData];

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);

            }
        }
        die();
    }

    public function changeData(){
        if(!empty($_SESSION)){
            $id = intval($_POST['id']);
            $request = $this ->selectEdit($id);

                if(!empty($request)){
                    if(checkBlock($_SESSION['cedulausu'], $request['fecha'])){
                        // The document stays active when its voucher is not annulled.
                        $this->beginTransaction();
                        $request = $this->updateStatus($id);
                        $arrAnulado = $request == 1 ? $this->anularComprobanteCab($id, (string) $_SESSION['cedulausu']) : null;
                        if($arrAnulado !== null && !$arrAnulado['status']){
                            $this->rollBack();
                            $arrResponse = ["status"=>false, "msg"=>$arrAnulado['msg']];
                        }else if($request == 1){
                            $this->commit();
                            insertAuditoria("teso_auditoria","teso_funciones_id",41,"Anular",$id,"Pago Terceros","teso_funciones");
                            $arrResponse = ["status"=>true,"msg"=>"Se anulo correctamente"];
                        }else{
                            $this->rollBack();
                            $arrResponse = ["status"=>false,"msg"=>"No se ha podido anular, intente de nuevo"];
                        }
                    }else{
                        $arrResponse = ["status" => false, "msg" => "No es posible anular, la fecha esta bloqueada"];
                    }
                }else{
                    $arrResponse = ["status" => false, "msg" => "No existe el recaudo"];
                }
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    
    
}
if($_POST){
    $obj = new RecaudoSinIdentificarController();
    if($_POST['action'] == "search"){
        $obj-> getSearch();
    }else if($_POST['action']=="anular"){
        $obj->changeData();
    }
}
?>