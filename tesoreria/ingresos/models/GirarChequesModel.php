<?php
require_once '../../../Librerias/core/Helpers.php';
require_once '../../../Librerias/core/Mysql.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
class GirarChequesModel extends Mysql{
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
     * Annuls the disbursement (egreso) voucher (type 6), header and lines, for the
     * user, through the voucher store.
     *
     * @return array{status: bool, msg: string}
     */
    public function anularComprobanteCab($id, string $strCedula){
        return \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(
            new \Modules\Contabilidad\Comprobante\ComprobanteKey(6, (int) $id),
            \App\Database::mysqli(),
            $strCedula
        );
    }
    public function updateStatus(int $intConsecutivo){
        $this->intConsecutivo = $intConsecutivo;
        $sql = "UPDATE tesoegresos SET estado = ? WHERE id_egreso = $this->intConsecutivo";
        $request = $this->update($sql,["N"]);

        $sqlOrden = "SELECT id_orden FROM tesoegresos WHERE id_egreso = $this->intConsecutivo";
        $idOrden = $this->select($sqlOrden);
        if($idOrden['id_orden'] != null){
            $sqlUpdateOrden = "UPDATE tesoordenpago SET estado = ? WHERE id_orden = ".$idOrden['id_orden'];
            $this->update($sqlUpdateOrden, ["S"]);
        }
        return $request;
    }

    public function selectEdit(int $intConsecutivo){
         $this -> intConsecutivo = $intConsecutivo;
         $sql = "SELECT * FROM tesoegresos WHERE id_egreso = $this->intConsecutivo";
         $request = $this->select($sql);
        return $request;
    }
    
    public function selectSearch($limite_pagina, $pagina_actual, string $strFecha, string $strFechaFinal, $buscar,$Id,$estado_actual,$intOrden){
        $limit = $txt_fecha = $txt_search = $inicio = $txt_Id= $txtestado_actual= $txt_Orden="";

        $inicio = ($pagina_actual - 1) * $limite_pagina;

        if ($limite_pagina != "") {
            $limit = "LIMIT $inicio, $limite_pagina";
        }

        if ($strFecha != "" && $strFechaFinal != "") {
            $txt_fecha = "AND fecha BETWEEN '$strFecha' AND '$strFechaFinal' ";
        }

        if ($buscar != "") {
            $txt_search = "AND ts.id_egreso LIKE '%$buscar%' or ts.concepto LIKE '%$buscar%' ";
        }

        if ($Id != ""){
            $txt_Id = "AND CONCAT(ts.tercero,tr.nombre1,tr.nombre2,tr.apellido1,tr.apellido2,tr.razonsocial) LIKE '%$Id%' ";
        }

        if ($estado_actual != ""){
            $txtestado_actual = "AND ts.estado = '$estado_actual'";
        }
        if ($intOrden != "") {
            $txt_Orden = "AND ts.id_orden LIKE '%$intOrden%'    ";
            
        }

        $sql = "SELECT
        ts.id_egreso,
        ts.id_comp,
        ts.id_orden,
        date_format(ts.fecha,'%d/%m/%Y') as fecha,
        ts.vigencia,
        ts.valortotal,
        ts.retenciones,
        ts.valorpago,
        ts.concepto,
        ts.banco,
        ts.cheque,
        ts.tercero,
        ts.cuentabanco,
        ts.estado,
        ts.pago,
        ts.tipo_propa,
        ts.tipo_mov,
        ts.user,
        CASE 
            WHEN tr.razonsocial IS NULL OR tr.razonsocial = '' 
                THEN CONCAT(tr.nombre1,' ',tr.nombre2,' ',tr.apellido1, ' ',tr.apellido2)
                ELSE tr.razonsocial
            END AS nombre
        FROM tesoegresos ts 
        INNER JOIN terceros tr ON ts.tercero = tr.cedulanit
        WHERE tipo_mov  ='201' $txt_fecha $txt_search $txt_Id $txtestado_actual $txt_Orden
        ORDER BY id_egreso DESC $limit";
        //dep($sql);exit;
        $request = $this->select_all($sql);
       //dep($sql);exit;

       $sqlFullData = "SELECT
        ts.id_egreso,
        ts.id_comp,
        ts.id_orden,
        date_format(ts.fecha,'%d/%m/%Y') as fecha,
        ts.vigencia,
        ts.valortotal,
        ts.retenciones,
        ts.valorpago,
        ts.concepto,
        ts.banco,
        ts.cheque,
        ts.tercero,
        ts.cuentabanco,
        ts.estado,
        ts.pago,
        ts.tipo_propa,
        ts.tipo_mov,
        ts.user,
        CASE 
            WHEN tr.razonsocial IS NULL OR tr.razonsocial = '' 
                THEN CONCAT(tr.nombre1,' ',tr.nombre2,' ',tr.apellido1, ' ',tr.apellido2)
                ELSE tr.razonsocial
            END AS nombre
        FROM tesoegresos ts 
        INNER JOIN terceros tr ON ts.tercero = tr.cedulanit
        WHERE tipo_mov  ='201' $txt_fecha $txt_search $txt_Id $txtestado_actual $txt_Orden
        ORDER BY id_egreso DESC $limit";

        $requestFullData= $this ->select_all( $sqlFullData );

        if(!empty($request)){
            $total = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['valorpago'] = formatNum($request[$i]['valorpago']);
            }

        }   

        $sql_total = "SELECT COUNT(*) AS valorpago
        FROM tesoegresos ts
        INNER JOIN terceros tr ON ts.tercero = tr.cedulanit
        WHERE tipo_mov  ='201' $txt_fecha $txt_search $txt_Id $txtestado_actual $txt_Orden";
        $total_registros = $this->select($sql_total)["valorpago"];
        
        $totalPages = intval($total_registros > 0 && (float) $limite_pagina != 0 ? ceil($total_registros/$limite_pagina) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;
        return ["data"=>$request,"valorpago"=>$totalPages,"full_data" => $requestFullData];
    }
}

?>

