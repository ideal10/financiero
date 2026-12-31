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
    class ConsolidadoCdpModel extends Mysql{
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
            $this->strArea = $strArea;
            $this->strDependencia = $strDependencia;
            $this->strTipo = $strTipo;
            $this->strVigencia = $strVigencia;

            $condArea = $this->strArea != "0" && $this->strArea != "" ? " AND det.area LIKE '$this->strArea'" : "";

            $sql = "SELECT DISTINCT det.consvigencia as cdp,
            det.vigencia,
            det.cuenta,
            det.fuente,
            det.productoservicio,
            det.detalle_sectorial,
            coalesce(sum(det.valor),0) as valor_cdp,
            det.tipo_mov,
            det.indicador_producto,
            det.bpim as bpin,
            det.seccion_presupuestal as dependencia,
            det.area,
            det.tipo_gasto as tipo,
            det.codigo_vigenciag as vigencia_gasto,
            det.medio_pago,
            coalesce(pro.nombre,'') as nombre_proyecto,
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha,
            cab.solicita,
            cab.objeto
            FROM ccpetcdp cab
            INNER JOIN ccpetcdp_detalle det ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
            LEFT JOIN ccpproyectospresupuesto pro ON det.bpim = pro.codigo AND det.vigencia = pro.vigencia AND pro.idunidadej = det.seccion_presupuestal
            WHERE det.seccion_presupuestal LIKE '$this->strDependencia%'
            $condArea
            AND det.cuenta LIKE '$this->strTipo%'
            AND det.codigo_vigenciag LIKE '$this->strVigencia%'
            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
            AND det.tipo_mov = '201' AND cab.tipo_mov = '201'
            GROUP BY det.cuenta,det.fuente,det.indicador_producto,det.area,det.bpim,det.seccion_presupuestal,
            det.codigo_vigenciag,det.medio_pago,cab.consvigencia,det.productoservicio,det.detalle_sectorial
            ORDER BY det.consvigencia DESC";
            $request = $this->select_all($sql);
            foreach ($request as &$data) {
                $data['nombre_cuenta'] = getNombreCuentaGastosCcpet($data['cuenta'],$this->intVersion);
            }
            return $request;
        }
        public function selectSaldoCdp($idCdp,$vigencia, $cuenta, $fuente, $bpim, $indicador_producto, $seccion_presupuestal,$area,$medioPago,$vigenciaGasto,$valorCdp,$productoServicio,$detSectorial, string $strFechaInicial,string $strFechaFinal){
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $detSectorial = $detSectorial != "0" && $detSectorial !="" ? $detSectorial : "";
            $sqlReversado = "SELECT COALESCE(SUM(det.valor),0) as valor
            FROM ccpetcdp cab
            INNER JOIN ccpetcdp_detalle det ON det.consvigencia = cab.consvigencia AND det.vigencia = cab.vigencia
            WHERE cab.vigencia = '$vigencia' AND det.consvigencia = $idCdp AND cab.tipo_mov LIKE '4%' AND det.tipo_mov LIKE '4%'
            AND det.cuenta = '$cuenta' AND det.fuente = '$fuente' AND det.bpim = '$bpim'
            AND det.indicador_producto = '$indicador_producto'
            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
            AND det.seccion_presupuestal = '$seccion_presupuestal'
            AND det.codigo_vigenciag = '$vigenciaGasto' AND det.medio_pago = '$medioPago'
            AND det.detalle_sectorial = '$detSectorial' AND det.productoservicio = '$productoServicio'";
            $requestRev= $this->select($sqlReversado)['valor'];
            $saldo = round($valorCdp - $requestRev, 2);
            return $saldo;
        }
        public function selectSaldoRp($idCdp,$vigencia, $cuenta, $fuente, $bpim, $indicador_producto, $seccion_presupuestal,$area,$medioPago,$vigenciaGasto,$productoServicio,$detSectorial, string $strFechaInicial,string $strFechaFinal){

            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;

            $sql = "SELECT COALESCE(SUM(det.valor),0) as valor
            FROM ccpetrp cab
            INNER JOIN ccpetrp_detalle det ON det.consvigencia = cab.consvigencia AND det.vigencia = cab.vigencia
            WHERE cab.vigencia = '$vigencia' AND cab.idcdp = $idCdp
            AND cab.tipo_mov = '201' AND det.tipo_mov = '201' AND det.cuenta = '$cuenta' AND det.fuente = '$fuente'
            AND det.bpim = '$bpim' AND det.indicador_producto = '$indicador_producto'
            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
            AND det.seccion_presupuestal = '$seccion_presupuestal'
            AND det.codigo_vigenciag = '$vigenciaGasto' AND det.medio_pago = '$medioPago'
            AND det.detalle_sectorial = '$detSectorial' AND det.productoservicio = '$productoServicio'";

            $sqlReversado = "SELECT COALESCE(SUM(det.valor),0) as valor
            FROM ccpetrp cab
            INNER JOIN ccpetrp_detalle det ON det.consvigencia = cab.consvigencia AND det.vigencia = cab.vigencia
            WHERE cab.vigencia = '$vigencia' AND cab.idcdp = $idCdp
            AND cab.tipo_mov LIKE '4%' AND det.tipo_mov LIKE '4%' AND det.cuenta = '$cuenta' AND det.fuente = '$fuente'
            AND det.bpim = '$bpim' AND det.indicador_producto = '$indicador_producto'
            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
            AND det.seccion_presupuestal = '$seccion_presupuestal'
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
                AND det.seccion_presupuestal = '$seccion_presupuestal'
                AND det.codigo_vigenciag = '$vigenciaGasto' AND det.medio_pago = '$medioPago'
                AND det.detalle_sectorial = '$detSectorial' AND det.productoservicio = '$productoServicio'
                ";
                $sqlNomina = "SELECT COALESCE(SUM(det.valor),0) as valor
                FROM ccpetrp_detalle AS det, 
                ccpetrp AS cab, 
                humnomina_aprobado AS HN 
                WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.consvigencia = HN.id_rp 
                AND cab.consvigencia = '{$value['idrp']}' AND cab.vigencia = '$vigencia' AND det.cuenta = '$cuenta' AND det.fuente = '$fuente'
                AND cab.vigencia = HN.vigencia AND HN.estado != 'N'  AND cab.tipo_mov='201' AND det.tipo_mov='201'
                AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
                AND det.bpim = '$bpim' AND det.indicador_producto = '$indicador_producto'
                AND det.seccion_presupuestal = '$seccion_presupuestal'
                AND det.codigo_vigenciag = '$vigenciaGasto' AND det.medio_pago = '$medioPago'
                AND det.detalle_sectorial = '$detSectorial' AND det.productoservicio = '$productoServicio'
                ";
                $request += $this->select($sql)['valor']+$this->select($sqlNomina)['valor'];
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
                AND det.seccion_presupuestal = '$seccion_presupuestal'
                AND det.codigo_vigenciag = '$vigenciaGasto' AND det.medio_pago = '$medioPago'
                AND det.detalle_sectorial = '$detSectorial' AND det.productoservicio = '$productoServicio'";

                $sqlNomina = "SELECT DISTINCT det.valordevengado as valor
                FROM tesoegresosnomina_det AS det
                INNER JOIN tesoegresosnomina AS cab ON det.id_orden = cab.id_orden
                INNER JOIN hum_nom_cdp_rp AS nom ON nom.nomina = cab.id_orden 
                WHERE cab.vigencia = '$vigencia'  AND cab.fecha  BETWEEN '$strFechaInicial' AND '$strFechaFinal'  
                AND nom.rp = '{$value['idrp']}' AND nom.estado = 'S' AND cab.estado = 'S' 
                AND det.cuentap = '$cuenta' AND det.fuente = '$fuente'
                AND det.bpin = '$bpim' AND det.indicador_producto = '$indicador_producto'
                AND det.seccion_presupuestal = '$seccion_presupuestal' 
                AND det.vigencia_gasto = '$vigenciaGasto' AND det.medio_pago = '$medioPago'
                AND det.productoservicio = '$productoServicio'
                AND NOT(det.tipo='SE' OR det.tipo='PE' OR det.tipo='DS' OR det.tipo='RE' OR det.tipo='FS')";
                $requestNomina = $this->select_all($sqlNomina);
                $nomina = 0;
                foreach ($requestNomina as $nom) { $nomina+=$nom['valor'];}
                $request += $this->select($sql)['valor']+$nomina;
            }
            return $request;
        }
    }
?>
