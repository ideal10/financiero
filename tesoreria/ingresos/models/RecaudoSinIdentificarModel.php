<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
/**
 * RETIRED: the model of the retired RecaudoSinIdentificarController.php, replaced by
 * Modules\Tesoreria\RecaudoPorClasificar (see docs/es/tesoreria/recaudo-por-clasificar.md). Nothing includes it anymore.
 */
require_once '../../../Librerias/core/Helpers.php';
require_once '../../../Librerias/core/Mysql.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
class RecaudoSinIdentificarModel extends Mysql{
    private $intConsecutivo;

    /**
     * Annuls the unidentified collection voucher (type 27), header and lines, for the
     * user, through the voucher store.
     *
     * @return array{status: bool, msg: string}
     */
    public function anularComprobanteCab($id, string $strCedula){
        return \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(
            new \Modules\Contabilidad\Comprobante\ComprobanteKey(27, (int) $id),
            \App\Database::mysqli(),
            $strCedula
        );
    }
 
    public function updateStatus(int $intConsecutivo){
        $this->intConsecutivo = $intConsecutivo;
        $sql = "UPDATE tesosinidentificar SET estado = ? WHERE id_recaudo = $this->intConsecutivo";
        $request = $this->update($sql,["N"]);
        return $request;
    }

    public function selectEdit(int $intConsecutivo){
         $this -> intConsecutivo = $intConsecutivo;
         $sql = "SELECT * FROM tesosinidentificar WHERE id_recaudo = $this->intConsecutivo";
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
            $txt_search = "AND ts.id_recaudo LIKE '%$buscar%' or ts.concepto LIKE '%$buscar%' ";
        }

        if ($Id != ""){
            $txt_Id = "AND CONCAT(ts.tercero,tr.nombre1,tr.nombre2,tr.apellido1,tr.apellido2,tr.razonsocial) LIKE '%$Id%' ";
        }

        if ($estado_actual != ""){
            $txtestado_actual = "AND ts.estado = '$estado_actual'";
        }

        if ($intOrden != "") {
            $txt_Orden = "AND ts.id_recaudo LIKE '%$intOrden%' ";
            
        }

        $sql = "SELECT
            ts.id_recaudo,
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
        FROM tesosinidentificar ts
        LEFT JOIN terceros tr ON ts.tercero = tr.cedulanit
        WHERE tipo_mov = '201' $txt_fecha $txt_search $txt_Id $txtestado_actual $txt_Orden
        ORDER BY id_recaudo ASC $limit";

        $request = $this->select_all($sql);

        $sqlFullData = "SELECT
            ts.id_recaudo,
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
        FROM tesosinidentificar ts
        LEFT JOIN terceros tr ON ts.tercero = tr.cedulanit
        WHERE tipo_mov = '201' $txt_fecha $txt_search $txt_Id $txtestado_actual $txt_Orden
        ORDER BY id_recaudo ASC";

        $requestFullData = $this ->select_all( $sqlFullData );
        
        //formato dinero
        if(!empty($request)){
            $total = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['valortotal'] = formatNum($request[$i]['valortotal']);
            }

        }   

        //paginacion
        $sql_total = "SELECT COUNT(*) AS valortotal
        FROM tesosinidentificar ts
        INNER JOIN terceros tr ON ts.tercero = tr.cedulanit
        WHERE tipo_mov = '201' $txt_fecha $txt_search $txt_Id $txtestado_actual $txt_Orden";
        $total_registros = $this->select($sql_total)["valortotal"];
        

        $totalPages = intval($total_registros > 0 && (float) $limite_pagina != 0 ? ceil($total_registros/$limite_pagina) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;
        return ["data"=>$request,"valortotal"=>$totalPages,"full_data" => $requestFullData];



    }
}

?>