<?php
    class AprobarNominaModel extends Mysql {
        private $intInicio;
        private $intPaginas;
        private $intPaginaNow;
        private $strFechaInicial;
        private $strLiquidacion;
        private $strBuscar;
        private $strEstado;
        private $strFechaFinal;
        private $intConsecutivo;
        private $intIdOrden;
        private $intIdCdp;
        private $intIdEgreso;
        private $intVigencia;
        private $strFecha;
        private $strFormaPago;
        private $strMedioPago;
        private $strTransferencia;
        private $strCuentaContable;
        private $strCuentaBanco;
        private $strConcepto;
        private $strTercero;
        private $intValorTotal;
        private $intValorDevengado;
        function __construct(){
            parent::__construct();
        }
        public function selectBuscar($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo,$strLiquidacion){
            $this->strCodigo = $strCodigo;
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strLiquidacion = $strLiquidacion;

            $limit ="";
            $strTipoEgreso ="";
            $this->intInicio = ($this->intPaginaNow-1)*$this->intPaginas;
            if($this->intPaginas != 0){
                $limit = " LIMIT $this->intInicio,$this->intPaginas";
            }
            if($this->strLiquidacion != ""){
                $this->strLiquidacion = "AND cab.id_nom = '$this->strLiquidacion'";
            }
            if($this->strCodigo != ""){
                $this->strCodigo = "AND cab.id_aprob = '$this->strCodigo'";
            }
            $sql = "SELECT
            cab.id_aprob as id,
            cab.id_nom as nomina,
            cab.id_cdp as cdp,
            cab.id_rp as rp,
            cab.id_solicitud as solicitud,
            coalesce(sol.total,0) as total_solicitud,
            coalesce(cdp.valor,0) as total_cdp,
            coalesce(rp.valor,0) as total_rp,
            cab.descripcion,
            cab.vigencia,
            cab.estado,
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha,
            cab.fecha as fecha_n,
            t.cedulanit as codigo,CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre,
            cab.tipo_mov
            FROM humnomina_aprobado cab
            LEFT JOIN ccpetcdp cdp ON cab.id_cdp = cdp.consvigencia AND cab.vigencia = cdp.vigencia AND cdp.tipo_mov = '201'
            LEFT JOIN ccpetrp rp ON cab.id_rp = rp.consvigencia AND cab.vigencia = rp.vigencia AND cdp.tipo_mov = '201'
            LEFT JOIN ccpet_solicitudnomina_cdp_cab sol ON cab.id_solicitud = sol.consecutivo AND cab.vigencia = sol.vigencia
            LEFT JOIN terceros t ON cab.tercero = t.cedulanit
            WHERE cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal' AND cab.estado NOT IN ('N','R') $this->strLiquidacion
            $this->strCodigo AND cab.tipo_mov = '201' ORDER BY cab.id_aprob DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM humnomina_aprobado cab
            LEFT JOIN ccpetcdp cdp ON cab.id_cdp = cdp.consvigencia AND cab.vigencia = cdp.vigencia AND cdp.tipo_mov = '201'
            LEFT JOIN ccpetrp rp ON cab.id_rp = rp.consvigencia AND cab.vigencia = rp.vigencia AND cdp.tipo_mov = '201'
            LEFT JOIN ccpet_solicitudnomina_cdp_cab sol ON cab.id_solicitud = sol.consecutivo AND cab.vigencia = sol.vigencia
            LEFT JOIN terceros t ON cab.tercero = t.cedulanit
            WHERE cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal' AND cab.estado NOT IN ('N','R') $this->strLiquidacion
            $this->strCodigo AND cab.tipo_mov = '201' ORDER BY cab.id_aprob DESC $limit";
            
            $request = $this->select_all($sql);
            $totalRecords = $this->select_all($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $total = count(is_array($request ?? null) ? $request : []);
            if($total > 0){
                for ($i=0; $i < $total ; $i++) {
                    $sqlComp = "SELECT * FROM tesoegresosnomina WHERE id_orden = {$request[$i]['nomina']}";
                    $comp = $this->select($sqlComp);
                    $request[$i]['comprobante'] = empty($comp) ? 0 : 1;
                    $request[$i]['format_solicitud'] = formatNum($request[$i]['total_solicitud']);
                    $request[$i]['format_cdp'] = formatNum($request[$i]['total_cdp']);
                    $request[$i]['format_rp'] = formatNum($request[$i]['total_rp']);
                }
            }
            $arrResponse = array(
                "data"=>$request,
                "start_page"=>$startPage,
                "limit_page"=>$limitPages,
                "total_pages"=>$totalPages,
                "full_data"=>$requestFull,
                "total_records"=>$totalRecords,
                "estados"=>getFiltroEstados("tesoegresosnomina")
            );
            return $arrResponse;
        }
        public function selectDatos(){
            $sql = "SELECT
            cab.id_aprob as id,
            cab.id_nom as nomina,
            cab.id_cdp as cdp,
            cab.id_rp as rp,
            cab.id_solicitud as solicitud,
            coalesce(sol.total,0) as total_solicitud,
            coalesce(cdp.valor,0) as total_cdp,
            coalesce(rp.valor,0) as total_rp,
            hum.descripcion,
            cab.fecha,
            cab.vigencia,
            cab.estado,
            cab.tipo_mov,
            t.cedulanit as codigo,CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre
            FROM humnomina_aprobado cab
            LEFT JOIN humnomina hum ON cab.id_nom  = hum.id_nom
            LEFT JOIN ccpetcdp cdp ON cab.id_cdp = cdp.consvigencia AND cab.vigencia = cdp.vigencia AND cdp.tipo_mov = '201'
            LEFT JOIN ccpetrp rp ON cab.id_rp = rp.consvigencia AND cab.vigencia = rp.vigencia AND cdp.tipo_mov = '201'
            LEFT JOIN ccpet_solicitudnomina_cdp_cab sol ON cab.id_solicitud = sol.consecutivo AND cab.vigencia = sol.vigencia
            LEFT JOIN terceros t ON cab.tercero = t.cedulanit
            WHERE cab.tipo_mov = '201'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectConsecutivos(){
            $sql = "SELECT id_aprob as id  FROM humnomina_aprobado WHERE tipo_mov = '201' AND estado NOT IN ('N','R') ORDER BY id_aprob";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>
