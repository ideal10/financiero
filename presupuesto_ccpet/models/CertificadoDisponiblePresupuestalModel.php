<?php
require_once '../../Librerias/core/Helpers.php';
require_once '../../Librerias/core/Mysql.php';
session_start();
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
    public function updateStatus(int $intConsecutivo){
        $this->intConsecutivo = $intConsecutivo;
        $sql = "UPDATE ccpetcdp SET estado = ? WHERE id_cdp = $this->intConsecutivo";
        $request = $this->update($sql,["N"]);
        return $request;
    }

    public function selectEdit(int $intConsecutivo){
         $this -> intConsecutivo = $intConsecutivo;
         $sql = "SELECT * FROM ccpetcdp WHERE id_cdp = $this->intConsecutivo";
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
            $txt_search = "AND id_cdp= '$buscar' OR objeto LIKE '%$buscar%' OR solicita = '$buscar' ";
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
            $total = count($request);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['valor'] = formatNum($request[$i]['valor']);
                $request[$i]['saldo'] = formatNum($request[$i]['saldo']);
            }

            $sql_total = "SELECT COUNT(*) AS total
            FROM ccpetcdp
            WHERE tipo_mov='201' $txt_fecha $txt_search";
            $total_registros = $this->select($sql_total)["total"];
            
            $totalPages = intval($total_registros > 0 ? ceil($total_registros/$limite_pagina) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            return array("data"=>$request,"total"=>$totalPages, "full_data"=>$requestFullData);   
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
    
        return array("saldoCdp" => [$valorCdp, $saldoCdp]);

    }
}

?>

