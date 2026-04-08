<?php
    class EgresoNominaModel extends Mysql {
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

        public function insertEgreso(array $arrNomina,array $arrBanco,string $strFecha,string $strFormaPago,string $strMedioPago,string $strTransferencia,int $intVigencia,int $intTipoEgreso){
            $tipoComprobante = 17;
            $this->strFecha = $strFecha;
            $this->intIdOrden = $arrNomina['id'];
            $this->intVigencia = $intVigencia;
            $this->strCuentaContable = $arrBanco['cuenta'];
            $this->strCuentaBanco = $arrBanco['cuenta_banco'];
            $this->strFormaPago = $strFormaPago;
            $this->strMedioPago = $strMedioPago;
            $this->strTransferencia = $strTransferencia;
            $this->strConcepto = $arrNomina['descripcion'];
            $arrLiquidacion = $arrNomina['detalle']['liquidacion'];
            $arrCab = array_filter($arrLiquidacion,function($e){return $e['type'] == "total";});
            foreach ($arrCab as $cab) {
                $this->intValorTotal = $cab['total_neto'];
                $this->intValorDevengado = $cab['total_valor'];
                $this->strTercero = $intTipoEgreso == 2 ? $arrNomina['tercero'] : $cab['tercero'];
                $arrDet = array_filter($arrLiquidacion,function($e)use($cab,$intTipoEgreso){
                    if($intTipoEgreso == 1){
                        return $cab['tercero'] == $e['documento']  && $e['type'] != "total";
                    }else{
                        return $cab['tercero'] == $e['documento_entidad'] && $e['type'] != "total";
                    }
                });
                //Guardo egreso
                $sql="INSERT INTO tesoegresosnomina (id_orden, fecha, vigencia, valortotal, valorpago, concepto, banco, cheque, tercero, cuentabanco, pago, medio_pago, estado, version)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                $arrData = [
                    $this->intIdOrden,
                    $this->strFecha,
                    $this->intVigencia,
                    $this->intValorDevengado,
                    $this->intValorTotal,
                    $this->strConcepto,
                    $this->strCuentaContable,
                    $this->strTransferencia,
                    $this->strTercero,
                    $this->strCuentaBanco,
                    $this->strFormaPago,
                    $this->strMedioPago,
                    "S",
                    1,
                ];
                $this->intIdEgreso = $this->insert($sql,$arrData);
                insertAuditoria("teso_auditoria","teso_funciones_id",16,"Crear",$this->intIdEgreso,"Egreso nomina","teso_funciones");
                setComprobanteCab($this->intIdEgreso,$strFecha,$arrNomina['descripcion'],$this->intValorTotal,$tipoComprobante);
                //Guardo detalle del egreso
                foreach ($arrDet as $det) {
                    $arrPtto = $det['presupuesto'];
                    if(empty($arrPtto)){
                        $arrPtto = array(
                            "cuentaPresu"=>"",
                            "centroCosto"=>$det['centro_costo'],
                            "fuente"=>"",
                            "programatico"=>"",
                            "proyecto"=>"",
                            "seccionPresu"=>"",
                            "meta"=>"",
                        );
                    }
                    

                    $sql = "INSERT INTO tesoegresosnomina_det (id_egreso, id_orden, tipo, tercero, ntercero_det, cuentap, cc, valor, estado,
                    ndes, valordevengado, fuente, indicador_producto, bpin, medio_pago, codigo_politicap,
                    tipo_mov, cod_fun, seccion_presupuestal, vigencia_gasto,mes,meta)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                    if(isset($arrPtto['cuentaPresu'])){
                        $sqlCont = "SELECT concepto_cont as concepto, tipo FROM ccpetcuentas_concepto_contable WHERE cuenta_p = '{$arrPtto['cuentaPresu']}' AND estado = 'S'";
                        $arrCont = $this->select($sqlCont);
                        $arrData = [
                            $this->intIdEgreso,
                            $this->intIdOrden,
                            $intTipoEgreso == 3 ? $det['tipo_descuento'] : $det['tipo_pago'],
                            $intTipoEgreso != 1 ? $det['documento_entidad'] : $det['documento'],
                            $det['documento'],
                            $arrPtto['cuentaPresu'],
                            $arrPtto['centroCosto'],
                            $det['valor_neto'],
                            "S",
                            isset($det['id_descuento']) ? $det['id_descuento'] : 0,
                            isset($det['id_descuento']) ? $det['valor_neto'] : $det['total'],
                            $arrPtto['fuente'],
                            $arrPtto['programatico'],
                            $arrPtto['proyecto'],
                            $this->strMedioPago,
                            1,
                            "201",
                            $det['id'],
                            $arrPtto['seccionPresu'],
                            1,
                            isset($det['id_descuento']) ? $det['mes'] : "",
                            $arrPtto['meta'],
                        ];
                        $this->insert($sql,$arrData);
                        //Contabilidad Salario, otros pagos y parafiscales
                        if($intTipoEgreso == 1){
                            $strConcepto = $det['nombre_variable'];
                            $strTercero = $det['documento'];
                            $params = ["concepto"=>$arrCont['concepto'],"modulo"=>2,"tipo"=>$arrCont['tipo'],"centro_costo"=>$arrPtto['centroCosto']];
                            $arrCuenta = HelperContabilidad::getCuentaContable($params);
                            $arrConceptos = [
                                ["debito"=>"S","credito"=>"N","cuenta"=>$arrCuenta['asociado_a']],
                                ["debito"=>"N","credito"=>"S","cuenta"=>$this->strCuentaContable]
                            ];
                        }else{
                            $strConcepto = $det['nombre_tipo'];
                            $strTercero = $det['documento_entidad'];
                            $arrConceptos[0] = array("debito"=>"S","credito"=>"N","cuenta"=>$det['cuenta']);
                            $arrConceptos[1] = array("debito"=>"N","credito"=>"S","cuenta"=>$this->strCuentaContable);
                            $sqlUpdateDesc = "UPDATE humretenempleados_det SET estado =? WHERE cab_id = $det[id_descuento] AND mes='$det[mes]'";
                            $sqlUpdateDescNom = "UPDATE humnomina_det_desc SET estado =? WHERE id_descuento = $det[id_descuento]";
                            $this->update($sqlUpdateDesc,['P']);
                            $this->update($sqlUpdateDescNom,['P']);
                            $requestDesc = $this->select_all("SELECT * FROM humretenempleados_det WHERE cab_id = $det[id_descuento] AND estado = 'S'");
                            if(empty($requestDesc)){ $this->update("UPDATE humretenempleados SET estado =? WHERE id = $det[id_descuento]",['P']); }
                        }
                        setComprobanteDet($arrCont['concepto'],$arrPtto['centroCosto'],$tipoComprobante,$this->intIdEgreso,$det['valor_neto'],$strTercero,$strConcepto,$this->intVigencia,2,$arrCont['tipo'],1,$arrConceptos);
                    }else{
                        foreach ($arrPtto as $ptto) {

                            $valor = $det['valor_neto']*($ptto['porcentaje']/100);
                            $sqlCont = "SELECT concepto_cont as concepto, tipo FROM ccpetcuentas_concepto_contable WHERE cuenta_p = '{$ptto['cuentaPresu']}' AND estado = 'S'";
                            $arrCont = $this->select($sqlCont);
                            $arrData = [
                                $this->intIdEgreso,
                                $this->intIdOrden,
                                $intTipoEgreso == 3 ? $det['tipo_descuento'] : $det['tipo_pago'],
                                $intTipoEgreso != 1 ? $det['documento_entidad'] : $det['documento'],
                                $det['documento'],
                                $ptto['cuentaPresu'],
                                $ptto['centroCosto'],
                                $valor,
                                "S",
                                isset($det['id_descuento']) ? $det['id_descuento'] : 0,
                                isset($det['id_descuento']) ? $valor : $det['total'],
                                $ptto['fuente'],
                                $ptto['programatico'],
                                $ptto['proyecto'],
                                $this->strMedioPago,
                                1,
                                "201",
                                $det['id'],
                                $ptto['seccionPresu'],
                                1,
                                isset($det['id_descuento']) ? $det['mes'] : "",
                                $ptto['meta']
                            ];
                            $this->insert($sql,$arrData);

                            //Contabilidad Salario, otros pagos y parafiscales
                            if($intTipoEgreso == 1){
                                $strConcepto = $det['nombre_variable'];
                                $strTercero = $det['documento'];
                                $arrConceptos = getConceptoDet($arrCont['concepto'],2,$arrCont['tipo'],$ptto['centroCosto'],"","",false,"debito");

                                $arrConceptos[0]['debito'] = "S";
                                $arrConceptos[0]['cuenta'] = $arrConceptos[0]['asociado_a'];
                                $arrConceptos[0]['credito'] = "N";
                                $arrConceptos[1] = ["debito"=>"N","credito"=>"S","cuenta"=>$this->strCuentaContable];
                            }else{
                                $strConcepto = $det['nombre_tipo'];
                                $strTercero = $det['documento_entidad'];
                                $arrConceptos[0] = array("debito"=>"S","credito"=>"N","cuenta"=>$det['cuenta']);
                                $arrConceptos[1] = array("debito"=>"N","credito"=>"S","cuenta"=>$this->strCuentaContable);
                                $sqlUpdateDesc = "UPDATE humretenempleados_det SET estado =? WHERE cab_id = $det[id_descuento] AND mes='$det[mes]'";
                                $sqlUpdateDescNom = "UPDATE humnomina_det_desc SET estado =? WHERE id_descuento = $det[id_descuento]";
                                $this->update($sqlUpdateDesc,['P']);
                                $this->update($sqlUpdateDescNom,['P']);
                                $requestDesc = $this->select_all("SELECT * FROM humretenempleados_det WHERE cab_id = $det[id_descuento] AND estado = 'S'");
                                if(empty($requestDesc)){ $this->update("UPDATE humretenempleados SET estado =? WHERE id = $det[id_descuento]",['P']); }
                            }
                            setComprobanteDet($arrCont['concepto'],$ptto['centroCosto'],$tipoComprobante,$this->intIdEgreso,$valor,$strTercero,$strConcepto,$this->intVigencia,2,$arrCont['tipo'],1,$arrConceptos);
                        }
                    }
                    
                }
            }
            return $this->intIdEgreso;
        }

        public function insertEgresoPlanilla(array $arrNomina,array $arrBanco,string $strFecha,string $strFormaPago,string $strMedioPago,string $strTransferencia,int $intVigencia,int $intValorTotal){
            $tipoComprobante = 17;
            $this->strFecha = $strFecha;
            $this->intIdOrden = $arrNomina['id'];
            $this->intVigencia = $intVigencia;
            $this->strCuentaContable = $arrBanco['cuenta'];
            $this->strCuentaBanco = $arrBanco['cuenta_banco'];
            $this->strFormaPago = $strFormaPago;
            $this->strMedioPago = $strMedioPago;
            $this->strTransferencia = $strTransferencia;
            $this->strConcepto = $arrNomina['descripcion'];
            $this->intValorTotal = $intValorTotal;
            $arrLiquidacion = $arrNomina['detalle']['liquidacion'];
            $arrDet = array_filter($arrLiquidacion,function($e){return $e['type'] == "det";});
            //Guardo egreso
            $sql="INSERT INTO tesoegresosnomina (id_orden, fecha, vigencia, valortotal, valorpago, concepto, banco, cheque, tercero, cuentabanco, pago, medio_pago, estado, version)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            $arrData = [
                $this->intIdOrden,
                $this->strFecha,
                $this->intVigencia,
                $this->intValorTotal,
                $this->intValorTotal,
                $this->strConcepto,
                $this->strCuentaContable,
                $this->strTransferencia,
                $arrNomina['tercero'],
                $this->strCuentaBanco,
                $this->strFormaPago,
                $this->strMedioPago,
                "S",
                1,
            ];
            $this->intIdEgreso = $this->insert($sql,$arrData);
            insertAuditoria("teso_auditoria","teso_funciones_id",16,"Crear",$this->intIdEgreso,"Egreso nomina","teso_funciones");
            setComprobanteCab($this->intIdEgreso,$strFecha,$arrNomina['descripcion'],$intValorTotal,$tipoComprobante);
            foreach ($arrDet as $det) {
                //Guardo detalle del egreso
                $arrPtto = $det['presupuesto'];
                if(empty($arrPtto)){
                    $arrPtto = array(
                        "cuentaPresu"=>"",
                        "centroCosto"=>"",
                        "fuente"=>"",
                        "programatico"=>"",
                        "proyecto"=>"",
                        "seccionPresu"=>"",
                        "meta"=>"",
                    );
                }
                $arrCont = $det['contabilidad'];
                
                $sql = "INSERT INTO tesoegresosnomina_det (id_egreso, id_orden, tipo, tercero, ntercero_det, cuentap, cc, valor, estado,
                ndes, valordevengado, fuente, indicador_producto, bpin, medio_pago, codigo_politicap,
                tipo_mov, cod_fun, seccion_presupuestal, vigencia_gasto,meta)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                if(isset($arrPtto['cuentaPresu'])){
                    $arrData = [
                        $this->intIdEgreso,
                        $this->intIdOrden,
                        $det['tipo_pago'],
                        $det['documento_entidad'],
                        $det['documento'],
                        $arrPtto['cuentaPresu'],
                        $arrPtto['centroCosto'],
                        $det['valor_neto'],
                        "S",
                        isset($det['cod_para']) ? $det['cod_para'] : "",
                        $det['valor_neto'],
                        $arrPtto['fuente'],
                        $arrPtto['programatico'],
                        $arrPtto['proyecto'],
                        $this->strMedioPago,
                        1,
                        "201",
                        $det['id'],
                        $arrPtto['seccionPresu'],
                        1,
                        $arrPtto['meta'],
                    ];
                    $this->insert($sql,$arrData);
                    //Contabilidad Salario, otros pagos y parafiscales
                    $strConcepto = $det['nombre_tipo'];
                    $strTercero = $det['documento_entidad'];
                    if($det['tipo_pago'] == "PE" || $det['tipo_pago'] == "SE" || $det['tipo_pago'] == "FS" ){
                        $arrPtto['centroCosto'] = $det['centro_costo'];
                        $arrConceptos = getConceptoDet($det['cod_para'],2,$det['ptto_para'],$arrPtto['centroCosto'],"","",false,"credito");
                        $arrConceptos[0]['debito'] = "S";
                        $arrConceptos[0]['credito'] = "N";
                        $arrConceptos[1] = ["debito"=>"N","credito"=>"S","cuenta"=>$this->strCuentaContable];
                    }else{
                        $arrConcepto = getConceptoDet($det['cod_para'], 2, $det['ptto_para'], $det['centro_costo'], "")[0];
                        $arrDebito = $arrConcepto;
                        $arrDebito['cuenta'] = $arrDebito['asociado_a'];
                        $arrConceptos[0] = $arrDebito;
                        $arrConceptos[1] = ["debito"=>"N","credito"=>"S","cuenta"=>$this->strCuentaContable];
                    }
                    setComprobanteDet($arrCont['concepto'],$arrPtto['centroCosto'],$tipoComprobante,$this->intIdEgreso,$det['valor_neto'],$strTercero,$strConcepto,$this->intVigencia,2,$arrCont['tipo'],1,$arrConceptos);
                }else{
                    foreach ($arrPtto as $ptto) {
                        $valor = $det['valor_neto']*($ptto['porcentaje']/100);
                        $arrData = [
                            $this->intIdEgreso,
                            $this->intIdOrden,
                            $det['tipo_pago'],
                            $det['documento_entidad'],
                            $det['documento'],
                            $ptto['cuentaPresu'],
                            $ptto['centroCosto'],
                            $valor,
                            "S",
                            $det['cod_para'],
                            $valor,
                            $ptto['fuente'],
                            $ptto['programatico'],
                            $ptto['proyecto'],
                            $this->strMedioPago,
                            1,
                            "201",
                            $det['id'],
                            $ptto['seccionPresu'],
                            1,
                            $ptto['meta'],
                        ];
                        $this->insert($sql,$arrData);

                        //Contabilidad Salario, otros pagos y parafiscales
                        $strConcepto = $det['nombre_tipo'];
                        $strTercero = $det['documento_entidad'];
                        if($det['tipo_pago'] == "PE" || $det['tipo_pago'] == "SE" || $det['tipo_pago'] == "FS" ){
                            $arrConceptos = getConceptoDet($det['cod_para'],2,$det['ptto_para'],$ptto['centroCosto'],"","",false,"debito");
                            $arrConceptos[0]['debito'] = "S";
                            $arrConceptos[0]['cuenta'] = $arrConceptos[0]['asociado_a'];
                            $arrConceptos[0]['credito'] = "N";

                            $arrConceptos[1] = ["debito"=>"N","credito"=>"S","cuenta"=>$this->strCuentaContable];
                        }else{
                            $arrConcepto = getConceptoDet($det['cod_para'], 2, $det['ptto_para'], $ptto['centroCosto'],"")[0];
                            
                            $arrDebito = $arrConcepto;
                            $arrDebito['cuenta'] = $arrDebito['asociado_a'];
                            $arrConceptos[0] = $arrDebito;
                            $arrConceptos[1] = ["debito"=>"N","credito"=>"S","cuenta"=>$this->strCuentaContable];
                        }
                        setComprobanteDet($arrCont['concepto'],$ptto['centroCosto'],$tipoComprobante,$this->intIdEgreso,$valor,$strTercero,$strConcepto,$this->intVigencia,2,$arrCont['tipo'],1,$arrConceptos);
                    }
                }

            }
            return $this->intIdEgreso;
        }

        public function selectBuscar($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strBuscar,$intTipoEgreso,$strTercero,$strCodigo,$strEstado){
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->intPaginas = $intPaginas;
            $this->intPaginaNow = $intPaginaNow;
            $this->strBuscar = $strBuscar;
            $this->strTercero = $strTercero;
            $this->intConsecutivo = $strCodigo;
            $this->strEstado = $strEstado;
            $limit ="";
            $strTipoEgreso ="";
            $this->intInicio = ($this->intPaginaNow-1)*$this->intPaginas;
            if($this->intPaginas != 0){
                $limit = " LIMIT $this->intInicio,$this->intPaginas";
            }
            if($intTipoEgreso == 1){
                $strTipoEgreso = " AND det.tipo NOT IN ('SR','SE','PR','PE','FS','F','DS','RE')";
            }
            if($intTipoEgreso == 2){
                $strTipoEgreso = " AND det.tipo IN ('SR','SE','PR','PE','FS','F')";
            }
            if($intTipoEgreso == 3){
                $strTipoEgreso = " AND det.tipo ='DS'";
            }
            if($this->strBuscar != ""){
                $this->strBuscar = " AND cab.id_orden = $this->strBuscar";
            }
            if ($this->intConsecutivo != ""){
                $this->intConsecutivo = " AND cab.id_egreso = '$this->intConsecutivo'";
            }
            if ($this->strTercero != ""){
                $this->strTercero = " AND cab.tercero = '$this->strTercero'";
            }

            $sql = "SELECT cab.*,DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha FROM tesoegresosnomina cab
            INNER JOIN tesoegresosnomina_det det ON cab.id_egreso = det.id_egreso
            LEFT JOIN terceros t ON t.cedulanit = cab.tercero
            WHERE cab.version = 1 AND cab.estado LIKE '$this->strEstado%' AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
            $this->strTercero $this->intConsecutivo $this->strBuscar $strTipoEgreso
            GROUP BY cab.id_egreso ORDER BY cab.id_egreso DESC $limit";

            $sqlTotal = "SELECT cab.*,DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha FROM tesoegresosnomina cab
            INNER JOIN tesoegresosnomina_det det ON cab.id_egreso = det.id_egreso
            WHERE cab.version = 1 AND cab.estado LIKE '$this->strEstado%' AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
            $this->strTercero $this->intConsecutivo $this->strBuscar $strTipoEgreso
            GROUP BY cab.id_egreso ORDER BY cab.id_egreso DESC";

            $request = $this->select_all($sql);
            $requestFull = $this->select_all($sqlTotal);
            $totalRecords = count($requestFull);
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);


            if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total; $i++) {
                    $request[$i]['nombre'] = getNombreTercero($request[$i]['tercero']);
                    $request[$i]['banco'] = getNombreBanco($request[$i]['cuentabanco']);
                    $request[$i]['total_format'] = formatNum($request[$i]['valortotal']);
                    $request[$i]['pago_format'] = formatNum($request[$i]['valorpago']);
                    $request[$i]['estado'] = getEstado($request[$i]['estado']);
                }
                for ($i=0; $i < $totalRecords; $i++) {
                    $requestFull[$i]['banco'] = getNombreBanco($requestFull[$i]['cuentabanco']);
                    $requestFull[$i]['nombre'] = getNombreTercero($requestFull[$i]['tercero']);
                    $requestFull[$i]['total_format'] = formatNum($requestFull[$i]['valortotal']);
                    $requestFull[$i]['pago_format'] = formatNum($requestFull[$i]['valorpago']);
                    $requestFull[$i]['estado'] = getEstado($requestFull[$i]['estado']);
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

        public function selectLiquidacion(int $intConsecutivo,int $intIdCdp,int $intTipo, int $intVigencia,$strTercero,$intTipoEgreso){
            $this->intConsecutivo = $intConsecutivo;
            $this->intIdCdp = $intIdCdp;
            $this->intVigencia = $intVigencia;
            $sql="SELECT cab.id_nom,cab.fecha,m.nombre as mes,m.id as id_mes,
            cab.vigencia,cab.estado,eg.id_egreso
            FROM humnomina cab
            LEFT JOIN tesoegresosnomina eg ON eg.id_orden = cab.id_nom AND eg.estado = 'S'
            LEFT JOIN meses m ON cab.mes = m.id
            WHERE cab.id_nom = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                if($intTipo == 2){
                    $sql = "SELECT det.id_nom,
                    det.cedulanit as documento,
                    det.salbas as salario,
                    det.diaslab dias,
                    det.devendias as total,
                    det.ibc as valor_ibc,
                    det.valor_salud_empleado,
                    det.saludemp as valor_salud_empresa,
                    det.valor_pension_empleado,
                    det.pensionemp as valor_pension_empresa,
                    det.valor_fondo,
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
                    det.tercero_eps,
                    det.tercero_arl,
                    det.tercero_afp,
                    det.tercero_fondo,
                    det.meta
                    FROM humnomina_det det
                    LEFT JOIN ccpethumvariables vap ON det.tipopago = vap.codigo
                    WHERE det.id_nom = $this->intConsecutivo";
                    $arrDetalle = $this->select_all($sql);
                    $flag = true;
                }else{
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
                    det.tercero_eps,
                    det.tercero_arl,
                    det.tercero_afp,
                    det.tercero_fondo,
                    det.meta
                    FROM humnomina_det det
                    LEFT JOIN ccpethumvariables vap ON det.tipopago = vap.codigo
                    WHERE det.id_nom = $this->intConsecutivo AND det.cedulanit = '$strTercero'";
                    $arrDetalle = $this->select_all($sql);
                    if($intTipoEgreso == 3 && empty($arrDetalle)){
                        $sql = "SELECT det.id_nom,
                        det.cedulanit as documento,
                        det.salbas as salario,
                        det.diaslab dias,
                        det.devendias as total,
                        det.ibc as valor_ibc,
                        det.valor_salud_empleado,
                        det.saludemp as valor_salud_empresa,
                        det.valor_pension_empleado,
                        det.pensionemp as valor_pension_empresa,
                        det.valor_fondo,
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
                        det.tercero_eps,
                        det.tercero_arl,
                        det.tercero_afp,
                        det.tercero_fondo,
                        det.meta
                        FROM humnomina_det det
                        LEFT JOIN ccpethumvariables vap ON det.tipopago = vap.codigo
                        WHERE det.id_nom = $this->intConsecutivo";
                        $arrDetalle = $this->select_all($sql);
                    }
                    $flag = false;
                }

                $total = count($arrDetalle);
                $arrCdpDet = $this->selectNominaCdpDet($flag,$strTercero);
                for ($i=0; $i < $total ; $i++) {
                    $det = $arrDetalle[$i];
                    $cdpDet = array_values(array_filter($arrCdpDet,function($e) use($det){
                        return $det['id'] == $e['codFuncionario'];
                    }));

                    if(!empty($arrCdpDet)){
                        $det['presupuesto'] = $cdpDet;
                    }

                    $det['nombre'] = getNombreTercero($det['documento']);
                    $det['nombre_eps'] = getNombreTercero($det['tercero_eps']);
                    $det['nombre_arl'] = getNombreTercero($det['tercero_arl']);
                    $det['nombre_afp'] = getNombreTercero($det['tercero_afp']);
                    $det['nombre_fondo'] = getNombreTercero($det['tercero_fondo']);
                    $det['descuentos'] = [];
                    
                    if(strpos($det['descripcion'],"VACACIONES - SUELDO PERSONAL DE NOMINA") === false
                    && strpos($det['descripcion'],"INCAPACIDADES - SUELDO PERSONAL DE NOMINA") === false){
                        $det['descuentos'] = $this->selectNominaDescuentos($this->intConsecutivo,$det['id'],$det['tipo_pago']);
                    }

                    $arrDetalle[$i] = $det;
                }
                $request['detalle'] = $arrDetalle;
            }
            return $request;
        }

        public function selectNominaCdpDet($flag,$strTercero){
            $strTercero = !$flag ? "AND aux.documento = '$strTercero'" : ""; 
            $sql = "SELECT aux.*, ptto.porcentaje 
            FROM ccpetcdp_proyecto_aux aux
            LEFT JOIN hum_contratos_ptto_pagos ptto 
            ON ptto.contrato_id = aux.codFuncionario AND estado = 'S'
            AND aux.seccionPresu = ptto.seccion AND ptto.centro = aux.centroCosto 
            WHERE consvigencia = $this->intIdCdp AND vigencia = $this->intVigencia $strTercero
            GROUP BY aux.tipoPago,aux.documento,aux.seccionPresu,aux.centroCosto,
            aux.cuentaPresu,aux.proyecto,aux.programatico,aux.fuente,aux.tipoGasto,aux.meta";
            $request = $this->select_all($sql);
            return $request;
        }

        public function selectNominaDescuentos(int $intConsecutivo,int $intContrato,string $strTipoPago){
            $this->intConsecutivo = $intConsecutivo;
            
            $sql = "SELECT det.*,ret.modo_pago FROM humnomina_det_desc det
            INNER JOIN humretenempleados ret ON ret.id = det.id_descuento
            WHERE det.id_nom = $this->intConsecutivo AND det.tipo_pago = '$strTipoPago' 
            AND det.contrato_id = $intContrato AND det.tipo_descuento = 'DE' AND det.estado = 'S'";
            $request = $this->select_all($sql);
            foreach ($request as &$data) {
                $data['detalle'] = $this->selectCuentaDescuento($data['tipo_retencion'],$data['modo_pago']);
            }
            return $request;
        }

        public function selectCuentaDescuento($codigo,$medio="CSF"){
            if($medio =="CSF"){
                $sql = "SELECT DISTINCT T1.nombre,T1.beneficiario,T2.cuenta
                    FROM humvariablesretenciones AS T1
                    INNER JOIN humvariablesretenciones_det AS T2 ON T1.codigo = T2.codigo
                    WHERE T1.codigo = '$codigo' AND T2.credito = 'S' ORDER BY T2.fechainicial LIMIT 1";
                $request = $this->select($sql);
            }else{
                $sql = "SELECT nombre,cuentacontable as cuenta FROM tesomediodepagossf WHERE id = '$codigo'";
				$request = $this->select($sql);
				$request['beneficiario'] = configBasica()['nit'];
            }
            return $request;
        }

        public function selectCuentaRetencion($codigo){
            $sql = "SELECT T2.conceptoingreso as codigo, T1.nombre FROM tesoretenciones T1, tesoretenciones_det T2
            WHERE T1.id = T2.codigo AND T1.id = '$codigo'";
            $request = $this->select($sql);
            return $request;
        }

        public function validarEgresos($intTipoEgreso,$strTercero,$intIdOrden,$strEntidad =""){
            $this->strTercero = $strTercero;
            $this->intIdOrden = $intIdOrden;
            $strTipoEgreso ="";
            if($intTipoEgreso == 1){
                $strTipoEgreso = " AND det.tipo NOT IN ('SR','SE','PR','PE','FS','F','DS','RE')";
            }
            if($intTipoEgreso == 2){
                $strTipoEgreso = " AND det.tipo IN ('SR','SE','PR','PE','FS','F','RE')";
            }
            if($intTipoEgreso == 3){
                $strTipoEgreso = " AND det.tipo ='DS' AND det.tercero = '$strEntidad'";
            }
            $sql = "SELECT det.*
            FROM tesoegresosnomina_det det
            INNER JOIN tesoegresosnomina cab ON cab.id_egreso = det.id_egreso
            WHERE cab.estado != 'N' AND det.estado != 'N' AND det.ntercero_det = '$this->strTercero' AND det.id_orden = $this->intIdOrden $strTipoEgreso";
            $request = $this->select_all($sql);
            return empty($request) ? false : true;
        }

        public function selectDatos(int $intConsecutivo,$intTipoEgreso=""){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM tesoegresosnomina WHERE id_egreso = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sqlDet="SELECT * FROM tesoegresosnomina_det WHERE id_egreso = $this->intConsecutivo";
                $arrDetalle = $this->select_all($sqlDet);
                $request['nombre_banco'] = getNombreBanco($request['cuentabanco']);
                $request['nombre_tercero'] = getNombreTercero($request['tercero']);
                foreach ($arrDetalle as &$data) {
                    $data['nombre_tercero'] = getNombreTercero($data['tercero']);
                    $data['nombre_tercero_det'] = getNombreTercero($data['ntercero_det']);
                    if($intTipoEgreso == 1){
                        $data['nombre_tipo'] = $this->select("SELECT nombre FROM ccpethumvariables WHERE codigo = '$data[tipo]'")['nombre'];
                    }else if($intTipoEgreso == 2){
                        if($data['tipo'] =="SE" ){$data['nombre_tipo'] = "SALUD EMPLEADO";}
                        if($data['tipo'] =="SR" ){$data['nombre_tipo'] = "SALUD EMPRESA";}
                        if($data['tipo'] =="PE" ){$data['nombre_tipo'] = "PENSION EMPLEADO";}
                        if($data['tipo'] =="PR" ){$data['nombre_tipo'] = "PENSION EMPRESA";}
                        if($data['tipo'] =="FS" ){$data['nombre_tipo'] = "FONDO DE SOLIDARIDAD";}
                        if($data['tipo'] =="F" ){$data['nombre_tipo'] = "PARAFISCALES";}
                    }else if($intTipoEgreso == 3){
                        $data['nombre_tipo'] = "DESCUENTOS";
                    }
                }
                $request['detalle'] = $arrDetalle;
            }
            return $request;
        }

        public function selectId(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM tesoegresosnomina WHERE id_egreso = $this->intConsecutivo";
            $request = $this->select($sql);
            return $request;
        }

        public function updateAnular(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $request = $this->update("UPDATE tesoegresosnomina SET estado=? WHERE id_egreso='{$this->intConsecutivo}'",['N']);
            $request = $this->update("UPDATE tesoegresosnomina_det SET estado=? WHERE id_egreso='{$this->intConsecutivo}'",['N']);
            $request = $this->update("UPDATE comprobante_cab SET estado = ? WHERE tipo_comp = '17' AND numerotipo = $this->intConsecutivo",[0]);
            $request = $this->delete("DELETE FROM comprobante_det WHERE  tipo_comp = '17' AND numerotipo = $this->intConsecutivo");

            //Dejo habilitado nuevamente los descuentos y sus cuotas que ya estaban como pagos.
            $sql = "SELECT * FROM tesoegresosnomina_det WHERE id_egreso = $this->intConsecutivo AND tipo = 'DS'";
            $arrDet = $this->select_all($sql);
            if(!empty($arrDet)){
                foreach ($arrDet as $det) {
                    $sqlUpdateDesc = "UPDATE humretenempleados_det SET estado =? WHERE cab_id = $det[ndes] AND mes='$det[mes]'";
                    $sqlUpdateDescNom = "UPDATE humnomina_det_desc SET estado =? WHERE id_descuento = $det[ndes]";
                    $this->update($sqlUpdateDesc,['S']);
                    $this->update($sqlUpdateDescNom,['S']);
                }
            }
            insertAuditoria("teso_auditoria","teso_funciones_id",16,"Anular",$this->intConsecutivo,"Egreso nomina","teso_funciones");
            return $request;
        }

        public function selectConsecutivos(int $intTipoEgreso){
            $strTipoEgreso ="";
            if($intTipoEgreso == 1){
                $strTipoEgreso = " WHERE det.tipo NOT IN ('SR','SE','PR','PE','FS','F','DS','RE')";
            }else if($intTipoEgreso == 2){
                $strTipoEgreso = " WHERE det.tipo IN ('SR','SE','PR','PE','FS','F')";
            }else if($intTipoEgreso == 3){
                $strTipoEgreso = " WHERE det.tipo ='DS'";
            }
            $sql="SELECT cab.id_egreso as id
            FROM tesoegresosnomina cab
            INNER JOIN tesoegresosnomina_det det ON cab.id_egreso = det.id_egreso
            $strTipoEgreso
            GROUP BY cab.id_egreso ORDER BY cab.id_egreso";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>
