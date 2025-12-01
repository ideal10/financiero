<?php
require_once BASE_URL.'/Librerias/core/Helpers.php';

/**
    * Retorna todas las dependencias que encuentre en estado 'S' activo
    * @return array retorna array con id, codigo dependencia y nombre
*/
function getAllDependencias() {
    $con = new Mysql();
    $sql = "
        SELECT
            id,
            id_seccion_presupuestal AS codigo,
            nombre
        FROM
            pptoseccion_presupuestal
        WHERE
            estado = 'S'
        ORDER BY
            id ASC
    ";
    $row = $con->select_all($sql);
    return $row;
}

function ultimaVersionCatalogoIngresos() {
    $con = new Mysql();
    $sql = "
        SELECT 
            MAX(version) AS ultima_version
        FROM 
            cuentasingresosccpet
    ";
    return $con->select($sql)['ultima_version'];
}

function ultimaVersionCatalogoGastos() {
    $con = new Mysql();
    $sql = "
        SELECT 
            MAX(version) AS ultima_version
        FROM 
            cuentasccpet
    ";
    return $con->select($sql)['ultima_version'];
}

function getPttoInicial($con,$intVigenciaInicial,$intVigenciaFinal,$strDependencia, $strVigencia, $strFuente, $strSituacion, $strArea ,$strTipo,$modo){
    if($modo=="funcionamiento"){
        $sql = "SELECT det.cuenta, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.vigencia_gasto, 
        det.medio_pago, 
        CASE WHEN det.area IS NULL THEN '' END as area,
        sum(det.valor) as valor 
        FROM ccpetinicialgastosfun det
        WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal')
        $strDependencia $strVigencia $strFuente $strSituacion $strArea $strTipo
        GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago, det.area 
        ORDER BY det.cuenta ASC";
    }else{
        $sql = "SELECT 
        cab.idunidadej as seccion_presupuestal, 
        cab.codigo as bpim, 
        det.id_fuente as fuente, 
        det.medio_pago, 
        det.indicador_producto as indicador, 
        det.vigencia_gasto, 
        CASE WHEN det.area IS NULL THEN '' END as area,
        cab.nombre,
        sum(det.valorcsf) as valorcsf, 
        sum(det.valorssf) as valorssf 
        FROM ccpproyectospresupuesto AS cab
        INNER JOIN ccpproyectospresupuesto_presupuesto AS det ON cab.id=det.codproyecto
        WHERE (cab.vigencia = '$intVigenciaInicial' OR cab.vigencia = '$intVigenciaFinal') 
        $strDependencia $strVigencia $strFuente $strSituacion
        GROUP BY cab.idunidadej,cab.codigo,det.id_fuente,det.indicador_producto,det.vigencia_gasto,det.area";
    }
    $request = $con->select_all($sql);
    //Cuando el registro tenga ambos valores mayores a  0, se duplica el registro para asignarle el medio de pago correspondiente
    if($modo=="inversion"){
        foreach ($request as $det) {
            if($det['medio_pago'] == "CSF"  && $det['valorcsf'] > 0 && $det['valorssf'] > 0 ){
                $nuevo = $det;
                $nuevo['medio_pago'] ="SSF";
                array_push($request,$nuevo);
            }else if($det['medio_pago'] == "SSF"  && $det['valorcsf'] > 0 && $det['valorssf'] > 0 ){
                $nuevo = $det;
                $nuevo['medio_pago'] ="CSF";
                array_push($request,$nuevo);
            }
        }
    }
    return $request;
}

function getPttoAdicion($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea,$strTipo,$modo){
    if($modo=="funcionamiento"){
        $sql = "SELECT det.cuenta, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, 
        CASE WHEN det.area IS NULL THEN '' END as area,
        sum(det.valor) as valor  
        FROM ccpet_adiciones det 
        WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
        AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim = ''
        $strDependencia $strVigencia $strFuente $strSituacion $strArea $strTipo
        GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
        ORDER BY det.cuenta ASC";
    }else{
        $sql = "SELECT det.bpim,
        det.programatico as indicador, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, 
        CASE WHEN det.area IS NULL THEN '' END as area,
        sum(det.valor) as valor  
        FROM ccpet_adiciones det 
        WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
        AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim != ''
        $strDependencia $strVigencia $strFuente $strSituacion $strArea
        GROUP BY det.seccion_presupuestal, det.bpim, det.fuente, det.medio_pago, det.programatico, det.codigo_vigenciag, det.area";
    }
    $request = $con->select_all($sql);
    return $request;
}

function getPttoReduccion($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea,$strTipo,$modo){
    if($modo=="funcionamiento"){
        $sql = "SELECT det.cuenta, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, 
        CASE WHEN det.area IS NULL THEN '' END as area,
        sum(det.valor) as valor 
        FROM ccpet_reducciones det
        WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
        AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim = ''
        $strDependencia $strVigencia $strFuente $strSituacion $strArea $strTipo
        GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
        ORDER BY det.cuenta ASC";
    }else{
        $sql = "SELECT 
        det.bpim,
        det.programatico as indicador, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, 
        CASE WHEN det.area IS NULL THEN '' END as area,
        sum(det.valor) as valor   
        FROM ccpet_reducciones det
        WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
        AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim != ''
        $strDependencia $strVigencia $strFuente $strSituacion $strArea
        GROUP BY det.seccion_presupuestal, det.bpim, det.fuente, det.medio_pago, det.programatico, det.codigo_vigenciag, det.area";
    }
    $request = $con->select_all($sql);
    return $request;
}

function getPttoTraslado($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea,$strTipo,$modo,$tipo){
    if($modo=="funcionamiento"){
        $sql = "SELECT det.cuenta, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, 
        CASE WHEN det.area IS NULL THEN '' END as area,
        sum(det.valor) as valor  
        FROM ccpet_traslados det
        WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') AND det.tipo = '$tipo'
        AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim = ''
        $strDependencia $strVigencia $strFuente $strSituacion $strArea $strTipo
        GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
        ORDER BY det.cuenta ASC";
    }else{
        $sql = "SELECT 
        det.bpim,
        det.programatico as indicador, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, 
        CASE WHEN det.area IS NULL THEN '' END as area,
        sum(det.valor) as valor    
        FROM ccpet_traslados det
        WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') AND det.tipo = '$tipo'
        AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim != ''
        $strDependencia $strVigencia $strFuente $strSituacion $strArea
        GROUP BY det.seccion_presupuestal, det.bpim, det.fuente, det.medio_pago, det.programatico, det.codigo_vigenciag, det.area";
    }
    $request = $con->select_all($sql);
    return $request;
}

function getPttoDisponibilidad($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea,$strTipo,$modo,$tipo){
    if($tipo=="201"){
        $tipo = " AND cab.tipo_mov='201' AND det.tipo_mov='201'";
    }else{
        $tipo = " AND cab.tipo_mov like '4%' AND det.tipo_mov like '4%'";
    }
    if($modo=="funcionamiento"){
        $sql = "SELECT DISTINCT det.cuenta, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago,CASE WHEN det.area IS NULL THEN '' END as area,sum(det.valor) as valor 
        FROM ccpetcdp_detalle AS det, ccpetcdp cab 
        WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.fecha 
        BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
        $strDependencia $strVigencia $strFuente $strSituacion $strArea $strTipo $tipo AND det.bpim = '' 
        GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
        ORDER BY det.cuenta ASC";
    }else{
        $sql = "SELECT DISTINCT  det.bpim,
        det.indicador_producto as indicador, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, 
        CASE WHEN det.area IS NULL THEN '' END as area,
        sum(det.valor) as valor 
        FROM ccpetcdp_detalle AS det, ccpetcdp cab 
        WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.fecha 
        BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
        $strDependencia $strVigencia $strFuente $strSituacion $strArea $tipo AND det.bpim != '' 
        GROUP BY det.bpim,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
        ORDER BY det.cuenta ASC";
    }
    $request = $con->select_all($sql);
    return $request;
}

function getPttoCompromisos($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea,$strTipo,$modo,$tipo){
    if($tipo=="201"){
        $tipo = " AND cab.tipo_mov='201' AND det.tipo_mov='201'";
    }else{
        $tipo = " AND cab.tipo_mov like '4%' AND det.tipo_mov like '4%'";
    }
    if($modo=="funcionamiento"){
        $sql = "SELECT DISTINCT det.cuenta, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago,CASE WHEN det.area IS NULL THEN '' END as area,sum(det.valor) as valor 
        FROM ccpetrp_detalle AS det, ccpetrp cab 
        WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.fecha 
        BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
        $strDependencia $strVigencia $strFuente $strSituacion $strArea $strTipo $tipo AND det.bpim = '' 
        GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
        ORDER BY det.cuenta ASC";
    }else{
        $sql = "SELECT DISTINCT  
        det.bpim,
        det.indicador_producto as indicador, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, 
        CASE WHEN det.area IS NULL THEN '' END as area,
        sum(det.valor) as valor 
        FROM ccpetrp_detalle AS det, ccpetrp cab 
        WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.fecha 
        BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
        $strDependencia $strVigencia $strFuente $strSituacion $strArea $tipo AND det.bpim != '' 
        GROUP BY det.bpim,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
        ORDER BY det.cuenta ASC";
    }

    $request = $con->select_all($sql);
    return $request;
}

function getPttoNominaNueva($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea,$strTipo,$modo){
    if($modo=="funcionamiento"){
        $sql = "SELECT DISTINCT 
        det.cuenta, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, CASE WHEN det.area IS NULL THEN '' END as area,sum(det.valor) as valor  
        FROM ccpetrp_detalle AS det, ccpetrp AS cab, humnomina_aprobado AS HN 
        WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.consvigencia = HN.id_rp 
        AND cab.vigencia = HN.vigencia AND HN.estado != 'N'  AND cab.tipo_mov='201' AND det.tipo_mov='201'
        AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
        $strDependencia $strVigencia $strFuente $strSituacion $strArea $strTipo AND det.bpim = '' 
        GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
        ORDER BY det.cuenta ASC";
    }else{
        $sql = "SELECT DISTINCT 
        det.bpim,
        det.indicador_producto as indicador, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, 
        CASE WHEN det.area IS NULL THEN '' END as area,
        sum(det.valor) as valor  
        FROM ccpetrp_detalle AS det, ccpetrp AS cab, humnomina_aprobado AS HN 
        WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.consvigencia = HN.id_rp 
        AND cab.vigencia = HN.vigencia AND HN.estado != 'N'  AND cab.tipo_mov='201' AND det.tipo_mov='201'
        AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
        $strDependencia $strVigencia $strFuente $strSituacion $strArea AND det.bpim != '' 
        GROUP BY det.bpim,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area";
    }
    $request = $con->select_all($sql);
    foreach ($request as &$data) {
        if($modo=="funcionamiento"){
            $sql = "SELECT DISTINCT 
            coalesce(sum(det.valor),0) as valor   
            FROM ccpetrp_detalle AS det, ccpetrp AS cab, humnomina_aprobado AS HN 
            WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.consvigencia = HN.id_rp 
            AND cab.vigencia = HN.vigencia AND HN.estado != 'N' AND cab.tipo_mov like '4%' AND det.tipo_mov like '4%'
            AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
            AND det.cuenta = '$data[cuenta]' AND det.codigo_vigenciag='$data[vigencia_gasto]' AND det.medio_pago = '$data[medio_pago]' AND det.area = '$data[area]'
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
            ORDER BY det.cuenta ASC";
        }else{
            $sql = "SELECT DISTINCT 
            coalesce(sum(det.valor),0) as valor  
            FROM ccpetrp_detalle AS det, ccpetrp AS cab, humnomina_aprobado AS HN 
            WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.consvigencia = HN.id_rp 
            AND cab.vigencia = HN.vigencia AND HN.estado != 'N' AND cab.tipo_mov like '4%' AND det.tipo_mov like '4%'
            AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
            AND det.bpim = '$data[bpim]' AND det.codigo_vigenciag='$data[vigencia_gasto]' AND det.medio_pago = '$data[medio_pago]' 
            AND det.area = '$data[area]' AND det.indicador_producto = '$data[indicador_producto]'
            GROUP BY det.bpim,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area";
        }
        $arrRev = $con->select($sql);
        $valor = empty($arrRev) ? 0 : $arrRev['valor'];
        $data['valor'] -=$valor; 
    }
    return $request;
}

function getPttoOrdenPago($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea,$strTipo,$modo){
    if($modo=="funcionamiento"){
        $sql = "SELECT DISTINCT 
        det.cuentap as cuenta, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, 
        CASE WHEN det.area IS NULL THEN '' END as area,
        sum(det.valor) as valor  
        FROM tesoordenpago_det AS det, tesoordenpago AS cab 
        WHERE cab.id_orden = det.id_orden AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
        AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') AND cab.estado != 'R' AND det.bpim = '' 
        $strDependencia $strVigencia $strFuente $strSituacion $strArea $strTipo
        GROUP BY det.cuentap, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
        ORDER BY det.cuentap ASC";
    }else{
        $sql = "SELECT DISTINCT 
        det.bpim,
        det.indicador_producto as indicador, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, 
        CASE WHEN det.area IS NULL THEN '' END as area,
        sum(det.valor) as valor  
        FROM tesoordenpago_det AS det, tesoordenpago AS cab 
        WHERE cab.id_orden = det.id_orden AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
        AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') AND cab.estado != 'R' AND det.bpim != '' 
        $strDependencia $strVigencia $strFuente $strSituacion $strArea
        GROUP BY det.bpim,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area";
    }
    $request = $con->select_all($sql);
    return $request;
}

function getPttoEgresoOrden($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea,$strTipo,$modo){
    if($modo=="funcionamiento"){
        $sql = "SELECT DISTINCT 
        det.cuentap as cuenta, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, 
        CASE WHEN det.area IS NULL THEN '' END as area,
        sum(det.valor) as valor  
        FROM tesoordenpago_det AS det 
        INNER JOIN tesoegresos AS cab ON det.id_orden = cab.id_orden
        WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
        AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado != 'N' AND cab.estado != 'R' AND det.bpim = '' 
        $strDependencia $strVigencia $strFuente $strSituacion $strTipo $strArea 
        GROUP BY det.cuentap, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
        ORDER BY det.cuentap ASC";
    }else{
        $sql = "SELECT DISTINCT 
        det.bpim,
        det.indicador_producto as indicador, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.codigo_vigenciag as vigencia_gasto, 
        det.medio_pago, 
        CASE WHEN det.area IS NULL THEN '' END as area,
        sum(det.valor) as valor  
        FROM tesoordenpago_det AS det 
        INNER JOIN tesoegresos AS cab ON det.id_orden = cab.id_orden
        WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
        AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado != 'N' AND cab.estado != 'R' AND det.bpim != '' 
        $strDependencia $strVigencia $strFuente $strSituacion $strArea 
        GROUP BY det.bpim, det.indicador_producto,det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area";
    }
    $request = $con->select_all($sql);
    return $request;
}

function getPttoEgresoNomina($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strTipo,$modo){
    if($modo=="funcionamiento"){
        $sql = "SELECT DISTINCT 
        det.cuentap as cuenta, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.vigencia_gasto, 
        det.medio_pago,
        sum(det.valordevengado) as valor  
        FROM tesoegresosnomina_det AS det
        INNER JOIN tesoegresosnomina AS cab ON det.id_egreso = cab.id_egreso
        WHERE (cab.vigencia = '$intVigenciaInicial' OR cab.vigencia = '$intVigenciaFinal')  AND cab.fecha 
        BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado = 'S'  AND det.bpin = '' 
        AND NOT(det.tipo='SE' OR det.tipo='PE' OR det.tipo='DS' OR det.tipo='RE' OR det.tipo='FS')
        $strDependencia $strVigencia $strFuente $strSituacion $strTipo
        GROUP BY det.cuentap, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago 
        ORDER BY det.cuentap ASC ";
    }else{
        $sql = "SELECT DISTINCT 
        det.bpin as bpim,
        det.indicador_producto as indicador, 
        det.fuente, 
        det.seccion_presupuestal, 
        det.vigencia_gasto, 
        det.medio_pago,
        sum(det.valordevengado) as valor  
        FROM tesoegresosnomina_det AS det
        INNER JOIN tesoegresosnomina AS cab ON det.id_egreso = cab.id_egreso
        WHERE (cab.vigencia = '$intVigenciaInicial' OR cab.vigencia = '$intVigenciaFinal')  AND cab.fecha 
        BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado = 'S'  AND det.bpin != '' 
        AND NOT(det.tipo='SE' OR det.tipo='PE' OR det.tipo='DS' OR det.tipo='RE' OR det.tipo='FS')
        $strDependencia $strVigencia $strFuente $strSituacion
        GROUP BY det.bpin,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago 
        ORDER BY det.cuentap ASC";
    }
    $request = $con->select_all($sql);
    return $request;
}
