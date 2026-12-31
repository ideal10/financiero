<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
require_once '../../../Librerias/core/Helpers.php';
require_once '../../../Librerias/core/Mysql.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
class LiquidacionescxpModel extends Mysql{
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

    /**
     * Annuls the payment order voucher (type 11), header and lines, for the
     * user, through the voucher store.
     *
     * @return array{status: bool, msg: string}
     */
    public function anularComprobanteCab($id, string $strCedula){
        return \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(
            new \Modules\Contabilidad\Comprobante\ComprobanteKey(11, (int) $id),
            \App\Database::mysqli(),
            $strCedula
        );
    }

    public function updateStatus(int $intConsecutivo){
        $this->intConsecutivo = $intConsecutivo;
        $sql = "UPDATE tesoordenpago SET estado = ? WHERE id_orden = $this->intConsecutivo";
        $request = $this->update($sql,["N"]);
        return $request;
    }

    public function selectEdit(int $intConsecutivo){
         $this -> intConsecutivo = $intConsecutivo;
         $sql = "SELECT * FROM tesoordenpago WHERE id_orden = $this->intConsecutivo";
         $request = $this->select($sql);
        return $request;
    }
    
    public function selectSearch($limite_pagina, $pagina_actual, string $strFecha, string $strFechaFinal, $buscar,$Id,$estado_actual,$intRP){
        $limit = $txt_fecha = $txt_search = $inicio = $txt_Id= $txtestado_actual= $txt_Rp="";

        $inicio = ($pagina_actual - 1) * $limite_pagina;

        if ($limite_pagina != "") {
            $limit = "LIMIT $inicio, $limite_pagina";
        }

        if ($strFecha != "" && $strFechaFinal != "") {
            $txt_fecha = "AND fecha BETWEEN '$strFecha' AND '$strFechaFinal' ";
        }

        if ($buscar != "") {
            $txt_search = "AND  ts.id_orden LIKE '%$buscar%' or conceptorden LIKE '%$buscar%' ";
        }

        if ($Id != ""){
            $txt_Id = "AND CONCAT(ts.tercero, tr.nombre1,tr.nombre2,tr.apellido1,tr.apellido2,tr.razonsocial) LIKE '%$Id%' ";
        }

        if ($estado_actual != ""){
            $txtestado_actual = "AND ts.estado = '$estado_actual'";
        }
        if ($intRP != "") {
            $txt_Rp = "AND id_rp LIKE '%$intRP%'";
            
        }

        $sql = "SELECT
        ts.id_orden,
        ts.vigencia,
        ts.id_rp,
        ts.id_comp,
        date_format(ts.fecha,'%d/%m/%Y') as fecha,
        ts.tercero,
        ts.conceptorden,
        ts.valorrp,
        ts.saldo,
        ts.valorpagar,    
        ts.cuentapagar,
        ts.estado,
        ts.base,
        ts.iva,
        ts.anticipo,
        ts.tipo_mov,
        ts.user,
        ts.medio_pago,
        CASE 
            WHEN tr.razonsocial IS NULL OR tr.razonsocial = '' 
                THEN CONCAT(tr.nombre1,' ',tr.nombre2,' ',tr.apellido1, ' ',tr.apellido2)
                ELSE tr.razonsocial
            END AS nombre
        FROM tesoordenpago ts 
        INNER JOIN terceros tr ON ts.tercero = tr.cedulanit
        WHERE tipo_mov  ='201' $txt_fecha $txt_search $txt_Id $txtestado_actual $txt_Rp
        ORDER BY id_orden DESC $limit";
        $request = $this->select_all($sql);
       //dep($sql);exit;

       $sqlFullData = "SELECT
        ts.id_orden,
        ts.vigencia,
        ts.id_rp,
        ts.id_comp,
        date_format(ts.fecha,'%d/%m/%Y') as fecha,
        ts.tercero,
        ts.conceptorden,
        ts.valorrp,
        ts.saldo,
        ts.valorpagar,    
        ts.cuentapagar,
        ts.estado,
        ts.base,
        ts.iva,
        ts.anticipo,
        ts.tipo_mov,
        ts.user,
        ts.medio_pago,
        CASE 
            WHEN tr.razonsocial IS NULL OR tr.razonsocial = '' 
                THEN CONCAT(tr.nombre1,' ',tr.nombre2,' ',tr.apellido1, ' ',tr.apellido2)
                ELSE tr.razonsocial
            END AS nombre
        FROM tesoordenpago ts 
        INNER JOIN terceros tr ON ts.tercero = tr.cedulanit
        WHERE tipo_mov  ='201' $txt_fecha $txt_search $txt_Id $txtestado_actual $txt_Rp
        ORDER BY id_orden DESC $limit";
        $requestFullData = $this->select_all($sqlFullData);

        if(!empty($request)){
            $total = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['valorrp'] = formatNum($request[$i]['valorrp']);
                $request[$i]['saldo'] = formatNum($request[$i]['saldo']);
            }

        }   

        $sql_total = "SELECT COUNT(*) AS saldo
        FROM tesoordenpago ts 
        INNER JOIN terceros tr ON ts.tercero = tr.cedulanit
        WHERE tipo_mov  ='201' $txt_fecha $txt_search $txt_Id $txtestado_actual $txt_Rp";
        $total_registros = $this->select($sql_total)["saldo"];
        
        $totalPages = intval($total_registros > 0 && (float) $limite_pagina != 0 ? ceil($total_registros/$limite_pagina) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;
        return ["data"=>$request,"saldo"=>$totalPages,"full_data"=>$requestFullData];
    }
}

?>

