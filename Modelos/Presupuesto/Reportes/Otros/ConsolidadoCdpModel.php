<?php
    class ConsolidadoCdpModel extends Mysql{
        private $strFechaInicial;
        private $strFechaFinal;
        private $strTipo;
        private $strArea;
        private $strDependencia;
        private $intVersion;
        private $strVigencia;

        public function __construct(){
            parent::__construct();
            $this->intVersion = getVersionGastosCcpet();
        }

        public function selectDatos($filtros){
            $this->strFechaInicial = $filtros["fecha_inicial"];
            $this->strFechaFinal = $filtros["fecha_final"];
            $this->strArea = $filtros["area"];
            $this->strDependencia = $filtros["dependencia"];
            $this->strTipo = $filtros["tipo"];
            $this->strVigencia = $filtros["vigencia"];
            
            $sql = "SELECT DISTINCT 
                cab.consvigencia as cdp,
                cab.objeto,
                cab.vigencia,
                cab.solicita,
                DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha_formato,
                DATE_FORMAT(cab.fecha,'%Y/%m/%d') as fecha,
                det.cuenta,
                det.bpim,
                det.indicador_producto as indicador, 
                det.fuente, 
                det.seccion_presupuestal as dependencia,
                det.tipo_gasto as tipo,
                det.codigo_vigenciag as vigencia_gasto,
                det.medio_pago, 
                det.productoservicio,
                CASE 
                    WHEN det.area IS NULL 
                        THEN '' 
                END as area,
                det.meta,
                sum(det.valor) as valor 
                FROM ccpetcdp_detalle AS det
                INNER JOIN ccpetcdp cab 
                    ON cab.consvigencia = det.consvigencia 
                    AND cab.vigencia = det.vigencia 
                WHERE cab.fecha  BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND cab.tipo_mov='201' 
                AND det.tipo_mov='201'
                AND cab.estado != 'N'
                AND det.seccion_presupuestal LIKE '$this->strDependencia%'
                AND det.cuenta LIKE '$this->strTipo%'
                AND det.codigo_vigenciag LIKE '$this->strVigencia%'
                GROUP BY 
                det.cuenta,
                det.fuente,
                det.indicador_producto,
                det.bpim,
                det.seccion_presupuestal,
                det.codigo_vigenciag,
                det.medio_pago,
                det.productoservicio,
                cab.consvigencia
                ORDER BY cab.consvigencia";
            $request = $this->select_all($sql);
            
            $rubro = new Rubros();
            $arrSaldosCdp = $this->getSaldosCdp();
            $arrSaldosRp = $this->getSaldosRp();
            $arrSaldosOrden = $this->getSaldosOrdenPago();
            $arrSaldosNomina = $this->getSaldosNomina();
            $arrSaldosPago = $this->getSaldoPago();
            $arrSaldosPagoNomina = $this->getSaldosPagoNomina();

            $arrResultados = [];
            foreach($request as $req){
                $key = $this->getKey($req);
                $arrRubro = $rubro->getRubro($req);
                $req["nombre_rubro"] = $arrRubro["nombre"];
                $req["rubro"] = $arrRubro["codigo"];
                $req["valor_cdp"] = round($req["valor"]-$arrSaldosCdp[$key],2);
                $req["valor_rp"] = round($arrSaldosRp[$key]);
                $req["valor_saldo"] = $req["valor_cdp"] - $req["valor_rp"];
                $req['valor_obligacion'] = round($arrSaldosOrden[$key]+$arrSaldosNomina[$key],2);
                $req['valor_egreso'] = round($arrSaldosPago[$key]+$arrSaldosPagoNomina[$key],2);

                $arrResultados[] = $req;
            }
            return $arrResultados;
        }

        private function getSaldosCdp(){
            $sql = "SELECT COALESCE(SUM(det.valor),0) as valor,
                cab.consvigencia as cdp,
                det.bpim,
                det.indicador_producto as indicador, 
                det.fuente, 
                det.seccion_presupuestal as dependencia,
                det.tipo_gasto as tipo,
                det.codigo_vigenciag as vigencia_gasto,
                det.medio_pago, 
                det.productoservicio,
                CASE 
                    WHEN det.area IS NULL 
                        THEN '' 
                END as area,
                det.meta
                FROM ccpetcdp_detalle AS det
                INNER JOIN ccpetcdp cab 
                    ON cab.consvigencia = det.consvigencia 
                    AND cab.vigencia = det.vigencia 
                WHERE cab.fecha  BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND det.tipo_mov LIKE '4%' AND cab.tipo_mov LIKE '4%'
                AND det.seccion_presupuestal LIKE '$this->strDependencia%'
                AND det.cuenta LIKE '$this->strTipo%'
                AND det.codigo_vigenciag LIKE '$this->strVigencia%'
                GROUP BY 
                det.meta,
                det.cuenta,
                det.fuente,
                det.indicador_producto,
                det.bpim,
                det.seccion_presupuestal,
                det.codigo_vigenciag,
                det.medio_pago,
                det.productoservicio,
                cab.consvigencia
                ORDER BY cab.consvigencia";
            $request = $this->select_all($sql);
            $arrSaldos = [];

            foreach($request as $req){
                $arrSaldos[$this->getKey($req)] = $req["valor"];
            }

            return $arrSaldos;
        }

        private function getSaldosRp(){
            $sql = "SELECT COALESCE(SUM(det.valor),0) as valor,
                cab.consvigencia as rp,
                cab.idcdp as cdp,
                det.bpim,
                det.cuenta,
                det.indicador_producto as indicador, 
                det.fuente, 
                det.seccion_presupuestal as dependencia,
                det.tipo_gasto as tipo,
                det.codigo_vigenciag as vigencia_gasto,
                det.medio_pago, 
                det.productoservicio,
                CASE 
                    WHEN det.area IS NULL 
                        THEN '' 
                END as area,
                det.meta
                FROM ccpetrp_detalle AS det
                INNER JOIN ccpetrp cab 
                    ON cab.consvigencia = det.consvigencia 
                    AND cab.vigencia = det.vigencia 
                WHERE cab.fecha  BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND det.tipo_mov = '201' AND cab.tipo_mov = '201'
                AND det.seccion_presupuestal LIKE '$this->strDependencia%'
                AND det.cuenta LIKE '$this->strTipo%'
                AND det.codigo_vigenciag LIKE '$this->strVigencia%'
                GROUP BY 
                det.meta,
                det.cuenta,
                det.fuente,
                det.indicador_producto,
                det.bpim,
                det.seccion_presupuestal,
                det.codigo_vigenciag,
                det.medio_pago,
                det.productoservicio,
                cab.consvigencia,
                cab.idcdp
                ORDER BY cab.idcdp";
            $request = $this->select_all($sql);

            $arrRp = [];
            foreach($request as $req){
                $arrRp[$this->getKey($req)] = $req["valor"];
            }

            $sql = "SELECT COALESCE(SUM(det.valor),0) as valor,
                cab.consvigencia as rp,
                cab.idcdp as cdp,
                det.bpim,
                det.cuenta,
                det.indicador_producto as indicador, 
                det.fuente, 
                det.seccion_presupuestal as dependencia,
                det.tipo_gasto as tipo,
                det.codigo_vigenciag as vigencia_gasto,
                det.medio_pago, 
                det.productoservicio,
                CASE 
                    WHEN det.area IS NULL 
                        THEN '' 
                END as area,
                det.meta
                FROM ccpetrp_detalle AS det
                INNER JOIN ccpetrp cab 
                    ON cab.consvigencia = det.consvigencia 
                    AND cab.vigencia = det.vigencia 
                WHERE cab.fecha  BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND det.tipo_mov LIKE '4%' AND cab.tipo_mov LIKE '4%'
                AND det.seccion_presupuestal LIKE '$this->strDependencia%'
                AND det.cuenta LIKE '$this->strTipo%'
                AND det.codigo_vigenciag LIKE '$this->strVigencia%'
                GROUP BY 
                det.meta,
                det.cuenta,
                det.fuente,
                det.indicador_producto,
                det.bpim,
                det.seccion_presupuestal,
                det.codigo_vigenciag,
                det.medio_pago,
                det.productoservicio,
                cab.consvigencia,
                cab.idcdp
                ORDER BY cab.consvigencia";
            $request = $this->select_all($sql);

            $arrRpReversado = [];
            foreach($request as $req){
                $arrRpReversado[$this->getKey($req)] = $req["valor"];
            }

            foreach($arrRp as $req){
                $key = $this->getKey($req);
                if(isset($arrRpReversado[$key])){
                    $arrRp[$key]["valor"] = $arrRp[$key]["valor"] - $arrRpReversado[$key]["valor"];
                }
            }
            return $arrRp;
        }

        private function getSaldosOrdenPago(){
            $sql = "SELECT COALESCE(SUM(det.valor),0) as valor,
            det.bpim,
            rp.idcdp as cdp,
            det.indicador_producto as indicador,
            det.cuentap AS cuenta,
            det.medio_pago,
            det.productoservicio,
            det.seccion_presupuestal as dependencia,
            det.fuente,
            det.meta,
            det.codigo_vigenciag as vigencia_gasto
            FROM tesoordenpago cab
            INNER JOIN tesoordenpago_det det ON det.id_orden = cab.id_orden AND det.vigencia = cab.vigencia
            INNER JOIN ccpetrp rp ON cab.id_rp = rp.consvigencia AND cab.vigencia = rp.vigencia
            WHERE cab.fecha  BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
            AND cab.estado != 'R' AND cab.estado != 'N'
            AND det.seccion_presupuestal LIKE '$this->strDependencia%'
            AND det.cuentap LIKE '$this->strTipo%'
            AND det.codigo_vigenciag LIKE '$this->strVigencia%'
            GROUP BY 
            det.meta,
            det.cuentap,
            det.fuente,
            det.indicador_producto,
            det.bpim,
            det.seccion_presupuestal,
            det.codigo_vigenciag,
            det.medio_pago,
            det.productoservicio,
            rp.idcdp
            ORDER BY rp.idcdp";

            $request = $this->select_all($sql);
            $arrSaldos = [];

            foreach($request as $req){
                $arrSaldos[$this->getKey($req)] = $req["valor"];
            }

            return $arrSaldos;
        }

        private function getSaldosNomina(){
            $sql = "SELECT sum(det.valor) as valor,
            cab.idcdp as cdp,
            det.cuenta,
            det.fuente,
            det.bpim,
            det.indicador_producto as indicador,
            det.seccion_presupuestal as dependencia,
            det.codigo_vigenciag as vigencia_gasto,
            det.medio_pago,
            det.productoservicio,
            det.meta
            FROM ccpetrp_detalle AS det
            INNER JOIN ccpetrp as cab ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
            INNER JOIN humnomina_aprobado AS HN ON cab.consvigencia = HN.id_rp AND cab.vigencia = HN.vigencia
            WHERE  HN.estado != 'N'  AND cab.tipo_mov='201' AND det.tipo_mov='201'
            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
            AND det.seccion_presupuestal LIKE '$this->strDependencia%'
            AND det.codigo_vigenciag LIKE '$this->strVigencia%'
            AND det.cuenta LIKE '$this->strTipo%'
            GROUP BY 
            det.meta,
            det.cuenta,
            det.fuente,
            det.indicador_producto,
            det.bpim,
            det.seccion_presupuestal,
            det.codigo_vigenciag,
            det.medio_pago,
            det.productoservicio,
            cab.idcdp
            ORDER BY cab.idcdp";

            $request = $this->select_all($sql);
            $arrSaldos = [];

            foreach($request as $req){
                $arrSaldos[$this->getKey($req)] = $req["valor"];
            }

            return $arrSaldos;
        }

        private function getSaldoPago(){
            $sql = "SELECT sum(det.valor) as valor,
            rp.idcdp as cdp,
            det.cuentap as cuenta,
            det.fuente,
            det.bpim,
            det.seccion_presupuestal as dependencia,
            det.indicador_producto as indicador,
            det.codigo_vigenciag as vigencia_gasto,
            det.medio_pago,
            det.productoservicio
            FROM tesoegresos cab
            INNER JOIN tesoordenpago_det det ON det.id_orden = cab.id_orden AND det.vigencia = cab.vigencia
            INNER JOIN tesoordenpago ope ON ope.id_orden = cab.id_orden
            INNER JOIN ccpetrp as rp ON rp.consvigencia = ope.id_rp AND rp.vigencia = ope.vigencia
            WHERE cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
            AND det.seccion_presupuestal LIKE '$this->strDependencia%'
            AND det.codigo_vigenciag LIKE '$this->strVigencia%'
            AND det.cuentap LIKE '$this->strTipo%'
            AND cab.estado != 'R' AND cab.estado != 'N'
            GROUP BY 
            det.meta,
            det.cuentap,
            det.fuente,
            det.indicador_producto,
            det.bpim,
            det.seccion_presupuestal,
            det.codigo_vigenciag,
            det.medio_pago,
            det.productoservicio,
            rp.idcdp
            ORDER BY rp.idcdp";

            $request = $this->select_all($sql);
            $arrSaldos = [];

            foreach($request as $req){
                $arrSaldos[$this->getKey($req)] = $req["valor"];
            }

            return $arrSaldos;
        }

        private function getSaldosPagoNomina(){
            $sql = "SELECT SUM(det.valordevengado) as valor,
            nom.id_cdp as cdp,
            det.cuentap as cuenta,
            det.fuente,
            det.bpin as bpim,
            det.seccion_presupuestal as dependencia,
            det.indicador_producto as indicador,
            det.vigencia_gasto,
            det.medio_pago,
            det.productoservicio
            FROM tesoegresosnomina_det det
            INNER JOIN tesoegresosnomina cab ON det.id_orden = cab.id_orden and det.id_egreso = cab.id_egreso 
            INNER JOIN humnomina_aprobado nom ON 
                CASE 
                    WHEN nom.id_solicitud = 0 THEN nom.id_nom
                    ELSE nom.id_aprob
                END = cab.id_orden
            WHERE det.tipo NOT IN ('SE','PE','DS','RE','FS') 
            AND ABS(cab.version) = CASE WHEN nom.id_solicitud > 0 THEN 1 ELSE 0 END
            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
            AND det.seccion_presupuestal LIKE '$this->strDependencia%'
            AND det.vigencia_gasto LIKE '$this->strVigencia%'
            AND det.cuentap LIKE '$this->strTipo%'
            AND nom.estado = 'S' 
            AND cab.estado = 'S' 
            AND det.estado = 'S'
            GROUP BY 
            det.meta,
            det.cuentap,
            det.fuente,
            det.indicador_producto,
            det.bpin,
            det.seccion_presupuestal,
            det.vigencia_gasto,
            det.medio_pago,
            det.productoservicio,
            nom.id_cdp
            ORDER BY nom.id_cdp";

            $request = $this->select_all($sql);
            $arrSaldos = [];

            foreach($request as $req){
                $arrSaldos[$this->getKey($req)] = $req["valor"];
            }

            return $arrSaldos;
        }

        private function getKey($req){
            $key = $req["cdp"]."-".
            $req["cuenta"]."-".
            $req["bpim"]."-".
            $req["indicador"]."-".
            $req["fuente"]."-".
            $req["dependencia"]."-".
            $req["vigencia_gasto"]."-".
            $req["medio_pago"]."-".
            $req["productoservicio"]."-".
            $req["meta"];
            return $key;
        }

        public function selectDatosGraficas($filtros){
            $this->strFechaInicial = $filtros["fecha_inicial"];
            $this->strFechaFinal = $filtros["fecha_final"];
            $this->strDependencia = $filtros["dependencia"];
            $this->strTipo = $filtros["tipo"];
            $this->strVigencia = $filtros["vigencia"];

            $sql = "SELECT
            cdp,
            fecha,
            dependencia,
            tipo,
            vigencia_gasto,
            valor
            FROM vw_reporte_disponibilidades
            WHERE fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal' 
            AND dependencia LIKE '$this->strDependencia%' 
            AND vigencia_gasto LIKE '$this->strVigencia%'
            AND tipo LIKE '$this->strTipo%'  ";

            $request = $this-> select_all($sql);
            return $request;
        }
    }
?>