<?php
    class EjecucionGastosPttoModel extends Mysql {
        function __construct(){
            parent::__construct();
        }

        public function selectInicial($con,$intVigenciaInicial,$intVigenciaFinal,$strDependencia, $strVigencia, $strFuente, $strSituacion, $strArea ,$strTipo,$modo){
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
                det.metas as meta,
                sum(det.valorcsf) as valorcsf, 
                sum(det.valorssf) as valorssf 
                FROM ccpproyectospresupuesto AS cab
                INNER JOIN ccpproyectospresupuesto_presupuesto AS det ON cab.id=det.codproyecto
                WHERE (cab.vigencia = '$intVigenciaInicial' OR cab.vigencia = '$intVigenciaFinal') 
                $strDependencia $strVigencia $strFuente $strSituacion
                GROUP BY cab.idunidadej,cab.codigo,det.id_fuente,det.indicador_producto,det.vigencia_gasto,det.area,det.metas";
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

        public function selectAdicion($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea,$strTipo,$modo){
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
                det.meta,
                CASE WHEN det.area IS NULL THEN '' END as area,
                sum(det.valor) as valor  
                FROM ccpet_adiciones det 
                WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
                AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim != ''
                $strDependencia $strVigencia $strFuente $strSituacion $strArea
                GROUP BY det.seccion_presupuestal, det.bpim, det.fuente, det.medio_pago, det.programatico, det.codigo_vigenciag, det.area,det.meta";
            }
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectReduccion($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea,$strTipo,$modo){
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
                det.meta,
                sum(det.valor) as valor   
                FROM ccpet_reducciones det
                WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
                AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim != ''
                $strDependencia $strVigencia $strFuente $strSituacion $strArea
                GROUP BY det.seccion_presupuestal, det.bpim, det.fuente, det.medio_pago, det.programatico, det.codigo_vigenciag, det.area,det.meta";
            }
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectTraslado($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea,$strTipo,$modo,$tipo){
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
                det.meta,
                sum(det.valor) as valor    
                FROM ccpet_traslados det
                WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') AND det.tipo = '$tipo'
                AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim != ''
                $strDependencia $strVigencia $strFuente $strSituacion $strArea
                GROUP BY det.seccion_presupuestal, det.bpim, det.fuente, det.medio_pago, det.programatico, det.codigo_vigenciag, det.area,det.meta";
            }
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectDisponibilidad($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea,$strTipo,$modo,$tipo){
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
                det.meta,
                sum(det.valor) as valor 
                FROM ccpetcdp_detalle AS det, ccpetcdp cab 
                WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.fecha 
                BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
                $strDependencia $strVigencia $strFuente $strSituacion $strArea $tipo AND det.bpim != '' 
                GROUP BY det.bpim,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area,det.meta 
                ORDER BY det.cuenta ASC";
            }
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectCompromisos($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea,$strTipo,$modo,$tipo){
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
                det.meta,
                sum(det.valor) as valor 
                FROM ccpetrp_detalle AS det, ccpetrp cab 
                WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.fecha 
                BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
                $strDependencia $strVigencia $strFuente $strSituacion $strArea $tipo AND det.bpim != '' 
                GROUP BY det.bpim,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area,det.meta";
            }

            $request = $con->select_all($sql);
            return $request;
        }

        public function selectNominaNueva($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea,$strTipo,$modo){
            if($modo=="funcionamiento"){
                $sql = "SELECT DISTINCT 
                det.cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, CASE WHEN det.area IS NULL THEN '' END as area,sum(det.valor) as valor  
                FROM ccpetrp_detalle AS det
                INNER JOIN ccpetrp AS cab ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
                INNER JOIN humnomina_aprobado AS HN ON cab.vigencia = HN.vigencia AND cab.consvigencia = HN.id_rp 
                WHERE  HN.estado != 'N'  AND cab.tipo_mov='201' AND det.tipo_mov='201'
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
                det.meta,
                CASE WHEN det.area IS NULL THEN '' END as area,
                sum(det.valor) as valor  
                FROM ccpetrp_detalle AS det
                INNER JOIN ccpetrp AS cab ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
                INNER JOIN humnomina_aprobado AS HN ON cab.vigencia = HN.vigencia AND cab.consvigencia = HN.id_rp 
                WHERE  HN.estado != 'N'  AND cab.tipo_mov='201' AND det.tipo_mov='201'
                AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
                $strDependencia $strVigencia $strFuente $strSituacion $strArea AND det.bpim != '' 
                GROUP BY det.bpim,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area,det.meta";
                
            }
            $request = $con->select_all($sql);
            foreach ($request as &$data) {
                if($modo=="funcionamiento"){
                    $sql = "SELECT DISTINCT 
                    coalesce(sum(det.valor),0) as valor   
                    FROM ccpetrp_detalle AS det
                    INNER JOIN ccpetrp AS cab ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
                    INNER JOIN humnomina_aprobado AS HN ON cab.vigencia = HN.vigencia AND cab.consvigencia = HN.id_rp 
                    WHERE HN.estado != 'N' AND cab.tipo_mov like '4%' AND det.tipo_mov like '4%'
                    AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
                    AND det.cuenta = '$data[cuenta]' AND det.codigo_vigenciag='$data[vigencia_gasto]' AND det.medio_pago = '$data[medio_pago]' AND det.area = '$data[area]'
                    GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
                    ORDER BY det.cuenta ASC";
                }else{
                    $sql = "SELECT DISTINCT 
                    coalesce(sum(det.valor),0) as valor  
                    FROM ccpetrp_detalle AS det
                    INNER JOIN ccpetrp AS cab ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
                    INNER JOIN humnomina_aprobado AS HN ON cab.vigencia = HN.vigencia AND cab.consvigencia = HN.id_rp  
                    WHERE HN.estado != 'N' AND cab.tipo_mov like '4%' AND det.tipo_mov like '4%'
                    AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
                    AND det.bpim = '$data[bpim]' AND det.codigo_vigenciag='$data[vigencia_gasto]' AND det.medio_pago = '$data[medio_pago]' 
                    AND det.area = '$data[area]' AND det.indicador_producto = '$data[indicador_producto]'
                    GROUP BY det.bpim,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area,det.meta";
                }
                $arrRev = $con->select($sql);
                $valor = empty($arrRev) ? 0 : $arrRev['valor'];
                $data['valor'] -=$valor; 
            }
            return $request;
        }

        public function selectOrdenPago($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea,$strTipo,$modo){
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
                AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') AND cab.estado != 'R'
                AND cab.estado != 'N' AND det.bpim = '' 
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
                det.meta,
                sum(det.valor) as valor  
                FROM tesoordenpago_det AS det, tesoordenpago AS cab 
                WHERE cab.id_orden = det.id_orden AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
                AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') AND cab.estado != 'R' 
                AND cab.estado != 'N' AND det.bpim != '' 
                $strDependencia $strVigencia $strFuente $strSituacion $strArea
                GROUP BY det.bpim,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area,det.meta";
            }
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectEgresoOrden($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea,$strTipo,$modo){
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
                det.meta,
                CASE WHEN det.area IS NULL THEN '' END as area,
                sum(det.valor) as valor  
                FROM tesoordenpago_det AS det 
                INNER JOIN tesoegresos AS cab ON det.id_orden = cab.id_orden
                WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
                AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado != 'N' AND cab.estado != 'R' AND det.bpim != '' 
                $strDependencia $strVigencia $strFuente $strSituacion $strArea 
                GROUP BY det.bpim, det.indicador_producto,det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area,det.meta";
            }
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectEgresoNomina($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strTipo,$modo){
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
                AND ( SUBSTRING(det.cuentap, 1, 3) = '2.1' OR SUBSTRING(det.cuentap, 1, 3) = '2.2' OR SUBSTRING(det.cuentap, 1, 3) = '2.4')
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
                det.meta,
                sum(det.valordevengado) as valor  
                FROM tesoegresosnomina_det AS det
                INNER JOIN tesoegresosnomina AS cab ON det.id_egreso = cab.id_egreso
                WHERE (cab.vigencia = '$intVigenciaInicial' OR cab.vigencia = '$intVigenciaFinal')  AND cab.fecha 
                BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado = 'S'  AND det.bpin != '' 
                AND NOT(det.tipo='SE' OR det.tipo='PE' OR det.tipo='DS' OR det.tipo='RE' OR det.tipo='FS')
                AND SUBSTRING(det.cuentap, 1, 3) = '2.3' 
                $strDependencia $strVigencia $strFuente $strSituacion
                GROUP BY det.bpin,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago,det.meta";
            }
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectCuentas($con,$arrFiltros,$modo){
            $strFechaInicial = $arrFiltros['fecha_inicial'];
            $strFechaFinal = $arrFiltros['fecha_final'];
            $fechaAnterior = DateTime::createFromFormat("Y-m-d",$strFechaInicial);
            $fechaAnterior->modify("-1 day");
            $strFechaInicialAnterior = date('Y-01-01');
            $strFechaFinalAnterior = $fechaAnterior->format("Y-m-d");
            $intVigenciaInicial = $arrFiltros['vigencia_inicial'];
            $intVigenciaFinal = $arrFiltros['vigencia_final'];
            $arrTipos = $arrFiltros['tipos'];
            $arrVigencias = $arrFiltros['vigencias'];
            $arrFuentes = $arrFiltros['fuentes'];
            $strVigencia=""; 
            $strVigenciaOtro = "";
            $strFuente=""; 
            $strFuenteOtro ="";
            $strTipo="";
            $strTipoOtro="";
            $strSituacion=$arrFiltros['medio_pago'] != "" ? "AND det.medio_pago = '$arrFiltros[medio_pago]'"  : ""; 
            $strArea= isset($arrFiltros['area']) ? " AND det.area = $arrFiltros[area]" :"";
            $strDependencia=" AND det.seccion_presupuestal = $arrFiltros[dependencia]";
            
            if(!empty($arrTipos)){
                $arrTipos = array_filter($arrTipos,function($e){return $e!="'2.3'";});
                $datos = implode(",",$arrTipos);
                $strTipo = " AND SUBSTRING(det.cuenta, 1, 3) IN ($datos)";
                $strTipoOtro = " AND SUBSTRING(det.cuentap, 1, 3) IN ($datos)";
            }
            if(!empty($arrVigencias)){
                $datos = implode(",",$arrVigencias);
                $strVigencia = " AND det.vigencia_gasto IN ($datos)";
                $strVigenciaOtro = " AND det.codigo_vigenciag IN ($datos)";
            }
            if(!empty($arrFuentes)){
                $datos = implode(",",$arrFuentes);
                $strFuente = " AND det.fuente IN ($datos)";
                $strFuenteOtro = " AND det.id_fuente IN ($datos)";
            }
            if($modo =="inversion"){
                $strDependenciaOtro = " AND cab.idunidadej = $arrFiltros[dependencia]";
                $arrInicial = $this->selectInicial($con,$intVigenciaInicial,$intVigenciaFinal,$strDependenciaOtro, $strVigencia, $strFuenteOtro, $strSituacion, $strArea ,$strTipo,$modo);
            }else{
                $arrInicial = $this->selectInicial($con,$intVigenciaInicial,$intVigenciaFinal,$strDependencia, $strVigencia, $strFuente, $strSituacion, $strArea ,$strTipo,$modo);
            }
            $arrAdicion = $this->selectAdicion($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo);
            $arrReduccion = $this->selectReduccion($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo);
            $arrCredito = $this->selectTraslado($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo,"C");
            $arrContracredito = $this->selectTraslado($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo,"R");
            $arrDisponibilidad = $this->selectDisponibilidad($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo,"201");
            $arrDisponibilidadLiberados = $this->selectDisponibilidad($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo,"4");
            $arrCompromisos = $this->selectCompromisos($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo,"201");
            $arrCompromisosLiberados = $this->selectCompromisos($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo,"4");
            $arrNominaNueva = $this->selectNominaNueva($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo);
            $arrOrdenPagos = $this->selectOrdenPago($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipoOtro,$modo);
            $arrEgresos = $this->selectEgresoOrden($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipoOtro,$modo);
            $arrEgresosNomina = $this->selectEgresoNomina($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strTipoOtro,$modo);

            $arrAdicionAnterior = $this->selectAdicion($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicialAnterior,$strFechaFinalAnterior,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo);
            $arrReduccionAnterior = $this->selectReduccion($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicialAnterior,$strFechaFinalAnterior,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo);
            $arrCreditoAnterior = $this->selectTraslado($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicialAnterior,$strFechaFinalAnterior,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo,"C");
            $arrContracreditoAnterior = $this->selectTraslado($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicialAnterior,$strFechaFinalAnterior,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo,"R");
            $arrDisponibilidadAnterior = $this->selectDisponibilidad($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicialAnterior,$strFechaFinalAnterior,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo,"201");
            $arrDisponibilidadLiberadosAnterior = $this->selectDisponibilidad($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicialAnterior,$strFechaFinalAnterior,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo,"4");
            $arrCompromisosAnterior = $this->selectCompromisos($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicialAnterior,$strFechaFinalAnterior,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo,"201");
            $arrCompromisosLiberadosAnterior = $this->selectCompromisos($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicialAnterior,$strFechaFinalAnterior,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo,"4");
            $arrNominaNuevaAnterior = $this->selectNominaNueva($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicialAnterior,$strFechaFinalAnterior,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipo,$modo);
            $arrOrdenPagosAnterior = $this->selectOrdenPago($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicialAnterior,$strFechaFinalAnterior,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipoOtro,$modo);
            $arrEgresosAnterior = $this->selectEgresoOrden($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicialAnterior,$strFechaFinalAnterior,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strTipoOtro,$modo);
            $arrEgresosNominaAnterior = $this->selectEgresoNomina($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicialAnterior,$strFechaFinalAnterior,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strTipoOtro,$modo);

            $arrObligacionesCuentas = [];
            $arrEgresosCuentas = [];
            $arrObligacionesCuentasAnterior = [];
            $arrEgresosCuentasAnterior = [];
            $arrBloque = [$arrNominaNueva,$arrOrdenPagos];
            foreach ($arrBloque as $bloque) { foreach ($bloque as $cuenta) { $arrObligacionesCuentas[] = $cuenta; } }

            $arrBloque = [$arrEgresos,$arrEgresosNomina];
            foreach ($arrBloque as $bloque) { foreach ($bloque as $cuenta) { $arrEgresosCuentas[] = $cuenta; } }

            $arrBloque = [$arrNominaNuevaAnterior,$arrOrdenPagosAnterior];
            foreach ($arrBloque as $bloque) { foreach ($bloque as $cuenta) { $arrObligacionesCuentasAnterior[] = $cuenta; } }

            $arrBloque = [$arrEgresosAnterior,$arrEgresosNominaAnterior];
            foreach ($arrBloque as $bloque) { foreach ($bloque as $cuenta) { $arrEgresosCuentasAnterior[] = $cuenta; } }
            $arrBloqueCuentas = [
                "inicial"=>$arrInicial,
                "adicion"=>$arrAdicion,
                "reduccion"=>$arrReduccion,
                "creditos"=>$arrCredito,
                "contracreditos"=>$arrContracredito,
                "disponibilidad"=>$arrDisponibilidad,
                "disponibilidad_liberados"=>$arrDisponibilidadLiberados,
                "compromisos"=>$arrCompromisos,
                "compromisos_liberados"=>$arrCompromisosLiberados,
                "obligaciones"=>$arrObligacionesCuentas,
                "egresos"=>$arrEgresosCuentas,
                "adicion_anterior"=>$arrAdicionAnterior,
                "reduccion_anterior"=>$arrReduccionAnterior,
                "creditos_anterior"=>$arrCreditoAnterior,
                "contracreditos_anterior"=>$arrContracreditoAnterior,
                "disponibilidad_anterior"=>$arrDisponibilidadAnterior,
                "disponibilidad_liberados_anterior"=>$arrDisponibilidadLiberadosAnterior,
                "compromisos_anterior"=>$arrCompromisosAnterior,
                "compromisos_liberados_anterior"=>$arrCompromisosLiberadosAnterior,
                "obligaciones_anterior"=>$arrObligacionesCuentasAnterior,
                "egresos_anterior"=>$arrEgresosCuentasAnterior,
            ];
            if($modo =="inversion"){
                return ["bloque"=>$arrBloqueCuentas,"cuentas"=>getCuentasGastosInversion()];
            }
            return $arrBloqueCuentas;
        }

        public function selectSeccionesPresupuestales(){
            $arrBases = getBases();
            $arrDependencias = [];
            foreach ($arrBases as $base) {
                $con = connectBase($base['base'], $base['usuario']);
                $sql = "SELECT id_seccion_presupuestal as codigo, nombre,id_unidad_ejecutora as seccion FROM pptoseccion_presupuestal WHERE estado='S'";
                $dependencias = $con->select_all($sql);
                foreach ($dependencias as $dependencia) {
                    $dependencia['unidad'] = $base['codigo']; 
                    array_push($arrDependencias,$dependencia);
                }
            }
            return $arrDependencias;
        }
        
        public function selectClasificadores($modo="cab",$clasificadores=[]){
            $rubros = [];
            if($modo=="cab"){
                $sql = "SELECT id,nombre FROM ccpet_clasificadorgastos_cab WHERE estado = 1";
                $rubros = $this->select_all($sql);
            }else{
                if(!empty($clasificadores)){
                    $clasificadores = implode(",",$clasificadores);
                    $sql = "SELECT rubros FROM ccpet_clasificadorgastos_det WHERE id_clasificador IN ($clasificadores) AND tipo ='C'";
                    $request = $this->select_all($sql);
                    foreach ($request as $data) {
                        $rubros[] = $data['rubros'];
                    }
                }
            }
            return $rubros;
        }
    }
?>
