<?php
require_once '../../Librerias/core/Helpers.php';
require_once '../../Librerias/core/Mysql.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ERROR);
class CertificadoDisponiblePresupuestalModel extends Mysql{
    private $intConsecutivo;
    private $intIdComp;
    private $strTipo;
    private $strCuentaBanco;
    private $strCuentaCaja;
    private $strTercero;
    private $strConcepto;
    private $floatTotal;
    private $strFecha;
    private $strFechaFinal;
    private $isSsf;

    public function updateStatus(int $intConsecutivo, $vigencia = ''){
        $this->intConsecutivo = $intConsecutivo;
        $sql = "UPDATE ccpetcdp SET estado = ? WHERE consvigencia = ? AND vigencia = ?";
        $request = $this->update($sql,["N", $this->intConsecutivo, $vigencia]);
        if($request == 1){
            $sql = "UPDATE ccpetcdp_detalle SET valor = ? WHERE consvigencia = ? AND vigencia = ?";
            $request = $this->update($sql,["0", $this->intConsecutivo, $vigencia]);

            $sql = "UPDATE hum_nom_cdp_rp SET cdp = ? WHERE cdp = ? AND vigencia = ?";
            $request = $this->update($sql,["0", $this->intConsecutivo, $vigencia]);
        }

        $this->create_auditoria("Anular", $this->intConsecutivo);

        $sql = "SELECT id_solicitud_cdp FROM ccpet_solicitud_cdp WHERE vigencia = $vigencia AND consecutivo = $this->intConsecutivo";
        $requestSolicitud = $this->select($sql);
        if(!empty($requestSolicitud)){
            $idSolicitud = $requestSolicitud['id_solicitud_cdp'];
            $sql = "UPDATE plan_solicitud_cdp SET estado = ? WHERE id = ? AND vigencia = ?";
            $requestSolicitud = $this->update($sql,["S", $idSolicitud, $vigencia]);
        }

        return $request;
    }

    public function updateStatusCompletado(int $intConsecutivo, $vigencia = ''){
        $this->intConsecutivo = $intConsecutivo;
        $sql = "UPDATE ccpetcdp SET estado = ? WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201' AND estado = 'S'";
        $request = $this->update($sql,["C", $this->intConsecutivo, $vigencia]);
        
        return $request;
    }

    public function updateStatusDisponible(int $intConsecutivo, $vigencia = ''){
        $this->intConsecutivo = $intConsecutivo;
        $sql = "UPDATE ccpetcdp SET estado = ? WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201' AND estado = 'C'";
        $request = $this->update($sql,["S", $this->intConsecutivo, $vigencia]);

        return $request;
    }

    public function updateStatusIdSolicitud($intConsecutivo, $vigencia = ''){
        $request ="";
        try {
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE plan_solicitud_cdp SET estado = ? WHERE consecutivo = ? AND vigencia = ?";
            $request = $this->update($sql,["S", $this->intConsecutivo, $vigencia]);        
        } catch (\Throwable) {
            //throw $th;
        }
        return $request;
    }

    public function selectEdit(int $intConsecutivo, $vigencia = ''){
         $this -> intConsecutivo = $intConsecutivo;
         $sql = "SELECT * FROM ccpetcdp WHERE consvigencia = $this->intConsecutivo AND vigencia = $vigencia";
         $request = $this->select($sql);
        return $request;
    }

    public function selectSolicitud($vigencia, $consvigencia){
        $sql = "SELECT id_solicitud_cdp FROM ccpet_solicitud_cdp WHERE vigencia = $vigencia AND consecutivo = $consvigencia";
        $request = $this->select($sql);
        return $request;
    }
    
    public function selectSearch($limite_pagina, $pagina_actual, string $strFecha, string $strFechaFinal,string $buscar,$intId,$estado_actual){
        $limit = $txt_fecha = $txt_search = $inicio = $txt_Id= $txtestado_actual= "";

        $inicio = ($pagina_actual - 1) * $limite_pagina;

        if ($limite_pagina != "") {
            $limit = "LIMIT $inicio, $limite_pagina";
        }

        if ($strFecha != "" && $strFechaFinal != "") {
            $txt_fecha = "AND fecha BETWEEN '$strFecha' AND '$strFechaFinal' ";
        }

        if ($buscar != "") {
            $txt_search = "AND consvigencia = '$buscar' OR objeto LIKE '%$buscar%' OR solicita = '$buscar' ";
        }

        if ($intId != ""){
            $txt_Id = "AND consvigencia LIKE '%$intId%'";
        }

        if ($estado_actual != ""){
            $txtestado_actual = "AND estado = '$estado_actual'";
        }

        $sql = "SELECT
        id_cdp,
        vigencia,
        consvigencia,
        date_format(fecha,'%d/%m/%Y') as fecha,
        valor,
        estado,
        solicita,
        objeto,
        saldo,
        tipo_mov,
        user
        FROM ccpetcdp 
        WHERE tipo_mov  ='201' $txt_fecha $txt_search $txt_Id $txtestado_actual
        ORDER BY consvigencia DESC $limit";
        $request = $this->select_all($sql);

        $sqlFullData = "SELECT
        id_cdp,
        vigencia,
        consvigencia,
        date_format(fecha,'%d/%m/%Y') as fecha,
        valor,
        estado,
        solicita,
        objeto,
        saldo,
        tipo_mov,
        user
        FROM ccpetcdp 
        WHERE tipo_mov  ='201' $txt_fecha $txt_search $txt_Id $txtestado_actual
        ORDER BY consvigencia DESC $limit";
        $requestFullData = $this->select_all($sqlFullData);

        if(!empty($request)){
            $total = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['valor'] = round($request[$i]['valor'],2);
                $request[$i]['saldo'] = formatNum($request[$i]['saldo']);
            }

            $sql_total = "SELECT COUNT(*) AS total
            FROM ccpetcdp
            WHERE tipo_mov='201' $txt_fecha $txt_search";
            $total_registros = $this->select($sql_total)["total"];
            
            $totalPages = intval($total_registros > 0 && (float) $limite_pagina != 0 ? ceil($total_registros/$limite_pagina) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            return ["data"=>$request,"total"=>$totalPages, "full_data"=>$requestFullData];   
        }

    }
    public function saldoCdp($consvigencia, $vigencia){

        $valorCdp = 0;
        $valorRpDet = 0;
    
        $sqlrDet = "SELECT SUM(valor) as total FROM ccpetcdp_detalle WHERE consvigencia = '$consvigencia' AND vigencia = '$vigencia' AND tipo_mov = '201'";
        $resDet = $this->select($sqlrDet);
        $valorCdp = $resDet['total'] ?? 0;
    
        $sqlrDetRev = "SELECT SUM(valor) as total FROM ccpetcdp_detalle WHERE consvigencia = '$consvigencia' AND vigencia = '$vigencia' AND tipo_mov LIKE '4%'";
        $resDetRev = $this->select($sqlrDetRev);
        $valorCdp -= $resDetRev['total'] ?? 0;
    
        $sqlrRp = "SELECT consvigencia FROM ccpetrp WHERE vigencia = '$vigencia' AND idcdp = '$consvigencia' AND tipo_mov = '201'";
        $resRp = $this->select_all($sqlrRp);
    
        foreach ($resRp as $rowRp) {
            $rpConsvigencia = $rowRp['consvigencia'];
    
            $sqlrRpDet = "SELECT SUM(valor) as total FROM ccpetrp_detalle WHERE consvigencia = '$rpConsvigencia' AND vigencia = '$vigencia' AND tipo_mov = '201'";
            $resRpDet = $this->select($sqlrRpDet);
            $valorRpDet += $resRpDet['total'] ?? 0;
    
            $sqlrRpDetRev = "SELECT SUM(valor) as total FROM ccpetrp_detalle WHERE consvigencia = '$rpConsvigencia' AND vigencia = '$vigencia' AND tipo_mov LIKE '4%'";
            $resRpDetRev = $this->select($sqlrRpDetRev);
            $valorRpDet -= $resRpDetRev['total'] ?? 0;
        }
    
        $saldoCdp = $valorCdp - $valorRpDet;
    
        return ["saldoCdp" => [$valorCdp, $saldoCdp]];

    }

    private function create_auditoria(string $accion, int $consecutivo) {
        $sql_funcion = "SELECT id FROM ccpet_funciones WHERE nombre = 'Cdp'";
        $funcion = $this->select($sql_funcion);

        insertAuditoria("ccpet_auditoria","ccpet_funciones_id",$funcion["id"],$accion,$consecutivo);
    }
}

?>

