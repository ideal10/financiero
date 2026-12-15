<?php
require_once '../../Librerias/core/Helpers.php';
require_once '../../Librerias/core/Mysql.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
class RegistroPresupuestalModel extends Mysql{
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
        $sql = "UPDATE ccpetrp SET estado = ? WHERE consvigencia = ? AND vigencia = ?";
        $request = $this->update($sql,["N", $this->intConsecutivo, $vigencia]);
        if($request == 1){
            $sql = "UPDATE ccpetrp_detalle SET valor = ? WHERE consvigencia = ? AND vigencia = ?";
            $request = $this->update($sql,["0", $this->intConsecutivo, $vigencia]);
            //$request = $this->update($sql,["N"], $vigencia);
        }

        $sqlrp = "SELECT idcdp FROM ccpetrp WHERE consvigencia = $this->intConsecutivo AND vigencia = $vigencia";
        $request = $this->select($sqlrp);
        if(!empty($request)){
            $sql = "UPDATE ccpetcdp SET estado = ? WHERE consvigencia = ? AND vigencia = ? AND estado = ?";
            $request = $this->update($sql, ['S',$request['idcdp'], $vigencia, 'C']);
        }

        return $request;
    }

    public function selectEdit($id, $vigencia = ''){
        $sql = "SELECT 
                    cp.*, 
                    CASE
                        WHEN cd.vigencia IS NOT NULL AND cd.consvigencia = cp.consvigencia AND cd.estado = 'S' THEN 0
                        ELSE 1
                    END AS puede_anular
                FROM ccpetrp cp
                LEFT JOIN ccpetdc cd ON cp.vigencia = cd.vigencia AND cp.consvigencia = cd.consvigencia
                WHERE cp.consvigencia = $id AND cp.vigencia = $vigencia";
        $request = $this->select($sql);
        //$request = $this->select($sql);
        return $request;
    }  
    public function selectSearch($limite_pagina, $pagina_actual, string $strFecha, string $strFechaFinal,string $buscar,$Id,$estado_actual,$intRP){
        $limit = $txt_fecha = $txt_search = $inicio = $txt_Id= $txtestado_actual= $txt_Rp="";

        $inicio = ($pagina_actual - 1) * $limite_pagina;

        if ($limite_pagina != "") {
            $limit = "LIMIT $inicio, $limite_pagina";
        }

        if ($strFecha != "" && $strFechaFinal != "") {
            $txt_fecha = "AND cp.fecha BETWEEN '$strFecha' AND '$strFechaFinal' ";
        }

        if ($buscar != "") {
            $txt_search = "AND  cp.idcdp LIKE '%$buscar%' or cp.detalle LIKE '%$buscar%' ";
        }

        if ($Id != ""){
            $txt_Id = "AND CONCAT(cp.tercero,tr.nombre1,tr.nombre2,tr.apellido1,tr.apellido2,tr.razonsocial) LIKE '%$Id%' ";
        }

        if ($estado_actual != ""){
            $txtestado_actual = "AND cp.estado = '$estado_actual'";
        }
        if ($intRP != "") {
            $txt_Rp = "AND cp.consvigencia LIKE '%$intRP%' ";
            
        }

        $sql = "SELECT
        cp.vigencia,
        cp.consvigencia,
        cp.idcdp,
        cp.estado,
        date_format(cp.fecha,'%d/%m/%Y') as fecha,
        cp.tercero,
        cp.valor,
        cp.saldo,
        cp.contrato,
        cp.vigenciacdp,    
        cp.tipo_mov,
        cp.detalle,
        cd.estado as estado_cdp,
        CASE 
            WHEN tr.razonsocial IS NULL OR tr.razonsocial = '' 
                THEN CONCAT(tr.nombre1,' ',tr.nombre2,' ',tr.apellido1, ' ',tr.apellido2)
                ELSE tr.razonsocial
        END AS nombre,
        CASE
            WHEN cd.vigencia IS NOT NULL AND cd.consvigencia = cp.consvigencia AND cd.estado = 'S' THEN 0
            ELSE 1
        END AS puede_anular
        FROM ccpetrp cp
        INNER JOIN terceros tr ON cp.tercero = tr.cedulanit
        LEFT JOIN ccpetdc cd ON cp.vigencia = cd.vigencia AND cp.consvigencia = cd.consvigencia
        WHERE cp.tipo_mov = '201' $txt_fecha $txt_search $txt_Id $txtestado_actual $txt_Rp
        ORDER BY cp.consvigencia DESC $limit";

        //dep($sql);exit;
        $request = $this->select_all($sql);
        

       $sqlFullData = "SELECT
       cp.vigencia,
       cp.consvigencia,
       cp.idcdp,
       cp.estado,
       date_format(cp.fecha,'%d/%m/%Y') as fecha,
       cp.tercero,
       cp.valor,
       cp.saldo,
       cp.contrato,
       cp.vigenciacdp,    
       cp.tipo_mov,
       cp.detalle,
       CASE 
           WHEN tr.razonsocial IS NULL OR tr.razonsocial = '' 
               THEN CONCAT(tr.nombre1,' ',tr.nombre2,' ',tr.apellido1, ' ',tr.apellido2)
               ELSE tr.razonsocial
           END AS nombre
       FROM ccpetrp cp
       INNER JOIN terceros tr ON cp.tercero = tr.cedulanit
       WHERE cp.tipo_mov  ='201' $txt_fecha $txt_search $txt_Id $txtestado_actual $txt_Rp
       ORDER BY cp.consvigencia DESC $limit";

       $requestFullData = $this->select_all($sqlFullData);

        if(!empty($request)){
            $total = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['valor'] = formatNum($request[$i]['valor']);
                $request[$i]['saldo'] = formatNum($request[$i]['saldo']);
            }

        }

        $sql_total = "SELECT COUNT(*) AS saldo
        FROM ccpetrp cp
        INNER JOIN terceros tr ON cp.tercero = tr.cedulanit
        WHERE cp.tipo_mov  ='201' $txt_fecha $txt_search $txt_Id $txtestado_actual $txt_Rp";
        $total_registros = $this->select($sql_total)["saldo"];
        $totalPages = intval($total_registros > 0 && (float) $limite_pagina != 0 ? ceil($total_registros/$limite_pagina) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;
        return ["data"=>$request,"saldo"=>$totalPages, "full_data"=>$requestFullData];
    }
}

?>

