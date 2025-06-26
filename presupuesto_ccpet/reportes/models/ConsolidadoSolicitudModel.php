<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class ConsolidadoSolicitudModel extends Mysql{
        private $strFechaInicial;
        private $strFechaFinal;
        private $strTipo;
        private $strArea;
        private $strDependencia;
        private $strVigenciaInicial;
        private $strVigenciaFinal;
        private $intVersion;
        private $strVigencia;

        function __construct(){
            parent::__construct();
            $this->intVersion = getVersionGastosCcpet();
        }

        public function selectTipos(){
            $sql = "SELECT nombre,inicio_cuenta as codigo FROM ccpettipo_gasto WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectDependencias(){
            $sql = "SELECT nombre,id_seccion_presupuestal as codigo FROM pptoseccion_presupuestal WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectAreas(){
            $sql = "SELECT nombrearea as nombre,codarea as codigo FROM planacareas WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectData(string $strFechaInicial,string $strFechaFinal,string $strArea,string $strVigencia){
            $arrFechaInicial = explode("-",$strFechaInicial);
            $arrFechaFinal = explode("-",$strFechaFinal);
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strVigenciaInicial = $arrFechaInicial[0];
            $this->strVigenciaFinal = $arrFechaFinal[0];
            $this->strArea = $strArea;
            $this->strDependencia = $strDependencia;
            $this->strTipo = $strTipo;
            $this->strVigencia = $strVigencia;
            if($strArea != ""){$strArea = " AND a.codarea = $strArea";}

            $sql = "SELECT ps.id, 
            ps.vigencia, 
            ps.consecutivo, 
            date_format(ps.fecha_solicitud,'%d/%m/%Y') as fecha_solicitud, 
            date_format(ps.fecha_vencimiento,'%d/%m/%Y') as fecha_vencimiento, 
            a.nombrearea AS nombre_area, 
            ps.objeto, 
            ps.estado 
            FROM plan_solicitud_cdp AS ps 
            INNER JOIN planacareas AS a ON ps.id_area_solicitante = a.codarea 
            WHERE ps.vigencia = '$this->strVigencia' AND ps.estado != 'N' AND ps.fecha_solicitud BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            $strArea
            ORDER BY ps.consecutivo DESC";
            $request = $this->select_all($sql);
            foreach ($request as &$data) {
                $sql = "SELECT coalesce(sum(scdp.valor),0) as valor
                FROM plan_solicitud_cdp_det AS scdp
                INNER JOIN pptoseccion_presupuestal AS dependencia ON scdp.dependencia = dependencia.id_seccion_presupuestal
                INNER JOIN ccpet_vigenciadelgasto AS vig ON scdp.id_vig_gasto = vig.codigo
                LEFT JOIN ccpproyectospresupuesto AS bpin ON scdp.id_bpin = bpin.id
                WHERE scdp.id_solicitud_cdp = $data[consecutivo]";
                $data['total'] = $this->select($sql)['valor'];
            }
            return $request;
        }
        public function selectSaldoCdp($idCdp,$vigencia, $cuenta, $fuente, $bpim, $indicador_producto, $seccion_presupuestal,$area,$medioPago,$vigenciaGasto,$valorCdp,$productoServicio,$detSectorial){
            $detSectorial = $detSectorial != "0" && $detSectorial !="" ? $detSectorial : "";
            $sqlReversado = "SELECT COALESCE(SUM(det.valor),0) as valor
            FROM ccpetcdp cab
            INNER JOIN ccpetcdp_detalle det ON det.consvigencia = cab.consvigencia AND det.vigencia = cab.vigencia
            WHERE cab.vigencia = '$vigencia' AND det.consvigencia = $idCdp AND cab.tipo_mov LIKE '4%' AND det.tipo_mov LIKE '4%'
            AND det.cuenta = '$cuenta' AND det.fuente = '$fuente' AND det.bpim = '$bpim'
            AND det.indicador_producto = '$indicador_producto'
            AND det.seccion_presupuestal = '$seccion_presupuestal' AND det.area = '$area'
            AND det.codigo_vigenciag = '$vigenciaGasto' AND det.medio_pago = '$medioPago'
            AND det.detalle_sectorial = '$detSectorial' AND det.productoservicio = '$productoServicio'";
            $requestRev= $this->select($sqlReversado)['valor'];
            $saldo = round($valorCdp - $requestRev, 2);
            return $saldo;
        }
        public function selectSaldoRp($idCdp,$vigencia, $cuenta, $fuente, $bpim, $indicador_producto, $seccion_presupuestal,$area,$medioPago,$vigenciaGasto,$productoServicio,$detSectorial){
            $sql = "SELECT COALESCE(SUM(det.valor),0) as valor
            FROM ccpetrp cab
            INNER JOIN ccpetrp_detalle det ON det.consvigencia = cab.consvigencia AND det.vigencia = cab.vigencia
            WHERE cab.vigencia = '$vigencia' AND cab.idcdp = $idCdp
            AND cab.tipo_mov = '201' AND det.tipo_mov = '201' AND det.cuenta = '$cuenta' AND det.fuente = '$fuente'
            AND det.bpim = '$bpim' AND det.indicador_producto = '$indicador_producto'
            AND det.seccion_presupuestal = '$seccion_presupuestal' AND det.area = '$area'
            AND det.codigo_vigenciag = '$vigenciaGasto' AND det.medio_pago = '$medioPago'
            AND det.detalle_sectorial = '$detSectorial' AND det.productoservicio = '$productoServicio'";

            $sqlReversado = "SELECT COALESCE(SUM(det.valor),0) as valor
            FROM ccpetrp cab
            INNER JOIN ccpetrp_detalle det ON det.consvigencia = cab.consvigencia AND det.vigencia = cab.vigencia
            WHERE cab.vigencia = '$vigencia' AND cab.idcdp = $idCdp
            AND cab.tipo_mov LIKE '4%' AND det.tipo_mov LIKE '4%' AND det.cuenta = '$cuenta' AND det.fuente = '$fuente'
            AND det.bpim = '$bpim' AND det.indicador_producto = '$indicador_producto'
            AND det.seccion_presupuestal = '$seccion_presupuestal' AND det.area = '$area'
            AND det.codigo_vigenciag = '$vigenciaGasto' AND det.medio_pago = '$medioPago'
            AND det.detalle_sectorial = '$detSectorial' AND det.productoservicio = '$productoServicio'";
            $saldo = $this->select($sql)['valor'];
            $saldoRev = $this->select($sqlReversado)['valor'];
            $request = $saldo-$saldoRev;
            return $request;
        }
        public function selectSaldoObligacion($strFechaInicial,$strFechaFinal,$vigencia, $cuenta, $fuente, $bpim, $indicador_producto, $seccion_presupuestal,$area,$medioPago,$vigenciaGasto, $idCdp,$productoServicio,$detSectorial){
            $request = 0;
            $sqlrRps = "SELECT consvigencia as idrp FROM ccpetrp WHERE vigencia = '$vigencia' AND idcdp = $idCdp AND tipo_mov = 201";
            $arrRps = $this->select_all($sqlrRps);
            foreach ($arrRps as $key => $value) {
                $sql = "SELECT COALESCE(SUM(det.valor),0) as valor
                FROM tesoordenpago cab
                INNER JOIN tesoordenpago_det det ON det.id_orden = cab.id_orden AND det.vigencia = cab.vigencia
                WHERE cab.vigencia = '$vigencia' AND cab.id_rp = '{$value['idrp']}' AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                AND cab.estado != 'R' AND det.cuentap = '$cuenta' AND det.fuente = '$fuente'
                AND det.bpim = '$bpim' AND det.indicador_producto = '$indicador_producto'
                AND det.seccion_presupuestal = '$seccion_presupuestal' AND det.area = '$area'
                AND det.codigo_vigenciag = '$vigenciaGasto' AND det.medio_pago = '$medioPago'
                AND det.detalle_sectorial = '$detSectorial' AND det.productoservicio = '$productoServicio'
                ";
                $request += $this->select($sql)['valor'];
            }

            return $request;
        }
        public function selectSaldoPagos($strFechaInicial,$strFechaFinal,$vigencia, $cuenta, $fuente, $bpim, $indicador_producto, $seccion_presupuestal,$area,$medioPago,$vigenciaGasto,$productoServicio,$detSectorial,$idCdp){
            $request = 0;
            $sqlrRps = "SELECT consvigencia as idrp FROM ccpetrp WHERE vigencia = '$vigencia' AND idcdp = $idCdp AND tipo_mov = 201";
            $arrRps = $this->select_all($sqlrRps);
            foreach ($arrRps as $key => $value) {
                $sql = "SELECT COALESCE(SUM(det.valor),0) as valor
                FROM tesoegresos cab
                INNER JOIN tesoordenpago orden ON orden.id_orden = cab.id_orden AND orden.vigencia = cab.vigencia
                INNER JOIN tesoordenpago_det det ON orden.id_orden = det.id_orden AND orden.vigencia = det.vigencia
                WHERE cab.vigencia = '$vigencia'  AND orden.id_rp = '{$value['idrp']}' AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                AND cab.estado != 'R' AND cab.estado != 'N' AND det.cuentap = '$cuenta' AND det.fuente = '$fuente'
                AND det.bpim = '$bpim' AND det.indicador_producto = '$indicador_producto'
                AND det.seccion_presupuestal = '$seccion_presupuestal' AND det.area = '$area'
                AND det.codigo_vigenciag = '$vigenciaGasto' AND det.medio_pago = '$medioPago'
                AND det.detalle_sectorial = '$detSectorial' AND det.productoservicio = '$productoServicio'";
                $request += $this->select($sql)['valor'];
            }
            return $request;
        }
    }
?>
