<?php
    class RetencionesModel extends Mysql{
        private $intConsecutivo;
        private $intIdNovedad;
        private $strFecha;
        private $intMes;
        private $intVigencia;
        private $intTotal;
        private $strDescripcion;
        private $strCodigoRetencion;

        function __construct(){
            parent::__construct();
        }
        
        public function insertRetencion(string $strFecha,array $arrNovedad,int $intTotal){
            $this->intTotal = $intTotal;
            $this->strFecha = $strFecha;
            $this->intIdNovedad = $arrNovedad['id'];
            $this->strCodigoRetencion = $this->selectCodigoRetencion();
            $sql = "INSERT INTO hum_retencionesfun_cab (novedad_id,total,fecha,tipo_retencion) VALUES(?,?,?,?)";
            $request = $this->insert($sql,[$this->intIdNovedad,$this->intTotal,$this->strFecha,$this->strCodigoRetencion]);
            return $request;
        }

        public function updateRetencion(int $intConsecutivo,string $strFecha,int $intTotal){
            $this->intConsecutivo = $intConsecutivo;
            $this->intTotal = $intTotal;
            $this->strFecha = $strFecha;
            $sql = "UPDATE hum_retencionesfun_cab SET total=?,fecha=? WHERE id = $this->intConsecutivo";
            $request = $this->update($sql,[$this->intTotal,$this->strFecha]);
            return $request;
        }

        public function insertRetencionDet(int $intConsecutivo, array $arrData,string $strFecha){
            $vigencia = explode("-",$strFecha)[0];
            $this->intConsecutivo = $intConsecutivo;
            $this->strCodigoRetencion = $this->selectCodigoRetencion();
            $this->delete("DELETE FROM hum_retencionesfun WHERE cc = $this->intConsecutivo");
            foreach ($arrData as $data) {
                $sql="INSERT INTO hum_retencionesfun (docfuncionario,nomfuncionario,valorretencion,tipopago,cod_funcionario,cc,dependiente,fecha,mes,vigencia,tiporetencion)
                VALUES(?,?,?,?,?,?,?,?,?,?,?)";
                $this->insert($sql,[
                    $data['documento'],
                    $data['nombre'],
                    $data['retencion'],
                    $data['tipo_pago'],
                    $data['id'],
                    $this->intConsecutivo,
                    $data['dependiente'],
                    $strFecha,
                    $data['mes'],
                    $vigencia,
                    $this->strCodigoRetencion,
                ]);
            }
        }

        public function selectRetencionEdit(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT id,novedad_id,date_format(fecha,'%Y-%m-%d') as fecha,estado,id_nom
            FROM hum_retencionesfun_cab WHERE id=$this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sql = "SELECT cod_funcionario,
                valorretencion as retencion,
                tipopago as tipo_pago,
                dependiente,
                docfuncionario as documento
                FROM hum_retencionesfun WHERE cc =$this->intConsecutivo";
                $request['detalle'] = $this->select_all($sql);
            }
            return $request;
        }

        public function updateRetencionesStatus(int $intConsecutivo,string $estado){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE hum_retencionesfun_cab SET estado = ? WHERE id = $this->intConsecutivo";
            $request = $this->update($sql,[$estado]);
            return $request;
        }

        public function selectRetencionesSearch($strFechaInicial,$strFechaFinal,$strCodigo){
            $sql = "SELECT id,
            novedad_id,
            estado,
            total,
            id_nom,
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha
            FROM hum_retencionesfun_cab
            WHERE fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND id LIKE '$strCodigo%'
            ORDER BY id DESC";
            $request = $this->select_all($sql);
            $total = count(is_array($request ?? null) ? $request : []);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['is_status'] = $request[$i]['estado'] =="S"? 1 : 0;
            }
            return $request;
        }

        public function selectCodigoRetencion(){
            $id = HelperNomina::getParametrosNomina()['retencion'];
            $sql = "SELECT COALESCE(codigo,'') as codigo FROM tesoretenciones WHERE  id = $id";
            $request = $this->select($sql)['codigo'];
            return $request;
        }

        public function selectLiquidaciones(){
            $sql="SELECT cab.id_nom as id,cab.fecha,m.nombre as mes,cab.novedad_id,
            cab.vigencia,cab.estado,cab.descripcion
            FROM humnomina cab
            LEFT JOIN meses m ON cab.mes = m.id
            WHERE cab.estado == 'P' ORDER BY cab.id_nom DESC";
            $request = $this->select_all($sql);
            $arrData = [];
            if(!empty($request)){
                foreach ($request as &$data) {
                    $this->intConsecutivo = $data['id'];
                    $sql = "SELECT * FROM humnomina_planilla_det WHERE id_nom = $this->intConsecutivo AND estado != 'N'";
                    $planilla = $this->select($sql);
                    if(empty($planilla)){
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
                        $total = count(is_array($arrDetalle ?? null) ? $arrDetalle : []);
                        for ($i=0; $i < $total ; $i++) {
                            $det = $arrDetalle[$i];
                            $det['descuentos'] = [];
                            if(strpos($det['descripcion'],"VACACIONES - SUELDO PERSONAL DE NOMINA") === false){
                                $det['descuentos'] = $this->selectNominaDescuentos($this->intConsecutivo,$det['id'],$det['tipo_pago']);
                            }
                            $sector ="FUNCIONAMIENTO";
                            if($det['indicador_producto'] != ""){
                                $sector = substr($det['indicador_producto'],0,2);
                                $sector = $this->select("SELECT nombre FROM ccpetsectores WHERE codigo='$sector'")['nombre'];
                            }
                            $det['sector'] = $sector;
                            $arrDetalle[$i] = $det;
                        }
                        $data['detalle'] = $arrDetalle;
                        array_push($arrData,$data);
                    }
                }
            }
            return $arrData;
        }

        public function selectHistorico($strFecha,$arrTerceros){
            $arrData = [];
            foreach ($arrTerceros as $tercero) {
                $strFechaIngreso = new DateTime($tercero['fecha_ingreso']);
                $strFechaFinal = new DateTime($strFecha);
                $diff = $strFechaIngreso->diff($strFechaFinal);
                $meses = ($diff->y * 12) + $diff->m;
                $meses = $meses > 12 ? 12 : $meses;
                
                
                $strFechaInicial = $strFechaFinal->modify("-$meses months");
                $strFechaInicial = $strFechaInicial->format("Y-m-d");
                $request = $this->selectLiquidacion($strFechaInicial,$strFecha,$tercero['documento']);
                if(!empty($request)){
                    $request['meses'] = $meses;
                    array_push($arrData,$request);
                }
            }
            return $arrData;
        }

        private function selectLiquidacion($strFechaInicial,$strFechaFinal,$strTercero){
            $sql = "SELECT det.id_nom,
            det.cedulanit as documento,
            det.salbas as salario,
            det.diaslab dias,
            sum(det.devendias) as total,
            sum(det.ibc) as valor_ibc,
            sum(det.salud) as valor_salud_empleado,
            sum(det.saludemp) as valor_salud_empresa,
            sum(det.pension) as valor_pension_empleado,
            sum(det.pensionemp) as valor_pension_empresa,
            sum(det.fondosolid) as valor_fondo,
            sum(det.retefte) as valor_retencion,
            sum(det.otrasdeduc) as valor_descuento,
            sum(det.totaldeduc) as valor_total_descuentos,
            sum(det.netopagar) as valor_neto,
            sum(det.cajacf) as valor_aporte_ccf,
            sum(det.sena) as valor_aporte_sena,
            sum(det.icbf) as valor_aporte_icbf,
            sum(det.instecnicos) as valor_aporte_inst,
            sum(det.esap) as valor_aporte_esap,
            sum(det.basepara) as valor_ibc_para,
            sum(det.basearp) as valor_ibc_arl,
            sum(det.arp) as valor_arl,
            sum(det.totalsalud) as valor_total_salud,
            sum(det.totalpension) as valor_total_pension,
            det.tipopago as tipo_pago,
            det.idfuncionario as id,
            det.detalle as descripcion,
            vap.nombre as nombre_variable,
            det.indicador_producto,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre
            FROM humnomina_det det
            LEFT JOIN humnomina cab ON cab.id_nom = det.id_nom
            LEFT JOIN ccpethumvariables vap ON det.tipopago = vap.codigo
            LEFT JOIN terceros t ON det.cedulanit = t.cedulanit
            WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado = 'P' AND det.cedulanit = '$strTercero'";
            $request = $this->select($sql);
            return $request;
        }
    }
?>
