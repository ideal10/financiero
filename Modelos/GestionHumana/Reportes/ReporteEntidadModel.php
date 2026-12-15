<?php
    class ReporteEntidadModel extends Mysql {
        private $intConsecutivo;
        public function __construct(){
            parent::__construct();
        }

        public function selectLiquidaciones($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            if($strCodigo != ""){
                $strCodigo = "AND cab.id_nom = '$strCodigo'";
            }
            $sql = "SELECT cab.id_nom as id,
            cab.vigencia,
            cab.estado,
            me.nombre as mes,
            cab.descripcion,
            COALESCE(sol.id,'') as solicitud,
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha
            FROM humnomina cab
            LEFT JOIN ccpet_solicitudnomina_cdp_cab sol ON sol.id_nom = cab.id_nom AND sol.estado != 'N'
            LEFT JOIN meses me ON me.id = cab.mes
            WHERE cab.estado != 'N' AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' $strCodigo
            ORDER BY cab.id_nom DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM humnomina cab
            LEFT JOIN meses me ON me.id = cab.mes
            WHERE cab.estado != 'N' AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' $strCodigo
            ORDER BY cab.id_nom DESC $limit";

            $request = $this->select_all($sql);
            $totalRecords = $this->select($sqlTotal)['total'];

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public function selectLiquidacion(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql="SELECT cab.id_nom,cab.fecha,m.nombre as mes,
            cab.vigencia,cab.estado,cab.tipo
            FROM humnomina cab
            LEFT JOIN meses m ON cab.mes = m.id
            WHERE cab.id_nom = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sql = "SELECT det.id_nom,
                det.cedulanit as documento,
                det.salbas as salario,
                det.diaslab dias,
                det.devendias as total,
                det.ibc as valor_ibc,
                det.salud as valor_salud_empleado,
                det.saludemp as valor_salud_empresa,
                det.pension as valor_pension_empleado,
                det.pensionemp as valor_pension_empresa,
                det.fondosolid as valor_fondo,
                det.retefte as valor_retencion,
                det.otrasdeduc as valor_descuento,
                det.totaldeduc as valor_total_descuentos,
                det.netopagar as valor_neto,
                det.cajacf as valor_aporte_ccf,
                det.sena as valor_aporte_sena,
                det.icbf as valor_aporte_icbf,
                det.instecnicos as valor_aporte_inst,
                det.esap as valor_aporte_esap,
                det.basepara as valor_ibc_para,
                det.basearp as valor_ibc_arl,
                det.arp as valor_arl,
                det.totalsalud as valor_total_salud,
                det.totalpension as valor_total_pension,
                det.tipopago as tipo_pago,
                det.idfuncionario as id,
                det.detalle as descripcion,
                det.tercero_eps,
                det.tercero_arl,
                det.tercero_afp,
                det.tercero_fondo,
                vap.nombre as nombre_variable,
                det.indicador_producto,
                CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                ELSE t.razonsocial END AS nombre
                FROM humnomina_det det
                LEFT JOIN ccpethumvariables vap ON det.tipopago = vap.codigo
                LEFT JOIN terceros t ON det.cedulanit = t.cedulanit
                WHERE det.id_nom = $this->intConsecutivo";
                $arrDetalle = $this->select_all($sql);
                $request['detalle'] = $arrDetalle;
            }
            return $request;
        }
        
        public function selectDescuentos($intConsecutivo){
            $entidad = configBasica();
            $this->intConsecutivo = $intConsecutivo;
            $arrDescuentos = [];

            $sql = "SELECT DISTINCT det.valor as valor_neto, det.tercero as documento,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                ELSE t.razonsocial
            END AS nombre
            FROM humnomina_det hum
            INNER JOIN humnomina_det_desc det ON det.tipo_pago = hum.tipopago AND hum.id_nom = det.id_nom
            LEFT JOIN terceros t ON det.tercero = t.cedulanit
            WHERE det.id_nom = $this->intConsecutivo AND det.estado != 'N' AND det.tipo_descuento = 'RE'";
            $retenciones = $this->select_all($sql);

            $sql = "SELECT DISTINCT det.valor as valor_neto, det.tercero as documento,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                ELSE t.razonsocial
            END AS nombre,
            re.beneficiario as documento_entidad,
            ter.razonsocial as nombre_entidad
            FROM humnomina_det hum
            INNER JOIN humnomina_det_desc det ON det.tipo_pago = hum.tipopago AND hum.id_nom = det.id_nom
            INNER JOIN humvariablesretenciones re ON det.tipo_retencion = re.codigo
            INNER JOIN terceros ter ON re.beneficiario = ter.cedulanit
            LEFT JOIN terceros t ON det.tercero = t.cedulanit
            WHERE det.id_nom = $this->intConsecutivo AND det.estado != 'N'";
            $descuentosCSF = $this->select_all($sql);

            $sql = "SELECT DISTINCT det.valor as valor_neto, det.tercero as documento,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                ELSE t.razonsocial
            END AS nombre
            FROM humnomina_det hum
            INNER JOIN humnomina_det_desc det ON det.tipo_pago = hum.tipopago AND hum.id_nom = det.id_nom
            INNER JOIN tesomediodepagossf re ON det.tipo_retencion = re.id
            INNER JOIN humretenempleados hre ON hre.id = det.id_descuento
            LEFT JOIN terceros t ON det.tercero = t.cedulanit
            WHERE det.id_nom = $this->intConsecutivo AND det.estado != 'N' AND hre.modo_pago = 'SSF'";
            $descuentosSSF = $this->select_all($sql);

            foreach ($descuentosCSF as $det) {
                $det['tipo']="descuento";
                $arrDescuentos[] = $det;
            }

            foreach ($descuentosSSF as $det) {
                $det['tipo']="descuento";
                $det['documento_entidad'] = $entidad['nit'];
                $det['nombre_entidad'] = $entidad['razonsocial'];
                $arrDescuentos[] = $det;
            }

            foreach ($retenciones as $det) {
                $det['tipo']="retenciones";
                $det['documento_entidad'] = $entidad['nit'];
                $det['nombre_entidad'] = $entidad['razonsocial'];
                $arrDescuentos[] = $det;
            }
            return $arrDescuentos;
        }
    }
?>
