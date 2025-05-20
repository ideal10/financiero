<?php
    class TesoEgresoNominaModel extends Mysql {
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
        function __construct(){
            parent::__construct();
        }
        public function insertEgreso(array $arrNomina,array $arrBanco,string $strFecha,string $strFormaPago,string $strMedioPago,string $strTransferencia,int $intVigencia,int $intTipoEgreso){
            $this->strFecha = $strFecha;
            $this->intIdOrden = $arrNomina['nomina'];
            $this->intVigencia = $intVigencia;
            $this->strCuentaContable = $arrBanco['cuenta'];
            $this->strCuentaBanco = $arrBanco['cuenta_banco'];
            $this->strFormaPago = $strFormaPago;
            $this->strMedioPago = $strMedioPago;
            $this->strTransferencia = $strTransferencia;
            $this->strConcepto = $arrNomina['descripcion'];
            $arrLiquidacion = $arrNomina['detalle']['liquidacion'];
            $arrCab = array_filter($arrLiquidacion,function($e){return $e['type'] == "total";});
            $request = 0;
            foreach ($arrCab as $cab) {
                $this->intValorTotal = $cab['total']['total_neto'];
                $this->strTercero = $cab['tercero'];
                $arrDet = array_filter($arrLiquidacion,function($e)use($cab){return $cab['tercero'] == $e['documento'] && $e['type'] != "total";});
                //Guardo egreso
                $sql="INSERT INTO tesoegresosnomina (id_orden, fecha, vigencia, valortotal, valorpago, concepto, banco, cheque, tercero, cuentabanco, pago,medio_pago,estado)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)";
                $arrData = [
                    $this->intIdOrden,
                    $this->strFecha,
                    $this->intVigencia,
                    $this->intValorTotal,
                    $this->intValorTotal,
                    $this->strConcepto,
                    $this->strCuentaContable,
                    $this->strTransferencia,
                    $this->strTercero,
                    $this->strCuentaBanco,
                    $this->strFormaPago,
                    $this->strMedioPago,
                    "S",
                ];
                $this->intIdEgreso = $this->insert($sql,$arrData);
                //Guardo detalle del egreso
                foreach ($arrDet as $det) {
                    $arrPtto = $det['presupuesto'];
                    $arrCont = $det['contabilidad'];
                    $sql = "INSERT INTO tesoegresosnomina_det (id_egreso, id_orden, tipo, tercero, ntercero_det, cuentap, cc, valor, estado,
                    ndes, valordevengado, fuente, indicador_producto, bpin, medio_pago, codigo_politicap,
                    tipo_mov, cod_fun, seccion_presupuestal, vigencia_gasto)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                    $arrData = [
                        $this->intIdEgreso,
                        $this->intIdOrden,
                        $det['tipo_pago'],
                        $det['documento'],
                        $det['documento'],
                        $arrPtto['cuentaPresu'],
                        $arrPtto['centroCosto'],
                        $det['valor_neto'],
                        "S",
                        "",
                        $det['total'],
                        $arrPtto['fuente'],
                        $arrPtto['programatico'],
                        $arrPtto['proyecto'],
                        $this->strMedioPago,
                        1,
                        "201",
                        $det['id'],
                        $arrPtto['seccionPresu'],
                        1
                    ];
                    $this->insert($sql,$arrData);

                    //Contabilidad Salario y otros pagos
                    if($intTipoEgreso == 1){
                        $arrConceptos = getConceptoDet($arrCont['concepto'],2,$arrCont['tipo'],$arrPtto['centroCosto'],"","",false,"credito");
                        $arrConceptos[0]['debito'] = "S";
                        $arrConceptos[0]['credito'] = "N";
                        $arrConceptos[1] = ["debito"=>"N","credito"=>"S","cuenta"=>$this->strCuentaContable];
                        setComprobanteDet($arrCont['concepto'],$arrPtto['centroCosto'],17,$this->intIdEgreso,$det['valor_neto'],$det['documento'],$det['nombre_variable'],$this->intVigencia,2,$arrCont['tipo'],1,$arrConceptos);
                    }
                }
            }
            return $this->intIdEgreso;
        }
        public function insertComprobanteDet(int $intIdEgreso,int $intVigencia,int $intTipoEgreso,array $arrData){
            $this->intIdEgreso = $intIdEgreso;
            $this->intVigencia = $intVigencia;
            foreach ($arrData as $data) {
                if($data['tipo_egreso'] == $intTipoEgreso){
                    $arrConceptos = getConceptoDet($data['cod_pago'],2,$data['tipo'],$data['centro_costo'],"","",false,"credito");
                    $arrConceptos[0]['debito'] = "S";
                    $arrConceptos[0]['credito'] = "N";
                    $arrConceptos[1] = ["debito"=>"N","credito"=>"S","cuenta"=>$this->strCuentaContable];
                    setComprobanteDet($data['cod_pago'],$data['centro_costo'],17,$this->intIdEgreso,$data['total'],$data['documento'],$data['detalle'],$this->intVigencia,2,$data['tipo'],1,$arrConceptos);
                }
            }
        }
        public function selectLiquidacion(int $intConsecutivo,int $intIdCdp, int $intVigencia){
            $this->intConsecutivo = $intConsecutivo;
            $this->intIdCdp = $intIdCdp;
            $this->intVigencia = $intVigencia;
            $sql="SELECT cab.id_nom,cab.fecha,m.nombre as mes,
            cab.vigencia,cab.estado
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
                vap.nombre as nombre_variable,
                det.vinculacion,
                det.ptto_salario,
                det.ptto_pago,
                det.ptto_para,
                vap.funcionamiento,
                vap.inversion,
                vap.gastoscomerc as comercial,
                det.cc as centro_costo,
                det.indicador_producto,
                CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                ELSE t.razonsocial END AS nombre
                FROM humnomina_det det
                LEFT JOIN ccpethumvariables vap ON det.tipopago = vap.codigo
                LEFT JOIN terceros t ON det.cedulanit = t.cedulanit
                WHERE det.id_nom = $this->intConsecutivo";
                $arrDetalle = $this->select_all($sql);
                $total = count($arrDetalle);
                $arrDescuentos = $this->selectNominaDescuentos($this->intConsecutivo);
                $arrCdpDet = $this->selectNominaCdpDet($this->intIdCdp,$this->intVigencia);
                for ($i=0; $i < $total ; $i++) {
                    $det = $arrDetalle[$i];
                    $descuentos = array_values(array_filter($arrDescuentos,function($e) use($det){
                        return $det['id'] == $e['contrato_id'] && $det['tipo_pago'] == $e['tipo_pago'];
                    }));
                    $cdpDet = array_values(array_filter($arrCdpDet,function($e) use($det){
                        return $det['id'] == $e['codFuncionario'] && $det['tipo_pago'] == $e['tipoPago'];
                    }))[0];
                    if(!empty($descuentos)){$det['descuentos'] = $descuentos;}
                    if(!empty($arrCdpDet)){
                        $det['presupuesto'] = $cdpDet;
                        $sqlCont = "SELECT concepto_nom as concepto, tipo FROM ccpetcuentas_concepto_contable WHERE cuenta_p = '$cdpDet[cuentaPresu]' AND estado = 'S'";
                        $det['contabilidad'] = $this->select($sqlCont);
                    }
                    $arrDetalle[$i] = $det;
                }
                $request['detalle'] = $arrDetalle;
            }
            return $request;
        }
        public function selectNominaCdpDet(int $intIdCdp,int $intVigencia){
            $this->intIdCdp = $intIdCdp;
            $this->intVigencia = $intVigencia;
            $sql = "SELECT * FROM ccpetcdp_proyecto_aux WHERE consvigencia = $this->intIdCdp AND vigencia = $this->intVigencia";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectNominaDescuentos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM humnomina_det_desc WHERE id_nom = $this->intConsecutivo";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectCuentaDescuento($codigo){
            $sql = "SELECT DISTINCT T1.nombre,T1.beneficiario,T2.cuenta
                FROM humvariablesretenciones AS T1
                INNER JOIN humvariablesretenciones_det AS T2 ON T1.codigo = T2.codigo
                WHERE T1.codigo = '$codigo' AND T2.credito = 'S' ORDER BY T2.fechainicial LIMIT 1";
            return $this->select($sql);
        }
        public function selectCuentaRetencion($codigo){
            $sql = "SELECT T2.conceptoingreso as codigo FROM tesoretenciones T1, tesoretenciones_det T2 WHERE T1.id = T2.codigo AND T1.id = '$codigo'";
            $request = $this->select($sql)['codigo'];
            return $request;
        }
        public function selectParametrosNomina(){
            $sql = "SELECT * FROM humparametrosliquida";
            $request = $this->select($sql);
            return $request;
        }
        public function selectVariablesPago(){
            $sql = "SELECT * FROM ccpethumvariables WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectCuentasSectores(){
            $sql = "SELECT * FROM ccpet_cuentasectores";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectVariablesPara(){
            $sql = "SELECT codigo,funcionamiento,inversion,gastoscomerc as comercial,sector
            FROM humparafiscalesccpet_det WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>
