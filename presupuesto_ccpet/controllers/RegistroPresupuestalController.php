<?php
/**
 * RETIRED: the RP search and annulment of ccp-rrp-buscar.php moved to
 * presupuesto/procesos/registro-presupuestal/busqueda and
 * presupuesto/procesos/registro-presupuestal/anular (RpController,
 * Modules\Presupuesto\Rp\BusquedaRpQuery, AnulacionRpRecorder). Nothing
 * posts here any more, so it answers 410 Gone; the code below is kept only
 * as a record.
 */
http_response_code(410);
exit;
?>
<?php
 require_once '../../Librerias/core/Helpers.php';
 require_once '../models/RegistroPresupuestalModel.php';

 if (session_status() === PHP_SESSION_NONE) {
     session_start();
 }

 class RegistroPresupuestalController extends RegistroPresupuestalModel {
    
    public function getSearch(){
        if(!empty($_SESSION)){
            if($_POST){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strSearch = strClean($_POST['buscar']);
                $Id = strClean($_POST['Id']);
                $intRp = strClean($_POST['Rp']);
                $intRp=str_replace('.','', strval($intRp));  
                filter_var($intRp,FILTER_SANITIZE_STRING) ? floatval($intRp) : $intRp;
                $limite_pagina = $_POST["limite_pagina"];
                $pagina_actual = $_POST["pagina_actual"];
                $estado_actual = $_POST["estado_actual"];
                
                $request = $this->selectSearch($limite_pagina, $pagina_actual, $strFechaInicial,$strFechaFinal,$strSearch,$Id, $estado_actual,$intRp);
                //dep($request);exit;
                $arrData = $request['data'];
                //  dep($arrData);exit;
                $arrFullData = $request['full_data'];
                $total_paginas = $request['saldo'];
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
        if (!empty($_SESSION)) {
            $id = intval($_POST['consvigencia']);
            $vigencia = intval($_POST['vigencia']);
            $request = $this->selectEdit($id, $vigencia);
    
            if (!empty($request)) {
                if ($request['puede_anular'] != 1) {
                    $arrResponse = ["status" => false, "msg" => "No se puede anular,   ya existe un detalle relacionado"];
                } /* elseif (!checkBlock($_SESSION['cedulausu'], $request['fecha'])) {
                    $arrResponse = array("status" => false, "msg" => "No es posible anular, la fecha está bloqueada");
                }  */else {
                    $result = $this->updateStatus($id, $vigencia);
                    if ($result == 1) {
                        insertAuditoria("ccpet_auditoria", "ccpet_funciones_id", 41, "Anular", $id, "Registro Presupuestal", "ccpet_funciones");
                        $arrResponse = ["status" => true, "msg" => "Se anuló correctamente"];
                    } else {
                        $arrResponse = ["status" => false, "msg" => "No se ha podido anular, intente de nuevo"];
                    }
                }
            } else {
                $arrResponse = ["status" => false, "msg" => "No existe el recaudo"];
            }
    
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
    
}
if($_POST){
    $obj = new RegistroPresupuestalController();
    if($_POST['action'] == "search"){
        $obj-> getSearch();
    }else if($_POST['action']=="anular"){
        //dep($_POST);exit;
        $obj->changeData();
    }

}

?>