<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class ConsolidadoRpModel extends Mysql{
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

            $sql = "SELECT DISTINCT cab.consvigencia as rp,
            cab.idcdp as cdp,
            cab.detalle as objeto,
            det.vigencia,
            det.cuenta,
            det.productoservicio,
            det.detalle_sectorial,
            det.fuente,
            coalesce(sum(det.valor),0) as valor_rp,
            det.tipo_mov,
            det.indicador_producto,
            det.bpim as bpin,
            det.seccion_presupuestal as dependencia,
            det.tipo_gasto as tipo,
            det.codigo_vigenciag as vigencia_gasto,
            det.medio_pago,
            cta.nombre as nombre_cuenta,
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre_tercero,
            cab.tercero as documento
            FROM ccpetrp cab
            INNER JOIN ccpetrp_detalle det ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
            LEFT JOIN cuentasccpet cta ON det.cuenta = cta.codigo AND cta.version = $this->intVersion
            LEFT JOIN terceros t ON cab.tercero = t.cedulanit
            WHERE det.seccion_presupuestal LIKE '$this->strDependencia%'
            AND det.cuenta LIKE '$this->strTipo%'
            AND det.codigo_vigenciag LIKE '$this->strVigencia%'
            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
            AND det.tipo_mov = '201' AND cab.tipo_mov = '201'
            GROUP BY det.cuenta,det.fuente,det.indicador_producto,det.bpim,det.seccion_presupuestal,
            det.codigo_vigenciag,det.medio_pago,det.productoservicio,cab.consvigencia,det.detalle_sectorial
            ORDER BY cab.consvigencia DESC";
            $request = $this->select_all($sql);
            $total = count($request);
            if($total > 0){
                $intVersionFuente = getVersionFuentesCcpet();
                for ($i=0; $i < $total ; $i++) {
                    $det = $request[$i];
                    $strPrograma = substr($det['indicador_producto'],0,4);
                    try {
                        $det['nombre_proyecto'] = $this->select("SELECT * FROM ccpproyectospresupuesto WHERE codigo = '$det[bpin]'")['nombre'];
                    } catch (Exception $e) {
                        $det['nombre_proyecto'] = "";
                    }
                    
                    $det['programa'] = $strPrograma;
                    $det['nombre_fuente'] = $this->select("SELECT nombre FROM ccpet_fuentes_cuipo WHERE version = $intVersionFuente AND codigo_fuente = '$det[fuente]'")['nombre'];
                    $det['nombre_detalle_sectorial'] = $this->select("SELECT concepto as nombre FROM ppto_codigos_sectoriales WHERE codigo = '$det[detalle_sectorial]'")['nombre'];
                    $request[$i] = $det;
                }
            }
            return $request;
        }
        public function selectSaldoRp($id,$vigencia, $cuenta, $fuente, $bpim, $indicador_producto, $seccion_presupuestal,$area,$medioPago,$vigenciaGasto,$valor,$productoServicio,$detSectorial,$tercero,$rp){
            $sqlReversado = "SELECT COALESCE(SUM(det.valor),0) as valor
            FROM ccpetrp cab
            INNER JOIN ccpetrp_detalle det ON det.consvigencia = cab.consvigencia AND det.vigencia = cab.vigencia
            WHERE cab.vigencia = '$vigencia' AND cab.idcdp = $id AND det.tipo_mov LIKE '4%' AND cab.tipo_mov LIKE '4%'
            AND cab.consvigencia = $rp
            AND det.cuenta = '$cuenta' AND det.fuente = '$fuente' AND det.bpim = '$bpim'
            AND det.indicador_producto = '$indicador_producto'
            AND det.seccion_presupuestal = '$seccion_presupuestal'
            AND det.codigo_vigenciag = '$vigenciaGasto' AND det.medio_pago = '$medioPago'
            AND det.detalle_sectorial = '$detSectorial' AND det.productoservicio = '$productoServicio'";
            $requestRev= $this->select($sqlReversado)['valor'];
            $saldoRp = round($valor - $requestRev, 2);
            return $saldoRp;
        }
        public function selectSaldoObligacion($strFechaInicial,$strFechaFinal,$vigencia, $cuenta, $fuente, $bpim, $indicador_producto, $seccion_presupuestal,$area,$medioPago,$vigenciaGasto, $rp,$productoServicio,$detSectorial,$tercero){
            $sql = "SELECT COALESCE(SUM(det.valor),0) as valor
            FROM tesoordenpago cab
            INNER JOIN tesoordenpago_det det ON det.id_orden = cab.id_orden AND det.vigencia = cab.vigencia
            WHERE cab.id_rp = '$rp' AND cab.vigencia = '$vigencia' AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND cab.estado != 'R' AND cab.estado != 'N' AND det.cuentap = '$cuenta' AND det.fuente = '$fuente'
            AND det.bpim = '$bpim' AND det.indicador_producto = '$indicador_producto'
            AND det.seccion_presupuestal = '$seccion_presupuestal'
            AND det.codigo_vigenciag = '$vigenciaGasto' AND det.medio_pago = '$medioPago'
            AND det.detalle_sectorial = '$detSectorial' AND det.productoservicio = '$productoServicio'";

            $sqlNomina = "SELECT det.valor as valor
            FROM ccpetrp_detalle AS det, 
            ccpetrp AS cab, 
            humnomina_aprobado AS HN 
            WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.consvigencia = HN.id_rp 
            AND cab.consvigencia = '$rp' AND cab.vigencia = '$vigencia' AND det.cuenta = '$cuenta' AND det.fuente = '$fuente'
            AND cab.vigencia = HN.vigencia AND HN.estado != 'N'  AND cab.tipo_mov='201' AND det.tipo_mov='201'
            AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND det.bpim = '$bpim' AND det.indicador_producto = '$indicador_producto'
            AND det.seccion_presupuestal = '$seccion_presupuestal'
            AND det.codigo_vigenciag = '$vigenciaGasto' AND det.medio_pago = '$medioPago'
            AND det.detalle_sectorial = '$detSectorial' AND det.productoservicio = '$productoServicio'";

            
            $requestNomina = $this->select_all($sqlNomina);
            $nomina = 0;
            foreach ($requestNomina as $nom) { $nomina+=$nom['valor'];}
            $request = $this->select($sql)['valor'] + $nomina;
            return $request;
        }
        public function selectSaldoPagos($strFechaInicial,$strFechaFinal,$vigencia, $cuenta, $fuente, $bpim, $indicador_producto, $seccion_presupuestal,$area,$medioPago,$vigenciaGasto, $rp,$productoServicio,$detSectorial,$tercero){
            $sql = "SELECT DISTINCT det.*, det.valor as valor
            FROM tesoegresos cab
            INNER JOIN tesoordenpago_det det ON det.id_orden = cab.id_orden AND det.vigencia = cab.vigencia
            INNER JOIN tesoordenpago ope ON ope.id_orden = cab.id_orden AND ope.id_rp = '$rp'
            WHERE cab.vigencia = '$vigencia' AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND cab.estado != 'R' AND cab.estado != 'N' AND det.cuentap = '$cuenta' AND det.fuente = '$fuente'
            AND det.bpim = '$bpim' AND det.indicador_producto = '$indicador_producto'
            AND det.seccion_presupuestal = '$seccion_presupuestal'
            AND det.codigo_vigenciag = '$vigenciaGasto' AND det.medio_pago = '$medioPago'
            AND det.detalle_sectorial = '$detSectorial' AND det.productoservicio = '$productoServicio'";

            /* $sqlNomina = "SELECT DISTINCT det.*,det.valordevengado as valor from tesoegresosnomina_det det
            INNER JOIN tesoegresosnomina cab ON det.id_orden = cab.id_orden AND cab.id_egreso = det.id_egreso
            INNER JOIN humnomina_aprobado nom ON IF(nom.id_solicitud > 0, nom.id_aprob, nom.id_nom) = det.id_orden
            WHERE nom.id_rp = $rp AND  det.tipo NOT IN ('SE','PE','DS','RE','FS') 
            AND det.cuentap = '$cuenta' AND IF(nom.id_solicitud > 0, det.mes != '', det.mes = '') AND det.fuente = '$fuente' AND nom.estado = 'S' AND cab.estado = 'S' AND det.estado = 'S'
            AND det.bpin = '$bpim' AND det.indicador_producto = '$indicador_producto' AND det.seccion_presupuestal = '$seccion_presupuestal' 
            AND det.vigencia_gasto = '$vigenciaGasto' AND det.medio_pago = '$medioPago' AND det.productoservicio = '$productoServicio'
            AND cab.fecha  BETWEEN '$strFechaInicial' AND '$strFechaFinal'"; */

            $sqlNomina = "SELECT DISTINCT det.*, det.valordevengado as valor 
                            FROM tesoegresosnomina_det det
                            INNER JOIN tesoegresosnomina cab ON det.id_orden = cab.id_orden and det.id_egreso = cab.id_egreso 
                            INNER JOIN humnomina_aprobado nom ON 
                                CASE 
                                    WHEN nom.id_solicitud = 0 THEN nom.id_nom
                                    ELSE nom.id_aprob
                                END = cab.id_orden
                            WHERE nom.id_rp = 512 
                                AND det.tipo NOT IN ('SE','PE','DS','RE','FS') 
                                AND cab.version = CASE WHEN nom.id_solicitud > 0 THEN 1 ELSE 0 END
                                AND det.cuentap = '$cuenta'
                                AND det.fuente = '$fuente' 
                                AND nom.estado = 'S' 
                                AND cab.estado = 'S' 
                                AND det.estado = 'S'
                                AND det.bpin = '$bpim' 
                                AND det.indicador_producto = '$indicador_producto' 
                                AND det.seccion_presupuestal = '$seccion_presupuestal'
                                AND det.vigencia_gasto = '$vigenciaGasto'
                                AND det.medio_pago = '$medioPago' 
                                AND det.productoservicio = '$productoServicio'
                                AND cab.fecha  BETWEEN '$strFechaInicial' AND '$strFechaFinal'";

            
            $request = $this->select_all($sql);
            $requestNomina = $this->select_all($sqlNomina);
            $nomina = 0;
            $orden = 0;
            foreach ($requestNomina as $det) { $nomina+=$det['valor']; }
            foreach ($request as $det) { $orden+=$det['valor']; }
            return $orden + $nomina;
        }
    }
?>
