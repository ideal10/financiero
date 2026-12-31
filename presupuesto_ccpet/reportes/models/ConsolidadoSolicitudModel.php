<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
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

        public function __construct(){
            parent::__construct();
            $this->intVersion = getVersionGastosCcpet();
        }

        public function selectTipos(){
            $sql = "SELECT nombre,inicio_cuenta as codigo FROM ccpettipo_gasto WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectDependencias(){
            $sql = "SELECT nombre,id_seccion_presupuestal as codigo FROM ".\Modules\Presupuesto\Dependencias\CatalogoDependencias::UNA_POR_CODIGO." dep WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectAreas(){
            $sql = "SELECT nombrearea as nombre,codarea as codigo FROM planacareas WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectData(string $strFechaInicial,string $strFechaFinal,string $strArea,string $strDependencia,string $strTipo,string $strVigencia){
            $arrFechaInicial = explode("-",$strFechaInicial);
            $arrFechaFinal = explode("-",$strFechaFinal);
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strVigenciaInicial = $arrFechaInicial[0];
            $this->strVigenciaFinal = $arrFechaFinal[0];
            $this->strVigencia = $strVigencia;
            if($strTipo != ""){$strTipo = " AND det.cuenta LIKE '$strTipo%'";}
            if($strArea != ""){$strArea = " AND a.codarea = $strArea";}
            if($strDependencia != ""){$strDependencia = " AND det.dependencia = '$strDependencia'";}

            $sql = "SELECT DISTINCT ps.id, 
            ps.vigencia, 
            ps.consecutivo, 
            coalesce(sum(det.valor),0) as total,
            date_format(ps.fecha_solicitud,'%d/%m/%Y') as fecha_solicitud, 
            date_format(ps.fecha_vencimiento,'%d/%m/%Y') as fecha_vencimiento, 
            a.nombrearea AS nombre_area, 
            ps.objeto,
            ps.estado,
            det.indicador as indicador_producto,
            pro.codigo as bpin,
            det.dependencia,
            det.fuente,
            det.cuenta,
            a.codarea as area,
            det.id_vig_gasto as vigencia_gasto,
            det.medio_pago,
            coalesce(pro.nombre,'') as nombre_proyecto
            FROM plan_solicitud_cdp AS ps 
            INNER JOIN planacareas AS a ON ps.id_area_solicitante = a.codarea 
            INNER JOIN plan_solicitud_cdp_det AS det ON det.id_solicitud_cdp = ps.consecutivo
            LEFT JOIN ccpproyectospresupuesto pro ON det.id_bpin = pro.id AND ps.vigencia = pro.vigencia AND pro.idunidadej = det.dependencia
            WHERE ps.vigencia = '$this->strVigencia' AND ps.estado != 'N' AND ps.fecha_solicitud BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            $strArea $strTipo $strDependencia
            GROUP BY det.cuenta,det.fuente,det.indicador,a.codarea,det.id_bpin,det.dependencia,
            det.id_vig_gasto,det.medio_pago,ps.consecutivo,det.indicador,det.id_detalle_sectorial
            ORDER BY det.id_solicitud_cdp DESC";
            $request = $this->select_all($sql);
            foreach ($request as &$data) {
                $data['nombre_cuenta'] = getNombreCuentaGastosCcpet($data['cuenta'],$this->intVersion);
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
                $sql = "SELECT COALESCE(SUM(".\Modules\Tesoreria\Egreso\PagosSql::rubro('cab', 'det')."),0) as valor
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
