<?php
    class ConsolidadoRpModel extends Mysql{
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
                cab.consvigencia as rp,
                cab.idcdp as cdp,
                cab.detalle as objeto,
                cab.tercero as documento,
                cab.vigencia,
                DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha_formato,
                DATE_FORMAT(cab.fecha,'%Y/%m/%d') as fecha,
                CASE 
                    WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                        THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                    ELSE t.razonsocial 
                END AS nombre_tercero,
                cab.contrato, 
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
                FROM ccpetrp_detalle AS det
                INNER JOIN ccpetrp cab 
                    ON cab.consvigencia = det.consvigencia 
                    AND cab.vigencia = det.vigencia 
                LEFT JOIN terceros t ON t.cedulanit = cab.tercero
                WHERE cab.fecha  BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND cab.tipo_mov='201' 
                AND det.tipo_mov='201'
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
                $req["valor_rp"] = round($req["valor"]-$arrSaldosRp[$key],2);
                $req['valor_obligacion'] = round($arrSaldosOrden[$key]+$arrSaldosNomina[$key],2);
                $req['valor_egreso'] = round($arrSaldosPago[$key]+$arrSaldosPagoNomina[$key],2);
                $req['valor_pagar']= $req['valor_obligacion']-$req['valor_egreso'];
                $req['valor_saldo']= $req['valor_rp']-$req['valor_obligacion'];

                $req['descripcion'] = $req['nombre_cuenta'];
                $req['format_saldo'] = formatNum($req['valor_saldo'],2);
                $req['format_pagar'] = formatNum($req['valor_pagar'],2);
                $req['format_rp'] = formatNum($req['valor_rp']);
                $req['format_obligacion'] = formatNum($req['valor_obligacion'],2);
                $req['format_egreso'] = formatNum($req['valor_egreso'],2);

                $arrResultados[] = $req;
            }
            return $arrResultados;
        }

        private function getSaldosRp(){
            $sql = "SELECT COALESCE(SUM(det.valor),0) as valor,
                cab.consvigencia as rp,
                cab.idcdp as cdp,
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
                cab.consvigencia
                ORDER BY cab.consvigencia";
            $request = $this->select_all($sql);
            $arrSaldos = [];

            foreach($request as $req){
                $arrSaldos[$this->getKey($req)] = $req["valor"];
            }

            return $arrSaldos;
        }

        private function getSaldosOrdenPago(){
            $sql = "SELECT COALESCE(SUM(det.valor),0) as valor,
            det.bpim,
            cab.id_rp as rp,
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
            cab.id_rp
            ORDER BY cab.id_rp";

            $request = $this->select_all($sql);
            $arrSaldos = [];

            foreach($request as $req){
                $arrSaldos[$this->getKey($req)] = $req["valor"];
            }

            return $arrSaldos;
        }

        private function getSaldosNomina(){
            $sql = "SELECT sum(det.valor) as valor,
            cab.consvigencia as rp,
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
            cab.consvigencia
            ORDER BY cab.consvigencia";

            $request = $this->select_all($sql);
            $arrSaldos = [];

            foreach($request as $req){
                $arrSaldos[$this->getKey($req)] = $req["valor"];
            }

            return $arrSaldos;
        }

        private function getSaldoPago(){
            $sql = "SELECT sum(det.valor) as valor,
            ope.id_rp as rp,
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
            ope.id_rp
            ORDER BY ope.id_rp";

            $request = $this->select_all($sql);
            $arrSaldos = [];

            foreach($request as $req){
                $arrSaldos[$this->getKey($req)] = $req["valor"];
            }

            return $arrSaldos;
        }

        private function getSaldosPagoNomina(){
            $sql = "SELECT SUM(det.valordevengado) as valor,
            nom.id_rp as rp,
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
            nom.id_rp
            ORDER BY nom.id_rp";

            $request = $this->select_all($sql);
            $arrSaldos = [];

            foreach($request as $req){
                $arrSaldos[$this->getKey($req)] = $req["valor"];
            }

            return $arrSaldos;
        }

        private function getKey($req){
            $key = $req["rp"]."-".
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
    }
?>