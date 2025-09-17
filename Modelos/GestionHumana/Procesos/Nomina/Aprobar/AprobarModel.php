<?php
    class AprobarModel extends Mysql{
        private $intConsecutivo;
        private $intVigencia;
        private $strFecha;
        private $strFechaInicial;
        private $strFechaFinal;
        private $strCodigo;
        private $strLiquidacion;
        private $strDescripcion;
        private $intMovimiento;
        private $intTipoComp;
        private $intIdComp;
        private $intValor;

        function __construct(){
            parent::__construct();
            $this->intVigencia = date_create(date("Y-m-d"))->format('Y');
        }
        public function selectAprobados(){
            $sql = "SELECT id_nom as nomina,id_aprob as id FROM humnomina_aprobado  WHERE estado = 'S' AND tipo_mov = '201' AND vigencia = $this->intVigencia";
            $request = $this->select_all($sql);
            $total = count($request);
            $arrData = [];
            for ($i=0; $i < $total ; $i++) {
                $data = $request[$i];
                $sql = "SELECT * FROM tesoegresosnomina WHERE id_orden = {$data['nomina']}";
                $req = $this->select_all($sql);
                if(empty($req)){array_push($arrData,$data);}
            }
            return $arrData;
        }
        public function selectLiquidaciones(){
            $sql = "SELECT
            cdprp.nomina,
            cdprp.cdp,
            cdprp.rp,
            cdprp.solicitud,
            sol.total as total_solicitud,
            cdp.valor as total_cdp,
            rp.valor as total_rp,
            hum.descripcion,
            hum.mes,
            cdprp.vigencia
            FROM hum_nom_cdp_rp cdprp
            INNER JOIN humnomina hum ON cdprp.nomina = hum.id_nom
            INNER JOIN ccpetcdp cdp ON cdprp.cdp = cdp.consvigencia AND cdprp.vigencia = cdp.vigencia AND cdp.tipo_mov = '201'
            INNER JOIN ccpetrp rp ON cdprp.rp = rp.consvigencia AND cdprp.vigencia = rp.vigencia AND rp.tipo_mov = '201'
            INNER JOIN ccpet_solicitudnomina_cdp_cab sol ON cdprp.solicitud = sol.consecutivo AND cdprp.vigencia = sol.vigencia
            WHERE cdprp.estado = 'S' AND sol.estado = 'S' AND hum.estado = 'S' AND cdprp.vigencia = $this->intVigencia";
            $request = $this->select_all($sql);
            $total = count($request);
            $arrData = [];
            if($total > 0){
                for ($i=0; $i < $total ; $i++) {
                    $sql = "SELECT * FROM humnomina_aprobado WHERE id_nom = {$request[$i]['nomina']} AND estado = 'S'";
                    $req = $this->select($sql);
                    $data = $request[$i];
                    if(empty($req)){
                        $data['format_solicitud'] = formatNum($data['total_solicitud']);
                        $data['format_cdp'] = formatNum($data['total_cdp']);
                        $data['format_rp'] = formatNum($data['total_rp']);
                        array_push($arrData,$data);
                    }
                }
            }
            return $arrData;
        }
        public function selectNominaDetalle(int $strLiquidacion){
            $this->strLiquidacion = $strLiquidacion;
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
                    det.tipo_contrato,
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
                    CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                    THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                    ELSE t.razonsocial END AS nombre
                    FROM humnomina_det det
                    LEFT JOIN ccpethumvariables vap ON det.tipopago = vap.codigo
                    LEFT JOIN terceros t ON det.cedulanit = t.cedulanit
                    WHERE det.id_nom = $this->strLiquidacion";
            $request = $this->select_all($sql);
            $total = count($request);
            if($total){
                $arrDescuentos = $this->selectNominaDescuentos($this->strLiquidacion);
                for ($i=0; $i < $total ; $i++) {
                    $det = $request[$i];
                    $sector = substr($det['indicador_producto'],0,2);
                    $contrato = getContratoLaboral($det['documento']);
                    $descuentos = array_values(array_filter($arrDescuentos,function($e) use($det){
                        return $det['id'] == $e['contrato_id'] && $det['tipo_pago'] == $e['tipo_pago'];
                    }));
                    if(!empty($descuentos)){
                        $request[$i]['descuentos'] = $descuentos;
                    }
                    $request[$i]['sector'] = $sector;
                    $request[$i]['fecha_ingreso'] = $contrato['fecha_ingreso'];
                }
            }
            return $request;
        }
        public function selectNominaDescuentos(int $strLiquidacion){
            $this->strLiquidacion = $strLiquidacion;
            $sql = "SELECT * FROM humnomina_det_desc WHERE id_nom = $this->strLiquidacion";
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
        public function insertData(array $arrTercero,array $arrLiquidacion,string $strFecha, int $intMovimiento){
            $this->strFecha = $strFecha;
            $this->intMovimiento = $intMovimiento;
            $sql = "SELECT * FROM humnomina_aprobado
            WHERE estado = 'S' AND tipo_mov = '201' AND id_nom ={$arrLiquidacion['nomina']}";
            $request = $this->select_all($sql);
            $return = "";
            if(empty($request)){
                $sql = "INSERT INTO humnomina_aprobado (id_nom,fecha,id_rp,estado,tipo_mov,id_cdp,tercero,vigencia,id_solicitud,descripcion)
                VALUES (?,?,?,?,?,?,?,?,?,?)";
                $arrData = [
                    $arrLiquidacion['nomina'],
                    $this->strFecha,
                    $arrLiquidacion['rp'],
                    "S",
                    $this->intMovimiento,
                    $arrLiquidacion['cdp'],
                    $arrTercero['codigo'],
                    $arrLiquidacion['vigencia'],
                    $arrLiquidacion['solicitud'],
                    $arrLiquidacion['descripcion']
                ];
                $this->update("UPDATE humnomina SET estado =? WHERE id_nom = '{$arrLiquidacion['nomina']}'",['P']);
                $request = $this->insert($sql,$arrData);
                $return = $request;
            }else{
                $return = "existe";
            }
            return $return;
        }
        public function insertComprobanteCab(int $strLiquidacion,string $strDescripcion,string $strFecha,int $intTipoComp,$intValor = 0){
            $this->strLiquidacion = $strLiquidacion;
            $this->strDescripcion = $strDescripcion;
            $this->strFecha = $strFecha;
            $this->intTipoComp = $intTipoComp;
            $this->intValor = $intValor;
			$sql="INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $data = array($this->strLiquidacion, $this->intTipoComp, $this->strFecha, $this->strDescripcion, 0, 0, 0, 0, 1);
            $request = $this->insert($sql,$data);
            return $request;
        }
        public function insertComprobanteDet(int $strLiquidacion,array $arrData){
            $arrVariablesPara = $this->selectVariablesPara();
            $arrCuentasSectores =$this->selectCuentasSectores();
            $this->strLiquidacion = $strLiquidacion;
            foreach ($arrData as $det) {
                //Cuenta sector
                if($det['sector'] !=""){
                    $det['sector'] = array_values(array_filter($arrCuentasSectores,function($e) use($det){
                        return $det['sector'] == $e['id_sector'];
                    }))[0]['id_cuenta'];
                }
                //Parafiscales
                if(isset($det['cod_para'])){
                    $arrDetCredito = array_values(array_filter($arrVariablesPara,function($e)use($det){return $e['codigo'] == $det['cod_para'];}))[0];
                    $codCredito = ($det['tipo'] =="IN" ? $arrDetCredito['inversion'] : $det['tipo'] =="F") ? $arrDetCredito['funcionamiento'] : $arrDetCredito['comercial'];
                    if(isset($det['tipo_para'])){
                        $arrConcepto[0] = getConceptoDet($det['cod_pago'],2,$det['tipo'],$det['centro_costo'],"")[0];
                        $arrConcepto[1] = array_values(array_filter(
                            getConceptoDet($codCredito,2,$det['tipo'],$det['centro_costo'])
                        ,function($e){return $e['credito'] == "S";}))[0];
                        $arrConcepto[0]['cuenta'] = $arrConcepto[0]['asociado_a'];
                    }else{
                        $arrConcepto = getConceptoDet($codCredito, 2, $det['tipo'], $det['centro_costo'],"",$det['sector'])[0];
                        $arrDebito = $arrCredito = $arrConcepto;
                        $arrCredito['cuenta'] = $arrDebito['asociado_a'];
                        $arrCredito['debito'] = "N";
                        $arrCredito['credito'] = "S";
                        $arrConcepto = [$arrDebito,$arrCredito];
                    }
                }
                //Descuentos
                if(isset($det['tipo_descuento'])){

                    if($det['tipo_descuento']=="DE"){
                        $debito = array_values(array_filter(
                            getConceptoDet($det['cod_pago'],2,$det['tipo'],$det['centro_costo'])
                        ,function($e){
                            return $e['credito'] == "S";
                        }))[0];
                        $debito['debito'] = "S";
                        $debito['credito'] ="N";
                        $arrConcepto[0] = $debito;
                        $arrConcepto[1]['credito'] = "S";
                        $arrConcepto[1]['cuenta'] = $det['cuenta'];
                    }else{
                        $arrConcepto[0] = getConceptoDet($det['cod_pago'],2,$det['tipo'],$det['centro_costo'])[0];
                        $arrConcepto[0]['cuenta'] = $arrConcepto[0]['asociado_a'];
                        $arrConcepto[1] = array_values(array_filter(
                            getConceptoDet($det['tipo_retencion'],4,"RI",$det['centro_costo'])
                        ,function($e){
                            return $e['credito'] == "S";
                        }))[0];
                    }
                }
                //Pagos
                if(!isset($det['cod_para']) && !isset($det['tipo_descuento'])){
                    $arrConcepto = getConceptoDet($det['cod_pago'],2,$det['tipo'],$det['centro_costo'],"",$det['sector'])[0];
                    $arrDebito = $arrCredito = $arrConcepto;
                    $arrCredito['cuenta'] = $arrDebito['asociado_a'];
                    $arrCredito['debito'] = "N";
                    $arrCredito['credito'] = "S";
                    $arrConcepto = [$arrDebito,$arrCredito];
                }
                foreach($arrConcepto as $concepto){
                    if (!is_array($concepto) || !isset($concepto['cuenta'], $concepto['debito'], $concepto['credito'])) {
                        continue;
                    }
                    $sql="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?)";
                    $data = [
                        "4 ".$this->strLiquidacion,
                        $concepto['cuenta'],
                        (isset($concepto['credito']) && $concepto['credito'] == "S" && isset($det['entidad'])) ? $det['entidad'] : $det['documento'],
                        $det['centro_costo'] ?? null,
                        $det['detalle'] ?? '',
                        (isset($concepto['debito']) && $concepto['debito'] == "S") ? $det['total'] : 0,
                        (isset($concepto['credito']) && $concepto['credito'] == "S") ? $det['total'] : 0,
                        1,
                        $this->intVigencia,
                        4,
                        $this->strLiquidacion,
                    ];
                    $this->insert($sql,$data);
                }
            }
        }
        public function insertReversar(string $strDescripcion,int $strLiquidacion,string $strFecha, int $intAprobado){
            $this->strFecha = $strFecha;
            $this->strDescripcion = $strDescripcion;
            $this->strLiquidacion = $strLiquidacion;
            $sql = "SELECT * FROM tesoegresosnomina WHERE id_orden = $this->strLiquidacion";
            $request = $this->select($sql);
            $return ="";
            if(empty($request)){
                $sql  = "SELECT * FROM humnomina_aprobado WHERE tipo_mov = '201' AND estado = 'R' AND id_aprob = $intAprobado";
                $request = $this->select($sql);
                if(empty($request)){
                    $sql  = "SELECT * FROM humnomina_aprobado WHERE tipo_mov = '201' AND estado = 'S' AND id_nom=$this->strLiquidacion";
                    $request = $this->select($sql);
                    $arrAprob = $request;
                    $this->intConsecutivo = $arrAprob['id_aprob'];
                    $sql = "SELECT det.id_comp,
                    det.cuenta,
                    det.tercero,
                    det.centrocosto,
                    det.detalle,
                    det.valdebito,
                    det.valcredito,
                    det.vigencia,
                    det.tipo_comp,
                    det.numerotipo
                    FROM comprobante_cab cab
                    INNER JOIN comprobante_det det ON cab.numerotipo = det.numerotipo AND cab.tipo_comp = det.tipo_comp
                    WHERE cab.estado = 1 AND det.estado = 1 AND cab.numerotipo = $this->strLiquidacion AND cab.tipo_comp = 4";
                    $arrCompDet = $this->select_all($sql);
                    $this->intIdComp = $this->insertComprobanteCab($this->strLiquidacion,$this->strDescripcion,$this->strFecha,2004);
                    if($this->intIdComp > 0){
                        $sql ="UPDATE humnomina_aprobado SET estado = ? WHERE id_aprob = $this->intConsecutivo";
                        $request = $this->update($sql,['R']);
                        if($request > 0){
                            $this->update("UPDATE humnomina SET estado =? WHERE id_nom = $this->strLiquidacion",['S']);
                            $sql = "INSERT INTO humnomina_aprobado (id_aprob,id_nom,fecha,id_rp,estado,tipo_mov,id_cdp,tercero,vigencia,id_solicitud,descripcion)
                            VALUES (?,?,?,?,?,?,?,?,?,?,?)";
                            $arrData = [
                                $this->intConsecutivo,
                                $this->strLiquidacion,
                                $this->strFecha,
                                $arrAprob['id_rp'],
                                "R",
                                "401",
                                $arrAprob['id_cdp'],
                                $arrAprob['tercero'],
                                $arrAprob['vigencia'],
                                $arrAprob['id_solicitud'],
                                $this->strDescripcion
                            ];
                            $request = $this->insert($sql,$arrData);
                            if($request > 0){
                                foreach ($arrCompDet as $comp) {
                                    $sql="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo)
                                    VALUES (?,?,?,?,?,?,?,?,?,?,?)";
                                    $data = [
                                        "200".$comp['id_comp'],
                                        $comp['cuenta'],
                                        $comp['tercero'],
                                        $comp['centrocosto'],
                                        $comp['detalle'],
                                        $comp['valcredito'],
                                        $comp['valdebito'],
                                        1,
                                        $this->intVigencia,
                                        "2004",
                                        $this->strLiquidacion,
                                    ];
                                    $req = $this->insert($sql,$data);
                                    if($req == 0){$return = "comp_det"; break;}
                                }
                                $return = $this->intConsecutivo;
                            }else{
                                $return = "aprob_rev";
                            }
                        }else{
                            $return = "aprob";
                        }
                    }else{
                        $return = "comp";
                    }
                }else{
                    $return = "existe";
                }
            }else{
                $return = "egreso";
            }
            return $return;
        }
        public function updateStatus(int $intConsecutivo, int $strLiquidacion){
            $this->intConsecutivo = $intConsecutivo;
            $this->strLiquidacion = $strLiquidacion;
            //$sql = "SELECT * FROM comprobante_cab WHERE tipo_comp = '4' AND numerotipo = $intCodigo";
            $sql = "SELECT * FROM tesoegresosnomina WHERE id_orden = $this->strLiquidacion";
            $request = $this->select($sql);
            $return = "";
            if(empty($request)){
                $sql = "UPDATE humnomina_aprobado SET estado = ? WHERE id_aprob = $this->intConsecutivo";
                $this->update("UPDATE comprobante_cab SET estado = ? WHERE tipo_comp = '4' AND numerotipo = $this->strLiquidacion",[0]);
                $this->delete("DELETE FROM comprobante_det  WHERE tipo_comp = '4' AND numerotipo = $this->strLiquidacion");
                $this->update("UPDATE humnomina SET estado =? WHERE id_nom = $this->strLiquidacion",['S']);
                $request = $this->update($sql,['N']);
                $return = $request;
            }else{
                $return = "existe";
            }
            return $return;
        }
        public function selectEdit(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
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
            WHERE cab.id_aprob = $this->intConsecutivo AND cab.tipo_mov = '201'";
            $request = $this->select($sql);
            if(!empty($request)){
                $sqlComp = "SELECT * FROM tesoegresosnomina WHERE id_orden = {$request['nomina']}";
                $comp = $this->select($sqlComp);
                $request['comprobante'] = empty($comp) ? 0 : 1;
                $request['format_solicitud'] = formatNum($request['total_solicitud']);
                $request['format_cdp'] = formatNum($request['total_cdp']);
                $request['format_rp'] = formatNum($request['total_rp']);
                $request['reversado'] = $this->select("SELECT * FROM humnomina_aprobado WHERE id_aprob = $this->intConsecutivo AND tipo_mov = '401'");
            }
            return $request;
        }
        public function selectSearch(string $strFechaInicial,string $strFechaFinal,string $strCodigo,string $strLiquidacion){
            $this->strCodigo = $strCodigo;
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strLiquidacion = $strLiquidacion;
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
            WHERE cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal' AND cab.id_nom LIKE '$this->strLiquidacion%'
            AND cab.id_aprob LIKE '$this->strCodigo%' AND cab.tipo_mov = '201' ORDER BY cab.id_aprob DESC ";
            $request = $this->select_all($sql);
            $total = count($request);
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
            return $request;
        }
        public function selectParametrosNomina(){
            $sql = "SELECT * FROM humparametrosliquida";
            $request = $this->select($sql);
            return $request;
        }
        public function selectVariablesGenerales(){
            $sql = "SELECT * FROM admfiscales WHERE vigencia = YEAR(NOW())";
            $request = $this->select($sql);
            return $request;
        }
        public function selectVariablesPago(){
            $sql = "SELECT * FROM ccpethumvariables WHERE estado = 'S'";
            $request = $this->select_all($sql);
            if(!empty($request)){
                foreach ($request as &$det) {
                    $sql = "SELECT codigo2 as provision FROM ccpethumvariables_pro WHERE codigo1 = '$det[codigo]'";
                    $det['provisiones'] = array_values(array_column($this->select_all($sql),"provision"));
                    $det['nombre'] = ucfirst(strtolower($det['nombre']));
                }
            }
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
        public function orderData(array $detalle,string $strMes){
            $total = count($detalle);
            $arrCuentas = [];
            if($total > 0){
                $arrGenerales = $this->selectVariablesGenerales();
                $arrVariablesPago = $this->selectVariablesPago();
                $arrParametros = $this->selectParametrosNomina();
                $arrVariablesPara = $this->selectVariablesPara();
                $arrConfigBasica = configBasica();
                $arrSueldo = array_values(array_filter($arrVariablesPago,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['sueldo'];}))[0];
                $arrSueldoAprendiz = array_values(array_filter($arrVariablesPago,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['aprendiz_sena'];}))[0];
                $arrTransporte = array_values(array_filter($arrVariablesPago,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['aux_transporte'];}))[0];
                $arrAlimento = array_values(array_filter($arrVariablesPago,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['sub_alimentacion'];}))[0];
                $arrPensionEmpresa = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['pension_empleador'] && $e['sector']=="privado";}))[0];
                $arrPensionEmpleado = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['pension_empleado'];}))[0];
                $arrSaludEmpresa = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['salud_empleador'];}))[0];
                $arrSaludEmpleado = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['salud_empleado'];}))[0];
                $arrCcf = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['cajacompensacion'];}))[0];
                $arrArl = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['arp'];}))[0];
                $arrIcbf = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['icbf'];}))[0];
                $arrSena = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['sena'];}))[0];
                $arrEsap = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['esap'];}))[0];
                $arrInst = array_values(array_filter($arrVariablesPara,function($e) use($arrParametros){return $e['codigo'] == $arrParametros['iti'];}))[0];
                for ($i=0; $i < $total ; $i++) {
                    $det = $detalle[$i];
                    $arrProvisiones = array_values(array_filter($arrVariablesPago,function($e) use($det){return $e['codigo'] == $det['tipo_pago'];}))[0]['provisiones'];
                    if($det['ptto_salario'] == "I"){
                        $det['ptto_salario'] = "IN";
                        $det['cod_pago'] = $det['inversion'];
                    }else if($det['ptto_salario'] == "G"){
                        $det['ptto_salario'] = "GP";
                        $det['cod_pago'] = $det['comercial'];
                    }else{
                        $det['cod_pago'] = $det['funcionamiento'];
                    }
                    if($det['ptto_para'] == "I"){
                        $det['ptto_para'] = "IN";
                        $det['cod_pago'] = $det['inversion'];
                    }else if($det['ptto_para'] == "G"){
                        $det['ptto_para'] = "GP";
                        $det['cod_pago'] = $det['comercial'];
                    }else{
                        $det['cod_pago'] = $det['funcionamiento'];
                    }
                    if($det['ptto_pago'] == "I"){
                        $det['ptto_pago'] = "IN";
                        $det['cod_pago'] = $det['inversion'];
                    }else if($det['ptto_pago'] == "G"){
                        $det['ptto_pago'] = "GP";
                        $det['cod_pago'] = $det['comercial'];
                    }else{
                        $det['cod_pago'] = $det['funcionamiento'];
                    }

                    /********************************Salarios y otros pagos*********************************** */
                    //Salarios
                    if($det['total'] > 0 && $det['tipo_pago'] == "01"){
                         if($det['tipo_contrato'] == 4){
                            $tipo = ($det['ptto_para'] =="IN" ? $arrSueldoAprendiz['inversion'] : $det['ptto_para'] =="F") ? $arrSueldoAprendiz['funcionamiento'] : $arrSueldoAprendiz['gastoscomerc'];
                        }else{
                            $tipo = ($det['ptto_para'] =="IN" ? $arrSueldo['inversion'] : $det['ptto_para'] =="F") ? $arrSueldo['funcionamiento'] : $arrSueldo['gastoscomerc'];
                        }
                        $data = [
                            "centro_costo"=>$det['centro_costo'],
                            "documento"=>$det['documento'],
                            "total"=>$det['total'],
                            "tipo"=>$det['ptto_salario'],
                            "cod_pago"=>$tipo,
                            "detalle"=>$det['nombre_variable']." mes de ".$strMes,
                            "sector"=>$det['sector']
                        ];
                        array_push($arrCuentas,$data);
                        if(isset($det['descuentos'])){$arrCuentas = $this->setDescuentos($arrCuentas,$det['descuentos'],$data,$strMes,$arrConfigBasica);}
                    }
                    //Transporte
                    if($det['total'] > 0 && $det['tipo_pago'] == "05"){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrTransporte['inversion'] : $det['ptto_para'] =="F") ? $arrTransporte['funcionamiento'] : $arrTransporte['gastoscomerc'];
                        $data = [
                            "centro_costo"=>$det['centro_costo'],
                            "documento"=>$det['documento'],
                            "total"=>$det['total'],
                            "tipo"=>$det['ptto_salario'],
                            "cod_pago"=>$tipo,
                            "detalle"=>$det['nombre_variable']." mes de ".$strMes,
                            "sector"=>$det['sector']
                        ];
                        array_push($arrCuentas, $data);
                        if(isset($det['descuentos'])){$arrCuentas = $this->setDescuentos($arrCuentas,$det['descuentos'],$data,$strMes,$arrConfigBasica);}
                    }
                    //Alimentación
                    if($det['total'] > 0 && $det['tipo_pago'] == "04"){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrAlimento['inversion'] : $det['ptto_para'] =="F") ? $arrAlimento['funcionamiento'] : $arrAlimento['gastoscomerc'];
                        $data = [
                            "centro_costo"=>$det['centro_costo'],
                            "documento"=>$det['documento'],
                            "total"=>$det['total'],
                            "tipo"=>$det['ptto_salario'],
                            "cod_pago"=>$tipo,
                            "detalle"=>$det['nombre_variable']." mes de ".$strMes,
                            "sector"=>$det['sector']
                        ];
                        array_push($arrCuentas, $data);
                        if(isset($det['descuentos'])){$arrCuentas = $this->setDescuentos($arrCuentas,$det['descuentos'],$data,$strMes,$arrConfigBasica);}
                    }
                    //Otros pagos
                    if($det['total'] > 0 && $det['tipo_pago'] != "01" && $det['tipo_pago'] != "04" && $det['tipo_pago'] != "05"){
                        $resultado = 0;
                        if(!empty($arrProvisiones)){
                            $arrPagos = array_filter($detalle,function($e) use($det){return $e['documento'] == $det['documento'];});
                            $resultado = $this->getProvisiones($det['fecha_ingreso'],$det['tipo_pago'],$arrProvisiones,$arrPagos,$arrGenerales,$det['salario']);
                        }
                        $data = [
                            "centro_costo"=>$det['centro_costo'],
                            "documento"=>$det['documento'],
                            "total"=>$det['total'],
                            "tipo"=>$det['ptto_pago'],
                            "cod_pago"=>$det['cod_pago'],
                            "detalle"=>$det['nombre_variable']." mes de ".$strMes,
                            "provision"=>$resultado,
                            "sector"=>$det['sector']
                        ];
                        array_push($arrCuentas,$data);
                        if(isset($det['descuentos'])){$arrCuentas = $this->setDescuentos($arrCuentas,$det['descuentos'],$data,$strMes,$arrConfigBasica);}
                    }
                    /********************************Seguridad social*********************************** */
                    //Pension empresa
                    if($det['valor_pension_empresa'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrPensionEmpresa['inversion'] : $det['ptto_para'] =="F") ? $arrPensionEmpresa['funcionamiento'] : $arrPensionEmpresa['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['tercero_afp'],
                                "total"=>$det['valor_pension_empresa'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte pensión empleador mes de ".$strMes,
                                "cod_para"=>$tipo,
                                "sector"=>$det['sector']
                            ]
                        );
                    }
                    //Pension empleado
                    if($det['valor_pension_empleado'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrPensionEmpleado['inversion'] : $det['ptto_para'] =="F") ? $arrPensionEmpleado['funcionamiento'] : $arrPensionEmpleado['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_pension_empleado'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte pensión empleado mes de ".$strMes,
                                "cod_para"=>$tipo,
                                "tipo_para"=>"empleado",
                                "entidad"=>$det['tercero_afp'],
                            ]
                        );
                    }
                    //Salud empresa
                    if($det['valor_salud_empresa'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrSaludEmpresa['inversion'] : $det['ptto_para'] =="F") ? $arrSaludEmpresa['funcionamiento'] : $arrSaludEmpresa['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['tercero_eps'],
                                "total"=>$det['valor_salud_empresa'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte salud empleador mes de ".$strMes,
                                "cod_para"=>$tipo,
                                "sector"=>$det['sector']
                            ]
                        );
                    }
                    //Salud empleado
                    if($det['valor_salud_empleado'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrSaludEmpleado['inversion'] : $det['ptto_para'] =="F") ? $arrSaludEmpleado['funcionamiento'] : $arrSaludEmpleado['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['documento'],
                                "total"=>$det['valor_salud_empleado'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte salud empleado mes de ".$strMes,
                                "cod_para"=>$tipo,
                                "tipo_para"=>"empleado",
                                "entidad"=>$det['tercero_eps'],
                            ]
                        );
                    }
                    /********************************Parafiscales*********************************** */
                    //CCF
                    if($det['valor_aporte_ccf'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrCcf['inversion'] : $det['ptto_para'] =="F") ? $arrCcf['funcionamiento'] : $arrCcf['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$arrConfigBasica['cajac_doc'] !="0" && $arrConfigBasica['cajac_doc'] != "" ? $arrConfigBasica['cajac_doc'] : $det['documento'],
                                "total"=>$det['valor_aporte_ccf'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte caja compensación mes de ".$strMes,
                                "cod_para"=>$tipo,
                                "sector"=>$det['sector']
                            ]
                        );
                    }
                    //ARL
                    if($det['valor_arl'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrArl['inversion'] : $det['ptto_para'] =="F") ? $arrArl['funcionamiento'] : $arrArl['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$det['tercero_arl'],
                                "total"=>$det['valor_arl'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte ARL mes de ".$strMes,
                                "cod_para"=>$tipo,
                                "sector"=>$det['sector']
                            ]
                        );
                    }
                    //ICBF
                    if($det['valor_aporte_icbf'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrIcbf['inversion'] : $det['ptto_para'] =="F") ? $arrIcbf['funcionamiento'] : $arrIcbf['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$arrConfigBasica['icbf_doc'] !="0" && $arrConfigBasica['icbf_doc'] != "" ? $arrConfigBasica['icbf_doc'] : $det['documento'],
                                "total"=>$det['valor_aporte_icbf'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte ICBF mes de ".$strMes,
                                "cod_para"=>$tipo,
                                "sector"=>$det['sector']
                            ]
                        );
                    }
                    //SENA
                    if($det['valor_aporte_sena'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrSena['inversion'] : $det['ptto_para'] =="F") ? $arrSena['funcionamiento'] : $arrSena['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$arrConfigBasica['sena_doc'] !="0" && $arrConfigBasica['sena_doc'] != "" ? $arrConfigBasica['sena_doc'] : $det['documento'],
                                "total"=>$det['valor_aporte_sena'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte SENA mes de ".$strMes,
                                "cod_para"=>$tipo,
                                "sector"=>$det['sector']
                            ]
                        );
                    }
                    //ESAP
                    if($det['valor_aporte_esap'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrEsap['inversion'] : $det['ptto_para'] =="F") ? $arrEsap['funcionamiento'] : $arrEsap['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$arrConfigBasica['esap_cod'] != "0" && $arrConfigBasica['esap_cod'] != "" ? $arrConfigBasica['esap_cod'] : $det['documento'],
                                "total"=>$det['valor_aporte_esap'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte ESAP mes de ".$strMes,
                                "cod_para"=>$tipo,
                                "sector"=>$det['sector']
                            ]
                        );
                    }
                    //Institutos
                    if($det['valor_aporte_esap'] > 0){
                        $tipo = ($det['ptto_para'] =="IN" ? $arrInst['inversion'] : $det['ptto_para'] =="F") ? $arrInst['funcionamiento'] : $arrInst['gastoscomerc'];
                        array_push($arrCuentas,[
                                "centro_costo"=>$det['centro_costo'],
                                "documento"=>$arrConfigBasica['istec_doc'] != "0" && $arrConfigBasica['istec_doc'] != "" ? $arrConfigBasica['istec_doc'] :  $det['documento'],
                                "total"=>$det['valor_aporte_esap'],
                                "cod_pago"=>$det['cod_pago'],
                                "tipo"=>$det['ptto_para'],
                                "detalle"=>"Aporte institutos técnicos mes de ".$strMes,
                                "cod_para"=>$tipo,
                                "sector"=>$det['sector']
                            ]
                        );
                    }
                }
            }
            return $arrCuentas;
        }
        public function getProvisiones($fechaIngreso,$tipo,$provisiones,$pagos,$generales,$salario){
            $arrDoceava = ["06","07","15","16","02"];
            $transporte = $generales['transporte'];
            $alimentacion = $generales['alimentacion'];
            $data = []; 
            $base = 0;
            $resultado = 0;
            foreach ($provisiones as $pro) {
                $valor = array_values(array_filter($pagos,function($e)use($pro){return $e['tipo_pago'] == $pro;}))[0]['total'];
                if(in_array($pro,$arrDoceava)){
                    $valor = $valor/12;
                }
                $base +=$valor;
            }
            $base=$base+$salario+$transporte+$alimentacion;
            $base = round($base);
            //echo("$tipo = $base <br>");
            $vigencia = date("Y");
            $fechaIngreso = new DateTime($fechaIngreso);
            $fechaActual = new DateTime("now");
            $mesActual = date_format($fechaActual,"m");
            $mesesLaborados = $fechaActual->diff($fechaIngreso)->m;

            //Prima de servicios
            if($tipo=="06"){
                if($mesesLaborados >= 6){
                    $fechaInicial = new DateTime("$vigencia-07-01");
                    $fechaFinal = new DateTime("$vigencia-07-31");
                    if($mesActual > 7){
                        $diferencia = $fechaInicial->diff($fechaFinal)->days;
                    }else{
                        $diferencia = $fechaInicial->diff($fechaActual)->days;
                    }
                    $factor = (15/360)*$diferencia;
                    $resultado = ($base/30)*$factor;
                }
            }
            //Prima navidad y cesantías
            if($tipo == "27" || $tipo =="15"){
                $fechaInicial = new DateTime("$vigencia-01-01");
                if($mesesLaborados >=12){
                    $diferencia = $fechaInicial->diff($fechaActual)->days;
                }else{
                    $diferencia = $fechaIngreso->diff($fechaActual)->days;
                }
                $factor = (30/360)*$diferencia;
                $resultado = ($base/30)*$factor;
            }
            //Prima vacaciones y vacaciones
            if($tipo=="16" || $tipo=="40"){
                $fechaInicial = new DateTime("$vigencia-01-01");
                if($mesesLaborados >=12){
                    $diferencia = $fechaInicial->diff($fechaActual)->days;
                }else{
                    $diferencia = $fechaIngreso->diff($fechaActual)->days;
                }
                $factor = (15/360)*$diferencia;
                $resultado = ($base/30)*$factor;
            }
            $resultado = round($resultado);
            return $resultado;
        }
        public function setDescuentos($arrData,$arrDescuentos,$det,$strMes,$arrConfigBasica){
            foreach ($arrDescuentos as $desc) {
                $documento = $det['documento'];
                $cuenta="";
                $tipoRetencion = $desc['tipo_retencion'];
                if($desc['tipo_descuento'] =="DE"){
                    $arrCuenta = $this->selectCuentaDescuento($desc['tipo_retencion']);
                    $cuenta = $arrCuenta['cuenta'];
                    $documento = $arrCuenta['beneficiario'];
                }else{
                    $tipoRetencion = $this->selectCuentaRetencion($tipoRetencion);
                    $documento = $arrConfigBasica['nit'] != "" && $arrConfigBasica['nit'] !="0" ? $arrConfigBasica['nit'] : $det['documento'];
                }
                if($desc['valor'] > 0){
                    array_push($arrData,[
                            "centro_costo"=>$det['centro_costo'],
                            "documento"=>$det['documento'],
                            "total"=>$desc['valor'],
                            "tipo"=>$det['tipo'],
                            "cod_pago"=>$det['cod_pago'],
                            "detalle"=>$desc['descripcion']." mes de ".$strMes,
                            "sector"=>"",
                            "tipo_descuento"=>$desc['tipo_descuento'],
                            "tipo_retencion"=>$tipoRetencion,
                            "cuenta"=>$cuenta,
                            "entidad"=>$documento,
                        ]
                    );
                }
            }
            return $arrData;
        }
    }
?>
