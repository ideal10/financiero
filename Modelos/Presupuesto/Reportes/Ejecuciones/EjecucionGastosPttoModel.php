<?php
    class EjecucionGastosPttoModel extends Mysql {
        private $vigencia; 

        function __construct(){
            parent::__construct();
            $this->vigencia = getVigenciaActual();
        }

        public function selectInicial($con,$filtros,$modo){
            if($modo=="funcionamiento"){
                $sql = "SELECT det.cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.vigencia_gasto, 
                det.medio_pago, 
                CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,
                sum(det.valor) as valor 
                FROM ccpetinicialgastosfun det
                WHERE (vigencia = '$filtros[vigencia_inicial]' OR vigencia = '$filtros[vigencia_final]')
                $filtros[dependencia] $filtros[vigencias] $filtros[fuentes] $filtros[medio_pago] $filtros[area] $filtros[tipos]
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
                CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,
                cab.nombre,
                det.metas as meta,
                sum(det.valorcsf) as valorcsf, 
                sum(det.valorssf) as valorssf 
                FROM ccpproyectospresupuesto AS cab
                INNER JOIN ccpproyectospresupuesto_presupuesto AS det ON cab.id=det.codproyecto
                WHERE (cab.vigencia = '$filtros[vigencia_inicial]' OR cab.vigencia = '$filtros[vigencia_final]') 
                AND cab.estado = 'S' AND det.estado = 'S'
                $filtros[dependencia_otro] $filtros[vigencias] $filtros[fuentes_otro] $filtros[medio_pago] $filtros[area]
                $filtros[sectores_otro] $filtros[programas_otro] $filtros[productos_otro] $filtros[indicadores_otro] $filtros[metas_otro] 
                GROUP BY cab.idunidadej,cab.codigo,det.id_fuente,det.medio_pago,det.indicador_producto,det.vigencia_gasto,det.area,det.metas";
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

        public function selectAdicion($con,$filtros,$modo,$anterior=false){
            $strFechaInicial = $anterior ? $filtros['fecha_inicial_anterior'] : $filtros['fecha_inicial'];
            $strFechaFinal = $anterior ? $filtros['fecha_final_anterior'] : $filtros['fecha_final'];
            if($modo=="funcionamiento"){
                $sql = "SELECT det.cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, 
                CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,
                sum(det.valor) as valor  
                FROM ccpet_adiciones det 
                WHERE det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim = ''
                $filtros[dependencia] $filtros[vigencias_otro] $filtros[fuentes] $filtros[medio_pago] $filtros[area] $filtros[tipos]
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
                CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,
                sum(det.valor) as valor  
                FROM ccpet_adiciones det 
                WHERE  det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim != ''
                
                $filtros[dependencia] $filtros[vigencias_otro] $filtros[fuentes] $filtros[medio_pago] $filtros[area]
                $filtros[sectores] $filtros[programas] $filtros[productos] $filtros[indicadores] $filtros[metas]
                GROUP BY det.seccion_presupuestal, det.bpim, det.fuente, det.medio_pago, det.programatico, det.codigo_vigenciag, det.area,det.meta";
            }
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectReduccion($con,$filtros,$modo,$anterior=false){
            $strFechaInicial = $anterior ? $filtros['fecha_inicial_anterior'] : $filtros['fecha_inicial'];
            $strFechaFinal = $anterior ? $filtros['fecha_final_anterior'] : $filtros['fecha_final'];
            if($modo=="funcionamiento"){
                $sql = "SELECT det.cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, 
                CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,
                sum(det.valor) as valor 
                FROM ccpet_reducciones det
                WHERE det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim = '' 
                $filtros[dependencia] $filtros[vigencias_otro] $filtros[fuentes] $filtros[medio_pago] $filtros[area]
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
                CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,
                det.meta,
                sum(det.valor) as valor   
                FROM ccpet_reducciones det
                WHERE det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim != ''
                $filtros[dependencia] $filtros[vigencias_otro] $filtros[fuentes] $filtros[medio_pago] $filtros[area]
                $filtros[sectores] $filtros[programas] $filtros[productos] $filtros[indicadores] $filtros[metas]
                GROUP BY det.seccion_presupuestal, det.bpim, det.fuente, det.medio_pago, det.programatico, det.codigo_vigenciag, det.area,det.meta";
            }
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectTraslado($con,$filtros,$modo,$tipo,$anterior=false){
            $strFechaInicial = $anterior ? $filtros['fecha_inicial_anterior'] : $filtros['fecha_inicial'];
            $strFechaFinal = $anterior ? $filtros['fecha_final_anterior'] : $filtros['fecha_final'];
            if($modo=="funcionamiento"){
                $sql = "SELECT det.cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, 
                CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,
                sum(det.valor) as valor  
                FROM ccpet_traslados det
                
                WHERE det.tipo = '$tipo' AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim = ''
                
                $filtros[dependencia] $filtros[vigencias_otro] $filtros[fuentes] $filtros[medio_pago] $filtros[area] $filtros[tipos]
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area,det.tipo 
                ORDER BY det.cuenta ASC";
            }else{
                $sql = "SELECT 
                det.bpim,
                det.programatico as indicador, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, 
                CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,
                det.meta,
                sum(det.valor) as valor  
                FROM ccpet_traslados det
                WHERE det.tipo = '$tipo' AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim != ''
                $filtros[dependencia] $filtros[vigencias_otro] $filtros[fuentes] $filtros[medio_pago] $filtros[area]
                $filtros[sectores] $filtros[programas] $filtros[productos] $filtros[indicadores] $filtros[metas]
                GROUP BY det.seccion_presupuestal, det.bpim, det.fuente,det.medio_pago, det.programatico, det.codigo_vigenciag, det.area,det.meta";
            }
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectDisponibilidad($con,$filtros,$modo,$tipo,$anterior=false){
            $strFechaInicial = $anterior ? $filtros['fecha_inicial_anterior'] : $filtros['fecha_inicial'];
            $strFechaFinal = $anterior ? $filtros['fecha_final_anterior'] : $filtros['fecha_final'];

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
                det.medio_pago,CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,sum(det.valor) as valor 
                FROM ccpetcdp_detalle AS det, ccpetcdp cab 
                WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.fecha 
                BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim = '' 
                $filtros[dependencia] $filtros[vigencias_otro] $filtros[fuentes] $filtros[medio_pago] $filtros[area] $filtros[tipos] $tipo 
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago 
                ORDER BY det.cuenta ASC";
            }else{
                $sql = "SELECT DISTINCT  det.bpim,
                det.indicador_producto as indicador, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, 
                CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,
                det.meta,
                sum(det.valor) as valor 
                FROM ccpetcdp_detalle AS det, ccpetcdp cab 
                WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.fecha 
                BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim != '' 
                $filtros[dependencia] $filtros[vigencias_otro] $filtros[fuentes] $filtros[medio_pago] $filtros[area]
                $filtros[sectores_otro] $filtros[programas_otro] $filtros[productos_otro] $filtros[indicadores_otro] $filtros[metas] $tipo 
                GROUP BY det.bpim,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago,det.meta 
                ORDER BY det.cuenta ASC";
            }
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectCompromisos($con,$filtros,$modo,$tipo,$anterior=false){
            $strFechaInicial = $anterior ? $filtros['fecha_inicial_anterior'] : $filtros['fecha_inicial'];
            $strFechaFinal = $anterior ? $filtros['fecha_final_anterior'] : $filtros['fecha_final'];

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
                det.medio_pago,CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,sum(det.valor) as valor 
                FROM ccpetrp_detalle AS det, ccpetrp cab 
                WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.fecha 
                BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim = ''
                $filtros[dependencia] $filtros[vigencias_otro] $filtros[fuentes] $filtros[medio_pago] $filtros[area] $filtros[tipos] $tipo
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago 
                ORDER BY det.cuenta ASC";
            }else{
                $sql = "SELECT DISTINCT  
                det.bpim,
                det.indicador_producto as indicador, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, 
                CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,
                det.meta,
                sum(det.valor) as valor 
                FROM ccpetrp_detalle AS det, ccpetrp cab 
                WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.fecha 
                BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim != '' 
                $filtros[dependencia] $filtros[vigencias_otro] $filtros[fuentes] $filtros[medio_pago] $filtros[area] 
                $filtros[sectores_otro] $filtros[programas_otro] $filtros[productos_otro] $filtros[indicadores_otro] $filtros[metas] $tipo
                GROUP BY det.bpim,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago,det.meta";
            }

            $request = $con->select_all($sql);
            return $request;
        }

        public function selectNominaNueva($con,$filtros,$modo,$anterior=false){
            $strFechaInicial = $anterior ? $filtros['fecha_inicial_anterior'] : $filtros['fecha_inicial'];
            $strFechaFinal = $anterior ? $filtros['fecha_final_anterior'] : $filtros['fecha_final'];

            if($modo=="funcionamiento"){
                $sql = "SELECT DISTINCT 
                det.cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,sum(det.valor) as valor  
                FROM ccpetrp_detalle AS det
                INNER JOIN ccpetrp AS cab ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
                INNER JOIN humnomina_aprobado AS HN ON cab.vigencia = HN.vigencia AND cab.consvigencia = HN.id_rp 
                WHERE  HN.estado != 'N'  AND cab.tipo_mov='201' AND det.tipo_mov='201'
                AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim = '' 
                $filtros[dependencia] $filtros[vigencias_otro] $filtros[fuentes] $filtros[medio_pago] $filtros[area] $filtros[tipos] 
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago 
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
                CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,
                sum(det.valor) as valor  
                FROM ccpetrp_detalle AS det
                INNER JOIN ccpetrp AS cab ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
                INNER JOIN humnomina_aprobado AS HN ON cab.vigencia = HN.vigencia AND cab.consvigencia = HN.id_rp 
                WHERE  HN.estado != 'N'  AND cab.tipo_mov='201' AND det.tipo_mov='201'
                AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'  
                $filtros[dependencia] $filtros[vigencias_otro] $filtros[fuentes] $filtros[medio_pago] $filtros[area]
                $filtros[sectores_otro] $filtros[programas_otro] $filtros[productos_otro] $filtros[indicadores_otro] $filtros[metas] AND det.bpim != '' 
                GROUP BY det.bpim,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago,det.meta";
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
                    AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
                    AND det.cuenta = '$data[cuenta]' AND det.codigo_vigenciag='$data[vigencia_gasto]' AND det.medio_pago = '$data[medio_pago]' AND det.area = '$data[area]'
                    AND det.fuente = '$data[fuente]' AND det.seccion_presupuestal = '$data[seccion_presupuestal]' 
                    GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago 
                    ORDER BY det.cuenta ASC";
                }else{
                    $sql = "SELECT DISTINCT 
                    coalesce(sum(det.valor),0) as valor  
                    FROM ccpetrp_detalle AS det
                    INNER JOIN ccpetrp AS cab ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
                    INNER JOIN humnomina_aprobado AS HN ON cab.vigencia = HN.vigencia AND cab.consvigencia = HN.id_rp  
                    WHERE HN.estado != 'N' AND cab.tipo_mov like '4%' AND det.tipo_mov like '4%'
                    AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
                    AND det.bpim = '$data[bpim]' AND det.codigo_vigenciag='$data[vigencia_gasto]' AND det.medio_pago = '$data[medio_pago]' 
                    AND det.area = '$data[area]' AND det.indicador_producto = '$data[indicador]' AND det.meta = '$data[meta]' AND det.fuente = '$data[fuente]'
                    AND det.fuente = '$data[fuente]' AND det.seccion_presupuestal = '$data[seccion_presupuestal]' 
                    GROUP BY det.bpim,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago,det.meta";
                }
                $arrRev = $con->select($sql);
                $valor = empty($arrRev) ? 0 : $arrRev['valor'];
                $data['valor'] -=$valor; 
            }
            return $request;
        }

        public function selectOrdenPago($con,$filtros,$modo,$anterior=false){
            $strFechaInicial = $anterior ? $filtros['fecha_inicial_anterior'] : $filtros['fecha_inicial'];
            $strFechaFinal = $anterior ? $filtros['fecha_final_anterior'] : $filtros['fecha_final'];

            if($modo=="funcionamiento"){
                $sql = "SELECT DISTINCT 
                det.cuentap as cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, 
                CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,
                sum(det.valor) as valor  
                FROM tesoordenpago_det AS det, tesoordenpago AS cab 
                WHERE cab.id_orden = det.id_orden AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado != 'R'
                AND cab.estado != 'N' AND det.bpim = '' 
                $filtros[dependencia] $filtros[vigencias_otro] $filtros[fuentes] $filtros[medio_pago] $filtros[area] $filtros[tipos_otro] 
                GROUP BY det.cuentap, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago
                ORDER BY det.cuentap ASC";
            }else{
                $sql = "SELECT DISTINCT 
                det.bpim,
                det.indicador_producto as indicador, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, 
                CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,
                det.meta,
                sum(det.valor) as valor  
                FROM tesoordenpago_det AS det, tesoordenpago AS cab 
                WHERE cab.id_orden = det.id_orden AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
                AND cab.estado != 'R' AND cab.estado != 'N' AND det.bpim != '' 
                $filtros[dependencia] $filtros[vigencias_otro] $filtros[fuentes] $filtros[medio_pago] $filtros[area]
                $filtros[sectores_otro] $filtros[programas_otro] $filtros[productos_otro] $filtros[indicadores_otro] $filtros[metas]
                GROUP BY det.bpim,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago,det.meta";
            }
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectEgresoOrden($con,$filtros,$modo,$anterior=false){
            $strFechaInicial = $anterior ? $filtros['fecha_inicial_anterior'] : $filtros['fecha_inicial'];
            $strFechaFinal = $anterior ? $filtros['fecha_final_anterior'] : $filtros['fecha_final'];

            $vigencia_ini = explode("-",$strFechaInicial)[0];
            $vigencia_fin = explode("-",$strFechaFinal)[0];

            if($modo=="funcionamiento"){
                $sql = "SELECT DISTINCT 
                det.cuentap as cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, 
                CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,
                sum(det.valor) as valor  
                FROM tesoordenpago_det AS det 
                INNER JOIN tesoegresos AS cab ON det.id_orden = cab.id_orden
                WHERE (det.vigencia = '$vigencia_ini' OR det.vigencia = '$vigencia_fin') AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado != 'N' AND cab.estado != 'R' AND det.bpim = '' 
                $filtros[dependencia] $filtros[vigencias_otro] $filtros[fuentes] $filtros[medio_pago] $filtros[area] $filtros[tipos_otro] 
                GROUP BY det.cuentap, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago 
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
                CASE WHEN det.area IS NULL THEN '' ELSE det.area END as area,
                sum(det.valor) as valor  
                FROM tesoordenpago_det AS det 
                INNER JOIN tesoegresos AS cab ON det.id_orden = cab.id_orden
                WHERE (det.vigencia = '$vigencia_ini' OR det.vigencia = '$vigencia_fin') AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado != 'N' AND cab.estado != 'R' AND det.bpim != '' 
                $filtros[dependencia] $filtros[vigencias_otro] $filtros[fuentes] $filtros[medio_pago] $filtros[area]
                $filtros[sectores_otro] $filtros[programas_otro] $filtros[productos_otro] $filtros[indicadores_otro] $filtros[metas]
                GROUP BY det.bpim, det.indicador_producto,det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago,det.meta";
            }
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectEgresoNomina($con,$filtros,$modo,$anterior=false){
            $strFechaInicial = $anterior ? $filtros['fecha_inicial_anterior'] : $filtros['fecha_inicial'];
            $strFechaFinal = $anterior ? $filtros['fecha_final_anterior'] : $filtros['fecha_final'];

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
                WHERE cab.fecha  BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado = 'S'  AND det.bpin = '' 
                AND NOT(det.tipo='SE' OR det.tipo='PE' OR det.tipo='DS' OR det.tipo='RE' OR det.tipo='FS')
                $filtros[dependencia] $filtros[vigencias] $filtros[fuentes] $filtros[medio_pago] $filtros[area] $filtros[tipos_otro] 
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
                WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado = 'S'  AND det.bpin != '' 
                AND NOT(det.tipo='SE' OR det.tipo='PE' OR det.tipo='DS' OR det.tipo='RE' OR det.tipo='FS') AND SUBSTRING(det.cuentap, 1, 3) = '2.3' 
                $filtros[dependencia] $filtros[vigencias] $filtros[fuentes] $filtros[medio_pago] $filtros[area] 
                $filtros[sectores_otro] $filtros[programas_otro] $filtros[productos_otro] $filtros[indicadores_otro] $filtros[metas]
                GROUP BY det.bpin,det.indicador_producto, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago,det.meta";
            }
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectCuentas($con,$arrFiltros,$modo){
            $strFechaInicial = $arrFiltros['fecha_inicial'];
            $fechaAnterior = DateTime::createFromFormat("Y-m-d",$strFechaInicial);
            $fechaAnterior->modify("-1 day");
            $anioInicial = explode("-",$strFechaInicial)[0];
            $strFechaInicialAnterior = $anioInicial."-01-01";
            $strFechaFinalAnterior = $fechaAnterior->format("Y-m-d");
            $arrFiltros['fecha_inicial_anterior'] = $strFechaInicialAnterior;
            $arrFiltros['fecha_final_anterior'] = $strFechaFinalAnterior;
            $arrFiltros['dependencia_otro'] = " AND cab.idunidadej = $arrFiltros[dependencia]";
            $arrFiltros['dependencia']=" AND det.seccion_presupuestal = $arrFiltros[dependencia]";

            $arrFiltros['medio_pago'] = $arrFiltros['medio_pago'] != "" ? "AND det.medio_pago = '$arrFiltros[medio_pago]'" : ""; 
            if (!empty($arrFiltros['areas']) && is_array($arrFiltros['areas'])) {
                $datos = implode(",", $arrFiltros['areas']);
                $arrFiltros['area'] = " AND det.area IN ($datos)";
            } else if (isset($arrFiltros['area']) && $arrFiltros['area'] !== "") {
                $arrFiltros['area'] = " AND det.area = $arrFiltros[area]";
            } else {
                $arrFiltros['area'] = "";
            }
            
            if(!empty($arrFiltros['tipos'])){
                $arrTipos = array_filter($arrFiltros['tipos'],function($e){return $e!="'2.3'";});
                if (!empty($arrTipos)) {
                    $datos = implode(",",$arrTipos);
                    $arrFiltros['tipos'] = " AND SUBSTRING(det.cuenta, 1, 3) IN ($datos)";
                    $arrFiltros['tipos_otro'] = " AND SUBSTRING(det.cuentap, 1, 3) IN ($datos)";
                } else {
                    $arrFiltros['tipos'] = "";
                    $arrFiltros['tipos_otro'] = "";
                }
            }else{
                $arrFiltros['tipos'] = "";
                $arrFiltros['tipos_otro'] = "";
            }

            if(!empty($arrFiltros['vigencias'])){
                $datos = implode(",",$arrFiltros['vigencias']);
                $arrFiltros['vigencias'] = " AND det.vigencia_gasto IN ($datos)";
                $arrFiltros['vigencias_otro'] = " AND det.codigo_vigenciag IN ($datos)";
            }else{
                $arrFiltros['vigencias'] = "";
                $arrFiltros['vigencias_otro'] = "";
            }

            if(!empty($arrFiltros['fuentes'])){
                $datos = implode(",",$arrFiltros['fuentes']);
                $arrFiltros['fuentes'] = " AND det.fuente IN ($datos)";
                $arrFiltros['fuentes_otro'] = " AND det.id_fuente IN ($datos)";
            }else{
                $arrFiltros['fuentes'] = "";
                $arrFiltros['fuentes_otro'] = "";
            }

            if(!empty($arrFiltros['sectores'])){
                $datos = implode(",",$arrFiltros['sectores']);
                $arrFiltros['sectores'] = " AND SUBSTRING(det.programatico, 1, 2) IN ($datos)";
                $arrFiltros['sectores_otro'] = " AND SUBSTRING(det.indicador_producto, 1, 2) IN ($datos)";
            }else{
                $arrFiltros['sectores'] = "";
                $arrFiltros['sectores_otro'] = "";
            }

            if(!empty($arrFiltros['programas'])){
                $datos = implode(",",$arrFiltros['programas']);
                $arrFiltros['programas'] = " AND SUBSTRING(det.programatico, 1, 4) IN ($datos)";
                $arrFiltros['programas_otro'] = " AND SUBSTRING(det.indicador_producto, 1, 4) IN ($datos)";
            }else{
                $arrFiltros['programas'] = "";
                $arrFiltros['programas_otro'] = "";
            }

            if(!empty($arrFiltros['productos'])){
                $datos = implode(",",$arrFiltros['productos']);
                $arrFiltros['productos'] = " AND SUBSTRING(det.programatico, 1, 7) IN ($datos)";
                $arrFiltros['productos_otro'] = " AND SUBSTRING(det.indicador_producto, 1, 7) IN ($datos)";
            }else{
                $arrFiltros['productos'] = "";
                $arrFiltros['productos_otro'] = "";
            }

            if(!empty($arrFiltros['indicadores'])){
                $datos = implode(",",$arrFiltros['indicadores']);
                $arrFiltros['indicadores'] = " AND det.programatico IN ($datos)";
                $arrFiltros['indicadores_otro'] = " AND det.indicador_producto IN ($datos)";
            }else{
                $arrFiltros['indicadores'] = "";
                $arrFiltros['indicadores_otro'] = "";
            }

            if(!empty($arrFiltros['metas'])){
                $datos = implode(",",$arrFiltros['metas']);
                $arrFiltros['metas'] = " AND det.meta IN ($datos)";
                $arrFiltros['metas_otro'] = " AND det.metas IN ($datos)";
            }else{
                $arrFiltros['metas'] = "";
                $arrFiltros['metas_otro'] = "";
            }


            if($modo =="inversion"){
                $arrInicial = $this->selectInicial($con,$arrFiltros,$modo);
            }else{
                $arrInicial = $this->selectInicial($con,$arrFiltros,$modo);
            }

            $arrAdicion = $this->selectAdicion($con,$arrFiltros,$modo);
            $arrReduccion = $this->selectReduccion($con,$arrFiltros,$modo);
            $arrCredito = $this->selectTraslado($con,$arrFiltros,$modo,"C");
            $arrContracredito = $this->selectTraslado($con,$arrFiltros,$modo,"R");
            $arrDisponibilidad = $this->selectDisponibilidad($con,$arrFiltros,$modo,"201");
            $arrDisponibilidadLiberados = $this->selectDisponibilidad($con,$arrFiltros,$modo,"4");
            $arrCompromisos = $this->selectCompromisos($con,$arrFiltros,$modo,"201");
            $arrCompromisosLiberados = $this->selectCompromisos($con,$arrFiltros,$modo,"4");
            $arrNominaNueva = $this->selectNominaNueva($con,$arrFiltros,$modo);
            $arrOrdenPagos = $this->selectOrdenPago($con,$arrFiltros,$modo);
            $arrEgresos = $this->selectEgresoOrden($con,$arrFiltros,$modo);
            $arrEgresosNomina = $this->selectEgresoNomina($con,$arrFiltros,$modo);

            $arrAdicionAnterior = $this->selectAdicion($con,$arrFiltros,$modo,true);
            $arrReduccionAnterior = $this->selectReduccion($con,$arrFiltros,$modo,true);
            $arrCreditoAnterior = $this->selectTraslado($con,$arrFiltros,$modo,"C",true);
            $arrContracreditoAnterior = $this->selectTraslado($con,$arrFiltros,$modo,"R",true);
            $arrDisponibilidadAnterior = $this->selectDisponibilidad($con,$arrFiltros,$modo,"201",true);
            $arrDisponibilidadLiberadosAnterior = $this->selectDisponibilidad($con,$arrFiltros,$modo,"4",true);
            $arrCompromisosAnterior = $this->selectCompromisos($con,$arrFiltros,$modo,"201",true);
            $arrCompromisosLiberadosAnterior = $this->selectCompromisos($con,$arrFiltros,$modo,"4",true);
            $arrNominaNuevaAnterior = $this->selectNominaNueva($con,$arrFiltros,$modo,true);
            $arrOrdenPagosAnterior = $this->selectOrdenPago($con,$arrFiltros,$modo,true);
            $arrEgresosAnterior = $this->selectEgresoOrden($con,$arrFiltros,$modo,true);
            $arrEgresosNominaAnterior = $this->selectEgresoNomina($con,$arrFiltros,$modo,true);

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

            return $arrBloqueCuentas;
        }

        public function selectVistasEjecucionGastos($con, $arrFiltros){

            $fechaInicial = $arrFiltros['fecha_inicial'];
            $fechaFinal = $arrFiltros['fecha_final'];

            $vigenciaInicial = explode("-", $fechaInicial)[0];
            $vigenciaFinal = explode("-", $fechaFinal)[0];

            $sql = "SELECT
                v.movimiento,
                v.fecha,
                v.vigencia,
                v.cuenta,
                c.nombre AS nombre_cuenta,
                v.bpim,
                v.indicador,
                v.fuente,
                f.nombre AS nombre_fuente,
                v.seccion_presupuestal,
                v.vigencia_gasto,
                v.medio_pago,
                v.area,
                v.meta,
                SUM(v.valor) AS valor

            FROM vw_ejecucion_gastos v

            LEFT JOIN ccpet_fuentes_cuipo f
                ON TRIM(f.codigo_fuente) = TRIM(v.fuente)

            LEFT JOIN cuentasgastosccpetseleccionadas c
                ON TRIM(c.codigo) = TRIM(v.cuenta)

            WHERE (
                (
                    v.movimiento = 'INICIAL'
                    AND v.vigencia IN ('$vigenciaInicial', '$vigenciaFinal')
                )
                OR
                (
                    v.movimiento != 'INICIAL'
                    AND v.fecha BETWEEN '$fechaInicial' AND '$fechaFinal'
                    AND (
                        v.movimiento != 'EGRESO'
                        OR v.vigencia IN ('$vigenciaInicial', '$vigenciaFinal')
                    )
                )
            )";

            if (!empty($arrFiltros['vigencias'])) {

                $vigencias = array_map(function($valor){
                    return "'" . preg_replace('/[^0-9]/', '', (string)$valor) . "'";
                }, $arrFiltros['vigencias']);

                $sql .= " AND v.vigencia_gasto IN (" . implode(",", $vigencias) . ")";
            }

            if (!empty($arrFiltros['dependencias'])) {

                $dependencias = array_map(function($valor){
                    return "'" . preg_replace('/[^0-9]/', '', (string)$valor) . "'";
                }, $arrFiltros['dependencias']);

                $sql .= " AND v.seccion_presupuestal IN (" . implode(",", $dependencias) . ")";
            }

            if (!empty($arrFiltros['fuentes'])) {

                $fuentes = array_map(function($valor){
                    return "'" . preg_replace('/[^0-9.]/', '', (string)$valor) . "'";
                }, $arrFiltros['fuentes']);

                $sql .= " AND TRIM(v.fuente) IN (" . implode(",", $fuentes) . ")";
            }

            if (!empty($arrFiltros['medio_pago'])) {

                $medioPago = addslashes($arrFiltros['medio_pago']);

                $sql .= " AND v.medio_pago = '$medioPago'";
            }

            if (!empty($arrFiltros['areas']) && is_array($arrFiltros['areas'])) {
                $areas = array_map(function($valor){
                    return "'" . addslashes(trim((string)$valor, "'")) . "'";
                }, $arrFiltros['areas']);
                $sql .= " AND v.area IN (" . implode(",", $areas) . ")";
            } else if (isset($arrFiltros['area']) && $arrFiltros['area'] !== '') {

                $area = addslashes(trim((string)$arrFiltros['area'], "'"));

                $sql .= " AND v.area = '$area'";
            }

            if (!empty($arrFiltros['tipos'])) {
                $tiposLimpios = array_map(function($valor){
                    return trim((string)$valor, "'");
                }, $arrFiltros['tipos']);

                $incluyeInversion = in_array('2.3', $tiposLimpios, true);
                $tiposFuncionamiento = array_values(array_filter($tiposLimpios, function($valor){
                    return $valor !== '2.3';
                }));

                if ($incluyeInversion && empty($tiposFuncionamiento)) {
                    $sql .= " AND v.bpim != ''";
                } elseif (!$incluyeInversion && !empty($tiposFuncionamiento)) {
                    $tiposSql = array_map(function($valor){
                        return "'" . addslashes($valor) . "'";
                    }, $tiposFuncionamiento);
                    $sql .= " AND v.bpim = '' AND SUBSTRING(v.cuenta, 1, 3) IN (" . implode(",", $tiposSql) . ")";
                } elseif ($incluyeInversion && !empty($tiposFuncionamiento)) {
                    $tiposSql = array_map(function($valor){
                        return "'" . addslashes($valor) . "'";
                    }, $tiposFuncionamiento);
                    $sql .= " AND (v.bpim != '' OR SUBSTRING(v.cuenta, 1, 3) IN (" . implode(",", $tiposSql) . "))";
                }
            }

            if (!empty($arrFiltros['sectores']) && is_array($arrFiltros['sectores'])) {
                $sectores = array_map(function($valor){
                    return "'" . addslashes(trim((string)$valor, "'")) . "'";
                }, $arrFiltros['sectores']);
                $sql .= " AND (v.bpim = '' OR SUBSTRING(v.indicador, 1, 2) IN (" . implode(",", $sectores) . "))";
            }

            if (!empty($arrFiltros['programas']) && is_array($arrFiltros['programas'])) {
                $programas = array_map(function($valor){
                    return "'" . addslashes(trim((string)$valor, "'")) . "'";
                }, $arrFiltros['programas']);
                $sql .= " AND (v.bpim = '' OR SUBSTRING(v.indicador, 1, 4) IN (" . implode(",", $programas) . "))";
            }

            if (!empty($arrFiltros['productos']) && is_array($arrFiltros['productos'])) {
                $productos = array_map(function($valor){
                    return "'" . addslashes(trim((string)$valor, "'")) . "'";
                }, $arrFiltros['productos']);
                $sql .= " AND (v.bpim = '' OR SUBSTRING(v.indicador, 1, 7) IN (" . implode(",", $productos) . "))";
            }

            if (!empty($arrFiltros['indicadores']) && is_array($arrFiltros['indicadores'])) {
                $indicadores = array_map(function($valor){
                    return "'" . addslashes(trim((string)$valor, "'")) . "'";
                }, $arrFiltros['indicadores']);
                $sql .= " AND (v.bpim = '' OR v.indicador IN (" . implode(",", $indicadores) . "))";
            }

            if (!empty($arrFiltros['metas']) && is_array($arrFiltros['metas'])) {
                $metas = array_map(function($valor){
                    return "'" . addslashes(trim((string)$valor, "'")) . "'";
                }, $arrFiltros['metas']);
                $sql .= " AND (v.bpim = '' OR v.meta IN (" . implode(",", $metas) . "))";
            }

            $sql .= "
            GROUP BY
                v.movimiento,
                v.fecha,
                v.vigencia,
                v.cuenta,
                c.nombre,
                v.bpim,
                v.indicador,
                v.fuente,
                f.nombre,
                v.seccion_presupuestal,
                v.vigencia_gasto,
                v.medio_pago,
                v.area,
                v.meta";

            return $con->select_all($sql);
        }

        public function selectRecaudosPorFuente($con, $arrFiltros){

            $fechaInicial = $arrFiltros['fecha_inicial'];
            $fechaFinal = $arrFiltros['fecha_final'];
            $vigenciaInicial = intval(explode("-", $fechaInicial)[0]);
            $vigenciaFinal = intval(explode("-", $fechaFinal)[0]);

            $sql = "SELECT
                        DATE_FORMAT(fecha_movimiento, '%Y-%m') AS mes,
                        TRIM(fuente) AS fuente,
                        SUM(valor) AS recaudo
                    FROM vw_ejecucion_ingresos
                    WHERE tipo_movimiento = 'RECAUDO'
                    AND vigencia IN ('$vigenciaInicial', '$vigenciaFinal')
                    AND fecha_movimiento BETWEEN '$fechaInicial' AND '$fechaFinal'
                    AND fuente IS NOT NULL
                    AND TRIM(fuente) <> ''
                    GROUP BY
                        DATE_FORMAT(fecha_movimiento, '%Y-%m'),
                        TRIM(fuente)
                    ORDER BY mes";

            return $con->select_all($sql);
        }

    }
?>