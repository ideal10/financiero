<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
/**
 * RETIRED: the model of the retired RecaudoIdentificadoController.php, replaced by
 * Modules\Tesoreria\RecaudoPorClasificar\Identificacion (see docs/es/tesoreria/identificar-recaudo.md). Nothing includes it anymore.
 */
require_once '../../../Librerias/core/Helpers.php';
require_once '../../../Librerias/core/Mysql.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
class RecaudoIdentificadoModel extends Mysql{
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
     * Annuls the identified collection voucher (type 35), header and lines, for the
     * user, through the voucher store.
     *
     * @return array{status: bool, msg: string}
     */
    public function anularComprobanteCab($id, string $strCedula){
        return \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(
            new \Modules\Contabilidad\Comprobante\ComprobanteKey(35, (int) $id),
            \App\Database::mysqli(),
            $strCedula
        );
    }

    public function updateStatus(int $intConsecutivo){
        $this->intConsecutivo = $intConsecutivo;
        $sql = "UPDATE tesoidentificar SET estado = ? WHERE id = $this->intConsecutivo";
        $request = $this->update($sql,["N"]);
        return $request;
    }

    public function selectEdit(int $intConsecutivo){
            $this -> intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM tesoidentificar WHERE id = $this->intConsecutivo";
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
            $txt_fecha = "AND ts.fecha BETWEEN '$strFecha' AND '$strFechaFinal' ";
        }

        if ($buscar != "") {
            $txt_search = "AND ts.id LIKE '%$buscar%' or ts.concepto LIKE '%$buscar%' ";
        }

        if ($Id != ""){
            $txt_Id = "AND CONCAT(ts.tercero,tr.nombre1,tr.nombre2,tr.apellido1,tr.apellido2,tr.razonsocial) LIKE '%$Id%' ";
        }

        if ($estado_actual != ""){
            $txtestado_actual = "AND ts.estado = '$estado_actual'";
        }
        if ($intOrden != "") {
            $txt_Orden = "AND ts.id LIKE '%$intOrden%' ";
            
        }

        $sql = "SELECT
        ts.id,
        ts.idcomp,
        date_format(ts.fecha,'%d/%m/%Y') as fecha,
        ts.vigencia,
        ts.banco,
        ts.ncuentaban,
        ts.concepto,
        ts.tercero,
        ts.cc,
        ts.valortotal,
        ts.estado,
        ts.tipo_mov,
         CASE 
            WHEN tr.razonsocial IS NULL OR tr.razonsocial = '' 
                THEN CONCAT(tr.nombre1,' ',tr.nombre2,' ',tr.apellido1, ' ',tr.apellido2)
                ELSE tr.razonsocial
            END AS nombre
        FROM tesoidentificar ts
        LEFT JOIN terceros tr ON ts.tercero = tr.cedulanit
        WHERE tipo_mov = '201' $txt_fecha $txt_search $txt_Id $txtestado_actual $txt_Orden
        ORDER BY id ASC $limit";

        $sqlFullData = "SELECT
        ts.id,
        ts.idcomp,
        date_format(ts.fecha,'%d/%m/%Y') as fecha,
        ts.vigencia,
        ts.banco,
        ts.ncuentaban,
        ts.concepto,
        ts.tercero,
        ts.cc,
        ts.valortotal,
        ts.estado,
        ts.tipo_mov,
        CASE 
            WHEN tr.razonsocial IS NULL OR tr.razonsocial = '' 
                THEN CONCAT(tr.nombre1,' ',tr.nombre2,' ',tr.apellido1, ' ',tr.apellido2)
                ELSE tr.razonsocial
            END AS nombre
        FROM tesoidentificar ts
        LEFT JOIN terceros tr ON ts.tercero = tr.cedulanit
        WHERE tipo_mov = '201' $txt_fecha $txt_search $txt_Id $txtestado_actual $txt_Orden
        ORDER BY id ASC";
        //dep($sqlFullData);exit;

        $requestFullData = $this ->select_all( $sqlFullData );
        $request = $this->select_all($sql);
        

        if(!empty($request)){
            $total = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['valortotal'] = formatNum($request[$i]['valortotal']);
            }

        }   

        $sql_total = "SELECT COUNT(*) AS valortotal
        FROM tesoidentificar ts
        INNER JOIN terceros tr ON ts.tercero = tr.cedulanit
        WHERE tipo_mov = '201' $txt_fecha $txt_search $txt_Id $txtestado_actual $txt_Orden";
        $total_registros = $this->select($sql_total)["valortotal"];
        

        $totalPages = intval($total_registros > 0 && (float) $limite_pagina != 0 ? ceil($total_registros/$limite_pagina) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;
        return ["data"=>$request,"valortotal"=>$totalPages,"full_data" => $requestFullData];

    }
}

?>