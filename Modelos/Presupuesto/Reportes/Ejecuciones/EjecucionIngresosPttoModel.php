<?php
    class EjecucionIngresosPttoModel extends Mysql {
        public function __construct(){
            parent::__construct();
        }

        public function selectInicial($con,$intVigenciaInicial,$intVigenciaFinal,$strDependencia, $strVigencia, $strFuente, $strSituacion){

            $sql = "SELECT det.cuenta, 
            det.fuente, 
            det.seccion_presupuestal, 
            det.vigencia_gasto, 
            det.medio_pago, 
            sum(det.valor) as valor 
            FROM ccpetinicialing det
            WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal')
            $strDependencia $strVigencia $strFuente $strSituacion
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago
            ORDER BY det.cuenta ASC";

            $request = $con->select_all($sql);
            return $request;
        }

        public function selectAdicion($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            $sql = "SELECT det.cuenta, 
            det.fuente, 
            det.seccion_presupuestal, 
            det.codigo_vigenciag as vigencia_gasto, 
            det.medio_pago, 
            det.clasificador,
            sum(det.valor) as valor  
            FROM ccpet_adiciones det 
            
            WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
            AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim = '' AND det.tipo_cuenta = 'I'
            
            $strDependencia $strVigencia $strFuente $strSituacion
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago,det.clasificador 
            ORDER BY det.cuenta ASC";
            
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectReduccion($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            $sql = "SELECT det.cuenta, 
            det.fuente, 
            det.seccion_presupuestal, 
            det.codigo_vigenciag as vigencia_gasto, 
            det.medio_pago,
            sum(det.valor) as valor 
            FROM ccpet_reducciones det
            
            WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
            AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.bpim = '' AND det.tipo_cuenta = 'I'
            
            $strDependencia $strVigencia $strFuente $strSituacion
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago
            ORDER BY det.cuenta ASC";
            
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectReservas($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            $sql = "SELECT det.rubro as cuenta, 
            det.vigencia_gasto, 
            det.clasificacion as seccion_presupuestal, 
            SUM(det.valor) as valor, 
            det.clasificador as medio_pago 
            FROM tesoreservas tsa
            INNER JOIN  tesoreservas_det det ON tsa.id = det.id_reserva
            WHERE tsa.estado = 'S' AND tsa.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' $strFuente 
            $strDependencia $strSituacion $strVigencia
            GROUP BY det.fuente, det.vigencia_gasto,det.rubro,det.clasificacion,det.clasificador
            ORDER BY det.rubro ASC";
            
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectRecaudoRecibo($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            try {
                //code...
                $sql = "SELECT det.fuente, 
                det.seccion_presupuestal, 
                det.medio_pago, 
                det.vigencia_gasto, 
                SUM(det.valor) as valor, 
                det.productoservicio as cpc,
                det.cuenta
                FROM pptorecibocajappto det
                INNER JOIN tesoreciboscaja trc ON trc.id_recibos=det.idrecibo
                WHERE (det.vigencia = $intVigenciaInicial OR det.vigencia = $intVigenciaFinal) 
                AND NOT(trc.estado='N' OR trc.estado='R') AND NOT(det.tipo='R') 
                AND trc.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' $strDependencia $strVigencia $strSituacion $strFuente 
                GROUP BY det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto, det.productoservicio,det.cuenta
                ORDER BY det.cuenta ASC";
                
                $request = $con->select_all($sql);
                return $request;
            } catch (\Throwable) {
                return [];
            }
        }

        public function selectRecaudoIndustria($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            try {
                //code...
                $sql = "SELECT det.fuente, 
                det.seccion_presupuestal, 
                det.medio_pago, 
                det.vigencia_gasto, 
                SUM(det.valor) as valor, 
                det.productoservicio as cpc,
                det.cuenta
                FROM tesoindustriaretencione_ppto det
                INNER JOIN tesoindustriaretenciones_cab trc ON trc.id=det.idrecibo
                WHERE (det.vigencia = $intVigenciaInicial OR det.vigencia = $intVigenciaFinal) 
                AND NOT(trc.estado='N' OR trc.estado='R') AND NOT(det.tipo='R') 
                AND trc.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' $strDependencia $strVigencia $strSituacion $strFuente 
                GROUP BY det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto, det.productoservicio,det.cuenta
                ORDER BY det.cuenta ASC";
                
                $request = $con->select_all($sql);
                return $request;
            } catch (\Throwable) {
                return [];
            }
        }

        public function selectRecaudoSinRecibo($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            $sql = "SELECT det.fuente, 
            det.seccion_presupuestal, 
            det.medio_pago, 
            det.vigencia_gasto, 
            SUM(det.valor) as valor, 
            det.productoservicio as cpc,
            det.cuenta
            FROM pptosinrecibocajappto det
            INNER JOIN tesosinreciboscaja tsrc ON tsrc.id_recibos=det.idrecibo
            WHERE (det.vigencia=$intVigenciaInicial OR det.vigencia = '$intVigenciaFinal') 
            AND NOT(tsrc.estado='N' OR tsrc.estado='R')  
            AND tsrc.fecha between '$strFechaInicial' AND '$strFechaFinal' $strSituacion
            $strDependencia $strVigencia $strFuente  
            GROUP BY det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto, det.productoservicio,det.cuenta
            ORDER BY det.cuenta ASC";
            
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectRecaudoBienesServicios($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            $sql = "SELECT det.fuente, 
            det.seccion_presupuestal, 
            det.medio_pago, 
            det.vigencia_gasto, 
            SUM(det.valor) as valor, 
            det.productoservicio as cpc,
            det.cuenta 
            FROM pptobienesyservicios det
            INNER JOIN tesobienesservicios tsrc ON tsrc.id_recaudo=det.idrecibo
            WHERE (det.vigencia=$intVigenciaInicial OR det.vigencia = '$intVigenciaFinal')
            AND NOT(tsrc.estado='N' OR tsrc.estado='R') AND tsrc.fecha between '$strFechaInicial' AND '$strFechaFinal' 
            $strSituacion $strDependencia $strVigencia $strFuente 
            GROUP BY det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto, det.productoservicio,det.cuenta
            ORDER BY det.cuenta ASC";
            
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectRecaudoTransporteSinRecibo($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            $sql = "SELECT det.fuente, 
            det.seccion_presupuestal, 
            det.medio_pago, 
            det.vigencia_gasto, 
            SUM(det.valor) as valor, 
            det.productoservicio as cpc,
            det.cuenta
            FROM ppto_trans_sin_recibocajappto det 
            INNER JOIN trans_sin_recibos_cab tsrc ON tsrc.id_recibos=det.idrecibo
            WHERE (det.vigencia=$intVigenciaInicial OR det.vigencia = '$intVigenciaFinal') AND NOT(tsrc.estado='N' OR tsrc.estado='R') 
            AND tsrc.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' $strSituacion $strDependencia $strVigencia $strFuente
            GROUP BY det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto, det.productoservicio,det.cuenta
            ORDER BY det.cuenta ASC";
            
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectRecaudoTransporteImpuesto($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            $sql = "SELECT det.fuente, 
            det.seccion_presupuestal, 
            det.medio_pago, 
            det.vigencia_gasto, 
            SUM(det.valor) as valor, 
            det.cuenta,
            det.productoservicio as cpc
            FROM ppto_trans_impuesto_vehicular det
            INNER JOIN trans_recaudo_impuesto tsrc ON tsrc.id=det.idrecibo
            WHERE (det.vigencia=$intVigenciaInicial OR det.vigencia = '$intVigenciaFinal') 
            AND NOT(tsrc.estado='N' OR tsrc.estado='R') AND tsrc.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            $strSituacion $strDependencia $strVigencia $strFuente
            GROUP BY det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto, det.productoservicio,det.cuenta
            ORDER BY det.cuenta ASC";
            
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectRecaudoNotaBanco($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            try {
                $sql = "SELECT det.fuente,
                det.seccion_presupuestal, 
                det.medio_pago,
                det.vigencia_gasto, 
                SUM(det.valor) as valor,
                cuenta_clasificadora as clasificador,
                det.cuenta
                FROM pptonotasbanppto det
                INNER JOIN tesonotasbancarias_cab tnp ON tnp.id_comp=det.idrecibo
                WHERE  (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') AND NOT(tnp.estado='R' OR tnp.estado='N')  
                AND (tnp.vigencia = '$intVigenciaInicial' OR tnp.vigencia = '$intVigenciaFinal') AND tnp.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
                $strSituacion $strDependencia $strVigencia $strFuente
                GROUP BY det.cuenta_clasificadora,det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto,det.cuenta
                ORDER BY det.cuenta ASC";
                
                $request = $con->select_all($sql);
                return $request;
            } catch (\Throwable) {
                return [];
            }
        }

        public function selectRecaudoTransferencia($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            $sql = "SELECT det.fuente, 
            det.seccion_presupuestal, 
            det.medio_pago, 
            det.vigencia_gasto, 
            SUM(det.valor) as valor, 
            det.productoservicio as cpc,
            det.cuenta 
            FROM pptoingtranppto det
            INNER JOIN tesorecaudotransferencia titp ON det.idrecibo=titp.id_recaudo
            WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
            AND NOT(titp.estado='N' OR titp.estado='R') AND titp.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            $strSituacion $strDependencia $strVigencia $strFuente
            GROUP BY det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto, det.productoservicio,det.cuenta
            ORDER BY det.cuenta ASC";
            
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectRecaudoRetencion($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            $sql = "SELECT det.fuente, 
            det.seccion_presupuestal, 
            det.medio_pago, 
            det.vigencia_gasto, 
            SUM(det.valor) as valor, 
            det.cuenta,
            det.productoservicio as cpc
            FROM pptoretencionpago det
            INNER JOIN tesoegresos trc ON trc.id_egreso=det.idrecibo
            WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
            AND NOT(trc.estado='N') AND trc.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            AND trc.tipo_mov='201' $strSituacion $strDependencia $strVigencia $strFuente AND det.tipo='egreso' 
            AND NOT EXISTS (SELECT 1 FROM tesoegresos tra WHERE tra.id_egreso=trc.id_egreso  AND tra.tipo_mov='401') 
            GROUP BY det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto, det.productoservicio,det.cuenta
            ORDER BY det.cuenta ASC";
            
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectRecaudoOtrosEgresos($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            $sql = "SELECT det.fuente, 
            det.seccion_presupuestal, 
            det.medio_pago, 
            det.vigencia_gasto, 
            SUM(det.valor) as valor, 
            det.productoservicio as cpc,
            det.cuenta 
            FROM pptoretencionotrosegresos det
            INNER JOIN tesopagotercerosvigant trc ON trc.id_pago=det.idrecibo
            WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
            AND NOT(trc.estado='N') AND trc.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND trc.estado='S' 
            $strSituacion $strDependencia $strVigencia $strFuente AND det.tipo='egreso'
            GROUP BY det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto, det.productoservicio,det.cuenta
            ORDER BY det.cuenta ASC";
            
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectRecaudoPago($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            $sql = "SELECT det.fuente, 
            det.seccion_presupuestal, 
            det.medio_pago, 
            det.vigencia_gasto, 
            SUM(det.valor) as valor, 
            det.productoservicio as cpc,
            det.cuenta
            FROM pptoretencionpago det
            INNER JOIN tesoordenpago trc ON trc.id_orden=det.idrecibo
            WHERE (det.vigencia='$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
            AND NOT(trc.estado='N') AND trc.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND trc.tipo_mov='201' 
            $strSituacion $strDependencia $strVigencia $strFuente
            AND det.tipo='orden' AND NOT EXISTS (SELECT 1 FROM tesoordenpago tca WHERE tca.id_orden=trc.id_orden  AND tca.tipo_mov='401') 
            GROUP BY det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto, det.productoservicio,det.cuenta
            ORDER BY det.cuenta ASC";
            
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectRecaudoFactura($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            $sql = "SELECT det.fuente, 
            det.seccion_presupuestal, 
            det.medio_pago, 
            det.vigencia_gasto, 
            SUM(det.valor) as valor, 
            det.producto_servicio as cpc,
            det.cuenta
            FROM srv_recaudo_factura_ppto det
            INNER JOIN srv_recaudo_factura trc ON trc.codigo_recaudo=det.codigo_recaudo
            WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
            AND NOT(trc.estado='REVERSADO') AND trc.fecha_recaudo BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
             
            $strSituacion $strDependencia $strVigencia $strFuente
            GROUP BY det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto, det.producto_servicio,det.cuenta
            ORDER BY det.cuenta ASC";
            
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectRecaudoFacturaAcuerdo($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            $sql = "SELECT det.fuente, 
            det.seccion_presupuestal, 
            det.medio_pago, 
            det.vigencia_gasto, 
            SUM(det.valor) as valor, 
            det.producto_servicio as cpc,
            det.cuenta
            FROM srv_acuerdo_ppto det
            INNER JOIN srv_acuerdo_cab trc ON trc.codigo_acuerdo = det.codigo_acuerdo
            WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') AND NOT(trc.estado_acuerdo='Reversado') 
            AND trc.fecha_acuerdo BETWEEN '$strFechaInicial' AND '$strFechaFinal' $strSituacion $strDependencia $strVigencia $strFuente 
            GROUP BY det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto, det.producto_servicio,det.cuenta
            ORDER BY det.cuenta ASC";
            
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectRecaudoFacturaAntiguo($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            try {
                $sql = "SELECT 
                det.fuente, 
                det.seccion_presupuestal, 
                det.medio_pago, 
                det.vigencia_gasto, 
                SUM(det.valor) as valor,
                det.cuentapres as cuenta 
                FROM servreciboscaja_det det
                INNER JOIN servreciboscaja cab ON cab.id_recibos = det.id_recibos 
                WHERE cab.estado = 'S' AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' $strSituacion $strDependencia $strVigencia $strFuente
                GROUP BY det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto,det.cuentapres
                ORDER BY det.cuentapres ASC";
                
                $request = $con->select_all($sql);
            } catch (\Throwable) {
                $request = [];
            }
            
            return $request;
        }

        public function selectRecaudoFacturaCumaribo($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            try {
                $sql = "SELECT 
                det.fuente, 
                det.seccion_presupuestal, 
                det.medio_pago, 
                det.vigencia_gasto, 
                SUM(det.valor) as valor,
                det.cuenta
                FROM tesosinreciboscajasp TB1
                INNER JOIN pptosinrecibocajaspppto det ON TB1.id_recibos=det.idrecibo
                WHERE TB1.estado='S' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
                AND TB1.vigencia=det.vigencia AND TB1.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
                $strSituacion $strDependencia $strVigencia $strFuente
                GROUP BY det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto,det.cuenta
                ORDER BY det.cuenta";
                
                $request = $con->select_all($sql);
            } catch (\Throwable) {
                $request = [];
            }
            
            return $request;
        }

        public function selectRecaudoSuperavit($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            $sql = "SELECT 
            det.fuente, 
            det.seccion_presupuestal, 
            det.medio_pago, 
            det.vigencia_gasto, 
            SUM(det.valor) as valor,
            det.clasificador_superavit as clasificador,
            det.rubro as cuenta
            FROM tesosuperavit AS tsa
            INNER JOIN tesosuperavit_det AS det ON tsa.id = det.id_tesosuperavit 
            WHERE tsa.estado = 'S' AND tsa.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            $strSituacion $strDependencia $strVigencia $strFuente
            GROUP BY det.clasificador_superavit,det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto,det.rubro
            ORDER BY det.rubro ASC";
            
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectRecaudoReversion($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            $sql = "SELECT 
            det.fuente, 
            det.dependencia as seccion_presupuestal, 
            det.medio_pago, 
            det.vigencia_codigo as vigencia_gasto, 
            SUM(det.valor * -1) as valor,
            det.codigo as cuenta
            FROM ccpet_reversion_rubros AS tsa
            INNER JOIN ccpet_reversion_rubros_det AS det ON tsa.id_rubro = det.id_rubro 
            WHERE tsa.estado = 'S' AND tsa.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            $strSituacion $strDependencia $strVigencia $strFuente
            GROUP BY det.fuente, det.dependencia, det.medio_pago, det.vigencia_codigo,det.codigo";
            
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectRecaudoPagoTerceros($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            $sql = "SELECT det.fuente, 
            det.seccion_presupuestal, 
            det.medio_pago, 
            det.vigencia_gasto, 
            SUM(det.valor) as valor, 
            det.productoservicio as cpc,
            det.cuenta 
            FROM pptoretencionpago det
            INNER JOIN tesopagotercerosvigant trc ON trc.id_pago=det.idrecibo
            WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
            AND NOT(trc.estado='N') AND trc.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND trc.estado='S' 
            $strSituacion $strDependencia $strVigencia $strFuente AND det.tipo='egreso'
            GROUP BY det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto, det.productoservicio,det.cuenta
            ORDER BY det.cuenta ASC";
            
            $request = $con->select_all($sql);
            return $request;
        }

        public function selectRecaudoPagoTercerosRet($con,$intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal,$strDependencia,$strVigencia,$strFuente,$strSituacion){
            try{
                $sql = "SELECT det.fuente, 
                det.seccion_presupuestal, 
                det.medio_pago, 
                det.vigencia_gasto, 
                SUM(det.valor) as valor, 
                det.productoservicio as cpc,
                det.cuenta 
                FROM tesopagotercerosvigant_retencionpago det
                INNER JOIN tesopagotercerosvigant trc ON trc.id_pago=det.idrecibo
                WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
                AND NOT(trc.estado='N') AND trc.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND trc.estado='S' 
                $strSituacion $strDependencia $strVigencia $strFuente AND det.tipo='egreso'
                GROUP BY det.fuente, det.seccion_presupuestal, det.medio_pago, det.vigencia_gasto, det.productoservicio,det.cuenta
                ORDER BY det.cuenta ASC";
                
                $request = $con->select_all($sql);
            }catch(Exception $e){
                $request  = [];
            }
            return $request;
        }

        public function selectCuentas($con,$arrFiltros,$modo){
            $strFechaInicial = $arrFiltros['fecha_inicial'];
            $strFechaFinal = $arrFiltros['fecha_final'];
            $fechaAnterior = DateTime::createFromFormat("Y-m-d",$strFechaInicial);
            $fechaAnterior->modify("-1 day");
            $anioInicial = explode("-",$strFechaInicial)[0];
            $strFechaInicialAnterior = $anioInicial."-01-01";
            $strFechaFinalAnterior = $fechaAnterior->format("Y-m-d");
            $intVigenciaInicial = $arrFiltros['vigencia_inicial'];
            $intVigenciaFinal = $arrFiltros['vigencia_final'];
            $arrTipos = $arrFiltros['tipos'];
            $arrVigencias = $arrFiltros['vigencias'];
            $arrFuentes = $arrFiltros['fuentes'];
            $strVigencia=""; 
            $strVigenciaOtro = "";
            $strVigenciaCodigo = "";
            $strFuente=""; 
            $strFuenteOtro ="";
            $strTipo="";
            $strTipoOtro="";
            $strSituacion=$arrFiltros['medio_pago'] != "" ? "AND det.medio_pago = '$arrFiltros[medio_pago]'"  : ""; 
            $strArea= isset($arrFiltros['area']) ? " AND det.area = $arrFiltros[area]" :"";
            $strDependencia=" AND det.seccion_presupuestal = $arrFiltros[dependencia]";
            $strDependenciaOtro=" AND det.dependencia = $arrFiltros[dependencia]";
            
            if(!empty($arrTipos)){
                $arrTipos = is_array($arrTipos) ? array_filter($arrTipos,fn($e) => $e!="'2.3'") : [];
                if(!empty($arrTipos)){
                    $datos = implode(",",$arrTipos);
                    $strTipo = " AND SUBSTRING(det.cuenta, 1, 3) IN ($datos)";
                    $strTipoOtro = " AND SUBSTRING(det.cuentap, 1, 3) IN ($datos)";
                }
            }
            if(!empty($arrVigencias)){
                $datos = implode(",",$arrVigencias);
                $strVigencia = " AND det.vigencia_gasto IN ($datos)";
                $strVigenciaOtro = " AND det.codigo_vigenciag IN ($datos)";
                $strVigenciaCodigo = " AND det.vigencia_codigo IN ($datos)";
            }
            if(!empty($arrFuentes)){
                $datos = implode(",",$arrFuentes);
                $strFuente = " AND det.fuente IN ($datos)";
                $strFuenteOtro = " AND det.id_fuente IN ($datos)";
            }

            $arrInicial = $this->selectInicial(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strDependencia, 
                $strVigencia, 
                $strFuente, 
                $strSituacion
            );

            $arrAdicion = $this->selectAdicion(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigenciaOtro,
                $strFuente,
                $strSituacion
            );

            $arrReduccion = $this->selectReduccion(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigenciaOtro,
                $strFuente,
                $strSituacion
            );
            
            $arrReservas = $this->selectReservas(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                "AND det.clasificacion = $arrFiltros[dependencia]",
                $strVigencia,
                $strFuente,
                $arrFiltros['medio_pago'] != "" ? "AND det.clasificador = '$arrFiltros[medio_pago]'"  : ""
            );

            $arrRecaudo = $this->selectCuentasRecaudo(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion,
                $strDependenciaOtro,
                $strVigenciaCodigo
            );
           
            $arrRecaudoAnterior = $this->selectCuentasRecaudo(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicialAnterior,
                $strFechaFinalAnterior,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion,
                $strDependenciaOtro,
                $strVigenciaCodigo
            );

            $arrAdicionAnterior = $this->selectAdicion(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicialAnterior,
                $strFechaFinalAnterior,
                $strDependencia,
                $strVigenciaOtro,
                $strFuente,
                $strSituacion
            );

            $arrReduccionAnterior = $this->selectReduccion(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicialAnterior,
                $strFechaFinalAnterior,
                $strDependencia,
                $strVigenciaOtro,
                $strFuente,
                $strSituacion,
            );
           
            $arrBloqueCuentas = [
                "inicial"=>$arrInicial,
                "adicion"=>$arrAdicion,
                "reduccion"=>$arrReduccion,
                "reservas"=>$arrReservas,
                "recaudo"=>$arrRecaudo,
                "recaudo_anterior"=>$arrRecaudoAnterior,
                "adicion_anterior"=>$arrAdicionAnterior,
                "reduccion_anterior"=>$arrReduccionAnterior,
            ];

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
                $sql = "SELECT id,nombre FROM ccpet_clasificadoringresos_cab WHERE estado = 1";
                $rubros = $this->select_all($sql);
            }else{
                if(!empty($clasificadores)){
                    $clasificadores = implode(",",$clasificadores);
                    $sql = "SELECT rubros FROM ccpet_clasificadoringresos_det WHERE id_clasificador IN ($clasificadores) AND tipo ='C'";
                    $request = $this->select_all($sql);
                    foreach ($request as $data) {
                        $rubros[] = $data['rubros'];
                    }
                }
            }
            return $rubros;
        }

        public function selectCuentasRecaudo($con, $intVigenciaInicial, $intVigenciaFinal, $strFechaInicial, 
        $strFechaFinal, $strDependencia, $strVigencia, $strFuente, $strSituacion,$strDependenciaOtro,$strVigenciaCodigo){

            $arrRecaudoRecibo = $this->selectRecaudoRecibo(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoIndustria = $this->selectRecaudoIndustria(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoSinRecibo = $this->selectRecaudoSinRecibo(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoBienes = $this->selectRecaudoBienesServicios(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoTransporteSinRecibo = $this->selectRecaudoTransporteSinRecibo(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoTransporteImpuesto = $this->selectRecaudoTransporteImpuesto(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoNotaBanco = $this->selectRecaudoNotaBanco(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoTransferencia = $this->selectRecaudoTransferencia(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoRetencion = $this->selectRecaudoRetencion(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoOtroEgreso = $this->selectRecaudoOtrosEgresos(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoPagoTerceros = $this->selectRecaudoPagoTerceros(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoPagoTercerosRet = $this->selectRecaudoPagoTercerosRet(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoPago = $this->selectRecaudoPago(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoFactura = $this->selectRecaudoFactura(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoFacturaAcuerdo = $this->selectRecaudoFacturaAcuerdo(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoFacturaAntiguo = $this->selectRecaudoFacturaAntiguo(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoFacturaCumaribo = $this->selectRecaudoFacturaCumaribo(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoSuperavit = $this->selectRecaudoSuperavit(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependencia,
                $strVigencia,
                $strFuente,
                $strSituacion
            );

            $arrRecaudoReversion = $this->selectRecaudoReversion(
                $con,
                $intVigenciaInicial,
                $intVigenciaFinal,
                $strFechaInicial,
                $strFechaFinal,
                $strDependenciaOtro,
                $strVigenciaCodigo,
                $strFuente,
                $strSituacion,
            );

            $arrData = [
                $arrRecaudoRecibo,
                $arrRecaudoSinRecibo,
                $arrRecaudoBienes,
                $arrRecaudoTransporteSinRecibo,
                $arrRecaudoTransporteImpuesto,
                $arrRecaudoNotaBanco,
                $arrRecaudoTransferencia,
                $arrRecaudoRetencion,
                $arrRecaudoOtroEgreso,
                $arrRecaudoPago,
                $arrRecaudoFactura,
                $arrRecaudoFacturaAcuerdo,
                $arrRecaudoFacturaAntiguo,
                $arrRecaudoFacturaCumaribo,
                $arrRecaudoSuperavit,
                $arrRecaudoIndustria,
                $arrRecaudoReversion,
                $arrRecaudoPagoTerceros,
                $arrRecaudoPagoTercerosRet
            ];
            $arrCuentas = [];
            foreach ($arrData as $data) {
                foreach ($data as $cuenta) {
                    array_push($arrCuentas,$cuenta);
                }
            }
           return $arrCuentas;
        }

        public function selectVistasEjecucionIngresos($con, $arrFiltros){
            $strFechaInicial = $arrFiltros['fecha_inicial'];
            $strFechaFinal = $arrFiltros['fecha_final'];
            $intVigenciaInicial = $arrFiltros['vigencia_inicial'];
            $intVigenciaFinal = $arrFiltros['vigencia_final'];

            $strDependencia = !empty($arrFiltros['dependencias']) ? " AND seccion_presupuestal IN (".implode(",", $arrFiltros['dependencias']).")" : "";
            $strVigencia = !empty($arrFiltros['vigencias']) ? " AND vigencia_gasto IN (".implode(",", $arrFiltros['vigencias']).")" : "";
            $strFuente = !empty($arrFiltros['fuentes']) ? " AND fuente IN (".implode(",", $arrFiltros['fuentes']).")" : "";
            $strTipo = !empty($arrFiltros['tipos']) ? " AND SUBSTRING(cuenta, 1, 3) IN (".implode(",", $arrFiltros['tipos']).")" : "";
            $strSituacion = $arrFiltros['medio_pago'] != "" ? " AND medio_pago = '".$arrFiltros['medio_pago']."'" : "";

            $sql = "SELECT tipo_movimiento,
                fecha_movimiento,
                vigencia,
                cuenta,
                fuente,
                seccion_presupuestal,
                vigencia_gasto,
                medio_pago,
                valor,
                origen
                FROM vw_ejecucion_ingresos
                WHERE (
                    (tipo_movimiento = 'INICIAL' AND vigencia IN ('$intVigenciaInicial', '$intVigenciaFinal'))
                    OR
                    (tipo_movimiento <> 'INICIAL' AND fecha_movimiento BETWEEN '$strFechaInicial' AND '$strFechaFinal')
                )
                AND (tipo_movimiento <> 'RECAUDO' OR (fuente IS NOT NULL AND TRIM(fuente) <> ''))
                AND (
                    origen <> 'pptoretencionpago_egreso'
                    OR vigencia IN ('$intVigenciaInicial', '$intVigenciaFinal')
                )
                $strDependencia
                $strVigencia
                $strFuente
                $strTipo
                $strSituacion
                ";

            return $con->select_all($sql);
        }
    }
?>
