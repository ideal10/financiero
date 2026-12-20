<?php
/**
 * RETIRED: the CDP search and annulment of ccp-cdp-buscar.php moved to
 * presupuesto/procesos/cdp/busqueda and presupuesto/procesos/cdp/anular
 * (CdpController, Modules\Presupuesto\Cdp\BusquedaCdpQuery,
 * CdpCompletoRecorder, AnulacionCdpRecorder). Nothing posts here any more, so
 * it answers 410 Gone; the code below is kept only as a record.
 */
http_response_code(410);
exit;
?>
<?php
 require_once '../../Librerias/core/Helpers.php';
 require_once '../models/CertificadoDisponiblePresupuestalModel.php';

 if (session_status() === PHP_SESSION_NONE) {
     session_start();
 }

 class CertificadoDisponiblePresupuestalController extends CertificadoDisponiblePresupuestalModel {
    
    public function getSearch(){
        if(!empty($_SESSION)){
            if($_POST){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strSearch = strClean($_POST['buscar']);
                $intId = strClean($_POST['Id']);
                $intId=str_replace('.','', strval($intId));  
                filter_var($intId,FILTER_SANITIZE_STRING) ? floatval($intId) : $intId;
                $limite_pagina = $_POST["limite_pagina"];
                $pagina_actual = $_POST["pagina_actual"];
                $estado_actual = $_POST["estado_actual"];

                
                $request = $this->selectSearch($limite_pagina, $pagina_actual, $strFechaInicial,$strFechaFinal,$strSearch,$intId, $estado_actual);
                $arrData = $request['data'];
                $arrFullData = $request['full_data'];

               for ($i=0; $i < count(is_countable($arrData) ? $arrData : (array) $arrData) ; $i++) { 
                $arrSaldo = $this->saldoCdp($arrData[$i]['consvigencia'], $arrData[$i]['vigencia']); 
                $arrData[$i]['saldoCdp'] = round($arrSaldo['saldoCdp'][1],2);
                $arrData[$i]['ValorCdp'] = $arrSaldo['saldoCdp'][0];
               }
               
               for ($i=0; $i < count(is_countable($arrFullData) ? $arrFullData : (array) $arrFullData) ; $i++) {
                $arrSaldo = $this->saldoCdp($arrFullData[$i]['consvigencia'], $arrFullData[$i]['vigencia']);
                if($arrSaldo['saldoCdp'][1] == 0){
                    $this->updateStatusCompletado($arrFullData[$i]['consvigencia'], $arrFullData[$i]['vigencia']);
                } else if($arrSaldo['saldoCdp'][1] > 0 && $arrFullData[$i]['estado'] == 'C'){
                    $this->updateStatusDisponible($arrFullData[$i]['consvigencia'], $arrFullData[$i]['vigencia']);
                    $arrFullData[$i]['estado'] = 'S';
                    if (isset($arrData[$i]) && $arrData[$i]['consvigencia'] == $arrFullData[$i]['consvigencia']) {
                        $arrData[$i]['estado'] = 'S';
                    }
                }
                $arrFullData[$i]['saldoCdp'] = round($arrSaldo['saldoCdp'][1],2);
                $arrFullData[$i]['ValorCdp'] = $arrSaldo['saldoCdp'][0];
               }

                $total_paginas = $request['total'];
                $startPage = max(1, $pagina_actual - floor(CANT_BTNS / 2));
                if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                    $startPage = max(1, $total_paginas - CANT_BTNS + 1);
                }
                $limitPages = min($startPage + CANT_BTNS, $total_paginas+1);
                $arrResponse = ["data" => $arrData,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$total_paginas, "full_data"=>$arrFullData];

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }

                
            }
        die();
    }
    public function changeData(){
        if(checkPermiso("d","presupuesto/procesos/cdp/menu")){

            $id = intval($_POST['consvigencia']);
            $vigencia = intval($_POST['vigencia']);
            $request = $this ->selectEdit($id, $vigencia);
            $id_solicitud_cdp = $this ->selectSolicitud($vigencia, $id);

                if(!empty($request)){
                    /* if(checkBlock($_SESSION['cedulausu'], $request['fecha'])){ */
                        $request = $this->updateStatus($id, $vigencia);
                        $request = $this->updateStatusIdSolicitud($id_solicitud_cdp['id_solicitud_cdp'], $vigencia);
                        if($request == 1){
                            //insertAuditoria("ccpet_auditoria","ccpet_funciones_id",41,"Anular",$id,"Certificado Presupuestal","ccpet_funciones");
                            $arrResponse = ["status"=>true,"msg"=>"Se anulo correctamente"];
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"No se ha podido anular, intente de nuevo"];
                        }
                    /* }else{
                        $arrResponse = array("status" => false, "msg" => "No es posible anular, la fecha esta bloqueada");
                    } */
                }else{
                    $arrResponse = ["status" => false, "msg" => "No existe el recaudo"];
                }
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }
        
}
if($_POST){
    $obj = new CertificadoDisponiblePresupuestalController();
    if($_POST['action'] == "search"){
        $obj-> getSearch();
    }else if($_POST['action']=="anular"){
        //dep($_POST);exit;
        $obj->changeData();
    }
    

}

?>