<?php
require_once '../../Librerias/core/Helpers.php';
require_once '../../Librerias/core/Mysql.php';
session_start();
ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
class CertificacdoDisponiblePresupuestalModel extends Mysql{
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
            $txt_Id = "AND id_cdp = $intId";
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
        ORDER BY id_cdp DESC $limit";
        $request = $this->select_all($sql);

        if(!empty($request)){
            $total = count($request);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['valor'] = formatNum($request[$i]['valor']);
                $request[$i]['saldo'] = formatNum($request[$i]['saldo']);
            }

        }

        $sql_total = "SELECT COUNT(*) AS saldo
        FROM ccpetcdp
        WHERE tipo_mov='201' $txt_fecha $txt_search";
        $total_registros = $this->select($sql_total)["saldo"];
        
        $totalPages = intval($total_registros > 0 ? ceil($total_registros/$limite_pagina) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;
        return array("data"=>$request,"saldo"=>$totalPages);
    }
}

?>

