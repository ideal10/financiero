<?php
    class TesoEgresoNominaModel extends Mysql {
        private $intConsecutivo;
        private $intIdOrden;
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
        public function insertEgreso($arrNomina,$arrBanco,$strFecha,$strFormaPago,$strMedioPago,$strTransferencia){
            $arrFecha = explode("-",$strFecha);
            $this->strFecha = $strFecha;
            $this->intIdOrden = $arrNomina['nomina'];
            $this->intVigencia = $arrFecha[0];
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
                /*
                foreach ($arrDet as $det) {
                    $sql = "INSERT INTO tesoegresosnomina_det (id_egreso, id_orden, tipo, tercero, ntercero_det, cuentap, cc, valor, estado, ndes, valordevengado, fuente, indicador_producto, bpin, medio_pago, codigo_politicap, tipo_mov, proyecto, idborrar, cod_fun, seccion_presupuestal, vigencia_gasto)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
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
                }*/
            }
            return $request;
        }
        public function insertComprobanteDet(int $strLiquidacion,array $arrData){
            $arrVariablesPara = $this->selectVariablesPara();
            $this->strLiquidacion = $strLiquidacion;
            foreach ($arrData as $det) {
                if(isset($det['cod_para'])){

                    $arrDetCredito = array_values(array_filter($arrVariablesPara,function($e)use($det){return $e['codigo'] == $det['cod_para'];}))[0];
                    $codCredito = $det['tipo'] =="IN" ? $arrDetCredito['inversion'] : $det['tipo'] =="F" ? $arrDetCredito['funcionamiento'] : $arrDetCredito['comercial'];
                    $arrConcepto[0] = getConceptoDet($det['cod_pago'],2,$det['tipo'],$det['centro_costo'],"",$det['sector'])[0];
                    $arrConcepto[1] = array_values(array_filter(
                        getConceptoDet($codCredito,2,$det['tipo'],$det['centro_costo'],"",$det['sector'])
                    ,function($e){return $e['credito'] == "S";}))[0];
                }else if(isset($det['tipo_descuento'])){
                    if($det['tipo_descuento']=="DE"){
                        $debito = array_values(array_filter(
                            getConceptoDet($det['cod_pago'],2,$det['tipo'],$det['centro_costo'],"",$det['sector'])
                        ,function($e){
                            return $e['credito'] == "S";
                        }))[0];
                        $debito['debito'] = "S";
                        $debito['credito'] ="N";
                        $arrConcepto[0] = $debito;
                        $arrConcepto[1]['credito'] = "S";
                        $arrConcepto[1]['cuenta'] = $det['cuenta'];
                    }else{
                        $arrConcepto[0] = getConceptoDet($det['cod_pago'],2,$det['tipo'],$det['centro_costo'],"",$det['sector'])[0];
                        $arrConcepto[1] = array_values(array_filter(
                            getConceptoDet($det['tipo_retencion'],4,"RI",$det['centro_costo'],"",$det['sector'])
                        ,function($e){
                            return $e['credito'] == "S";
                        }))[0];
                    }
                }else{
                    $arrConcepto = getConceptoDet($det['cod_pago'],2,$det['tipo'],$det['centro_costo'],"",$det['sector']);
                }
                foreach($arrConcepto as $concepto){
                    $sql="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?)";
                    $data = [
                        "4 ".$this->strLiquidacion,
                        $concepto['cuenta'],
                        $det['documento'],
                        $det['centro_costo'],
                        $det['detalle'],
                        $concepto['debito'] == "S" ? $det['total'] : 0,
                        $concepto['credito'] == "S" ? $det['total'] : 0,
                        1,
                        $this->intVigencia,
                        4,
                        $this->strLiquidacion,
                    ];
                    $this->insert($sql,$data);
                }
            }
        }
        public function selectLiquidacion(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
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
                for ($i=0; $i < $total ; $i++) {
                    $det = $arrDetalle[$i];
                    $descuentos = array_values(array_filter($arrDescuentos,function($e) use($det){
                        return $det['id'] == $e['contrato_id'] && $det['tipo_pago'] == $e['tipo_pago'];
                    }));
                    if(!empty($descuentos)){
                        $det['descuentos'] = $descuentos;
                    }
                    $arrDetalle[$i] = $det;
                }
                $request['detalle'] = $arrDetalle;
            }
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
