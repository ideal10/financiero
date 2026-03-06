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
		private $intVigenciaV;
		private $arrData;
		private $strMes;

		function __construct(){
			parent::__construct();
			$this->intVigencia = date_create(date("Y-m-d"))->format('Y');
			$this->intTipoComp = 4;
		}

		public function selectNominaDetalle(int $strLiquidacion,$tipo="",$tercero=""){
			$tercero = $tipo == 1 ? " AND det.cedulanit = '$tercero'" : "";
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
					WHERE det.id_nom = $this->strLiquidacion $tercero";
			$request = $this->select_all($sql);
			$total = count($request);
			if($total){
				$arrDescuentos = $this->selectNominaDescuentos($this->strLiquidacion);
				for ($i=0; $i < $total ; $i++) {
					$det = $request[$i];
					$sector = substr($det['indicador_producto'],0,2);
					$contrato = getContratoLaboral($det['documento']);
					if($det['valor_descuento'] != 0 || $det['valor_retencion'] != 0){
						$descuentos = array_values(array_filter($arrDescuentos,function($e) use($det){
							return $det['id'] == $e['contrato_id'] && $det['tipo_pago'] == $e['tipo_pago'];
						}));
					} else {
						$descuentos = [];
					}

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
			$sql = "SELECT cab.* ,des.modo_pago
			FROM humnomina_det_desc cab
			LEFT JOIN humretenempleados des ON des.id = cab.id_descuento
			WHERE id_nom = $this->strLiquidacion";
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

		private function insertPlanilla(){
			$arrLiquidacion = $this->arrData['liquidacion'];
			$arrTercero = $this->arrData['tercero'];
			$rp = $arrLiquidacion['detalle_rp'][0]['rp'];
			$sql = "INSERT INTO humnomina_aprobado (id_nom,fecha,estado,tipo_mov,id_cdp,tercero,vigencia,id_solicitud,descripcion,id_rp)
			VALUES (?,?,?,?,?,?,?,?,?,?)";
			$values = [
				$arrLiquidacion['nomina'],
				$this->strFecha,
				"S",
				$this->intMovimiento,
				$arrLiquidacion['cdp'],
				$arrTercero['codigo'],
				$arrLiquidacion['vigencia'],
				$arrLiquidacion['solicitud'],
				$arrLiquidacion['descripcion'],
				$rp
			];
			$this->update("UPDATE humnomina SET estado =? WHERE id_nom = '{$arrLiquidacion['nomina']}'",['P']);
			$request = $this->insert($sql,$values);

			$descripcion = "CAUSACION ".$arrLiquidacion['nomina']." MES $this->strMes";
			$this->insertComprobanteCab($arrLiquidacion['nomina'],$descripcion,4);
			$detalle = $this->selectNominaDetalle($arrLiquidacion['nomina']);
			$detalle = $this->orderData($detalle,$this->strMes);
			$this->insertComprobanteDet($arrLiquidacion['nomina'],$detalle);

			return $request;
		}

		private function insertEmpleados(){
			$arrLiquidacion = $this->arrData['liquidacion'];
			$arrRps = $arrLiquidacion['detalle_rp'];
			$arrTercero = $this->arrData['tercero'];
			$detalle = $this->selectNominaDetalle($arrLiquidacion['nomina']);
			$detalle = $this->orderData($detalle,$this->strMes);
			$terceros = array_unique(array_column($detalle,'tercero'));
			$request = "";
			$id = $this->selectLastNomina();
			foreach ($terceros as $tercero) {
				$nombreTercero = getNombreTercero($tercero);
				$det = array_filter($detalle,function($e)use($tercero){return $tercero == $e['tercero'];});
				$rp = array_values(array_filter($arrRps,function($e)use($tercero){return $tercero == $e['tercero'];}))[0]['rp'];
				$sql = "INSERT INTO humnomina_aprobado (id_aprob,id_nom,fecha,estado,tipo_mov,id_cdp,tercero,vigencia,id_solicitud,descripcion,id_rp)
				VALUES (?,?,?,?,?,?,?,?,?,?,?)";
				$values = [
					$id,
					$arrLiquidacion['nomina'],
					$this->strFecha,
					"S",
					$this->intMovimiento,
					$arrLiquidacion['cdp'],
					$tercero,
					$arrLiquidacion['vigencia'],
					$arrLiquidacion['solicitud'],
					$arrLiquidacion['descripcion']." $tercero-$nombreTercero",
					$rp
				];
				$this->update("UPDATE humnomina SET estado =? WHERE id_nom = '{$arrLiquidacion['nomina']}'",['P']);
				$request = $this->insert($sql,$values);
				$descripcion = "CAUSACION ".$request." MES $this->strMes, $tercero-$nombreTercero";
				$this->insertComprobanteCab($request,$descripcion,$this->intTipoComp);
				$this->insertComprobanteDet($request,$det);
				$id++;
			}
			return $request;
		}

		public function insertData(array $data){
			$this->arrData = $data;
			$arrLiquidacion = $this->arrData['liquidacion'];
			$arrTercero = $this->arrData['tercero'];
			$strFecha = strClean($this->arrData['fecha']);
			$intMes = intval($arrLiquidacion['mes']);
			$intMes = $intMes < 10 ? "0".$intMes : $intMes;
			$this->strMes = getMeses()[$intMes];
			$this->strFecha = $strFecha;
			$this->intMovimiento = $this->arrData['movimiento'];
			try {
				$this->beginTransaction();
				if($this->arrData['modo'] == 2){
					$return = $this->insertPlanilla();
				}else{
					$return = $this->insertEmpleados();
				}
				$this->commit();
			} catch (Exception $e) {
				$this->rollback();
				$return = $e->getMessage();
			}
			return $return;
		}

		public function insertComprobanteCab(int $strLiquidacion,string $strDescripcion,int $intTipoComp,$intValor = 0){
			$this->strLiquidacion = $strLiquidacion;
			$this->strDescripcion = $strDescripcion;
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
			$this->intVigenciaV = substr($this->strFecha, 0, 4);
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
						if($det['tipo'] == 'F'){
							$numero_sector = '';
						}else {
							$numero_sector = $det['sector'];
						}
						$arrConcepto = getConceptoDet($codCredito, 2, $det['tipo'], $det['centro_costo'],"", $numero_sector)[0];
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
						if($det['tipo'] == 'F'){
						$numero_sector = '';
					}else {
						$numero_sector = $det['sector'];
					}
					$arrConcepto = getConceptoDet($det['cod_pago'],2,$det['tipo'],$det['centro_costo'],"",$numero_sector)[0];
					$arrDebito = $arrCredito = $arrConcepto;
					$arrCredito['cuenta'] = $arrDebito['asociado_a'];
					$arrCredito['debito'] = "N";
					$arrCredito['credito'] = "S";
					$arrConcepto = [$arrDebito,$arrCredito];
				}
				foreach($arrConcepto as $concepto){
					$numero_cuenta = "4 ".$this->strLiquidacion;
					if (!is_array($concepto) || !isset($concepto['cuenta'], $concepto['debito'], $concepto['credito'])) {
						//$numero_cuenta = "Error Cuenta";
						continue;
					}
					if (!($det['valor_neto'] <= 0 && $det['tipo_pago'] == '01')) {
						$sql="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo)
						VALUES (?,?,?,?,?,?,?,?,?,?,?)";
						$data = [
							$numero_cuenta,
							$concepto['cuenta'],
							(isset($concepto['credito']) && $concepto['credito'] == "S" && isset($det['entidad'])) ? $det['entidad'] : $det['documento'],
							$det['centro_costo'] ?? null,
							$det['detalle'] ?? '',
							(isset($concepto['debito']) && $concepto['debito'] == "S") ? $det['total'] : 0,
							(isset($concepto['credito']) && $concepto['credito'] == "S") ? $det['total'] : 0,
							1,
							$this->intVigenciaV,
							$this->intTipoComp,
							$this->strLiquidacion,
						];
						$this->insert($sql,$data);
					}	
				}
			}
		}

		private function selectLastNomina(){
			$nomina = $this->select("SELECT id_nom as id FROM humnomina ORDER BY id_nom DESC")['id'];
			$aprobado = $this->select("SELECT id_aprob as id FROM humnomina_aprobado ORDER BY id_aprob DESC")['id'];
			$id = max($nomina,$aprobado)+1;
			return $id;
		}

		public function updateStatus(int $intConsecutivo, int $strLiquidacion){
			$this->intConsecutivo = $intConsecutivo;
			$this->strLiquidacion = $strLiquidacion;
			$sql = "SELECT * FROM tesoegresosnomina WHERE id_orden = $this->intConsecutivo AND estado = 'S'";
			$request = $this->select($sql);
			$return = "";
			if(empty($request)){
				$sql = "UPDATE humnomina_aprobado SET estado = ? WHERE id_aprob = $this->intConsecutivo";
				$this->update("UPDATE comprobante_cab SET estado = ? WHERE tipo_comp = '4' AND numerotipo = $this->strLiquidacion",[0]);
				$this->delete("DELETE FROM comprobante_det  WHERE tipo_comp = '4' AND numerotipo = $this->strLiquidacion");
				$this->update("UPDATE humnomina SET estado =? WHERE id_nom = $this->strLiquidacion",['S']);
				//$this->update("UPDATE hum_nom_cdp_rp SET estado=? WHERE nomina = $this->strLiquidacion",["S"]);
				$request = $this->update($sql,['N']);
				$return = $request;
			}else{
				$return = "existe";
			}
			return $return;
		}

		public function updateRps(){
			$sql = "SELECT * FROM humnomina_aprobado WHERE id_rp = 0 AND estado != 'N'";
			$request = $this->select_all($sql);
			$return = 0;
			foreach ($request as $det) {
				$sql = "SELECT * FROM ccpetrp WHERE idcdp = $det[id_cdp] AND vigencia = $det[vigencia]";
				$rp = $this->select($sql)['consvigencia'];
				
				$sql = "UPDATE humnomina_aprobado SET id_rp = ? WHERE id_aprob = ?";
				$return = $this->update($sql,[$rp,$det['id_aprob']]);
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
			hum.descripcion,
			hum.mes,
			cab.fecha,
			DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha_formato,
			cab.vigencia,
			cab.estado,
			cab.tipo_mov,
			hum.tipo,
			t.cedulanit as codigo,CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
			THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
			ELSE t.razonsocial END AS nombre
			FROM humnomina_aprobado cab
			LEFT JOIN humnomina hum ON cab.id_nom  = hum.id_nom
			LEFT JOIN terceros t ON cab.tercero = t.cedulanit
			WHERE cab.id_aprob = $this->intConsecutivo AND cab.tipo_mov = '201'";
			$request = $this->select($sql);
			if(!empty($request)){
				$tercero = $request['tipo'] == 1 ? " AND det.cedulanit = '$request[codigo]'" : "";
				$sql = "SELECT SUM(det.netopagar) as total
					FROM humnomina_det det
					WHERE det.id_nom = $request[nomina] $tercero";
				$netoPago = $this->select($sql)['total'];
				$request['neto_pago'] = $netoPago;

				$id = $request['tipo'] == 1 ? $request['id'] :$request['nomina'];
				$sql = "SELECT cta.nombre, 
				sum(det.valdebito) as debito,
				sum(det.valcredito) as credito,
				det.cuenta 
				FROM comprobante_det det
				INNER JOIN cuentasnicsp cta ON det.cuenta = cta.cuenta
				WHERE det.numerotipo = $id AND det.tipo_comp = $this->intTipoComp
				GROUP BY det.cuenta,det.detalle";
				$contabilidad = $this->select_all($sql);

				$sql = "SELECT codigo_vigenciag as vigencia_gasto,
				cuenta,
				fuente,
				seccion_presupuestal as dependencia,
				medio_pago,
				bpim,
				indicador_producto as indicador,
				meta,
				valor
				FROM ccpetrp_detalle 
				WHERE vigencia = $request[vigencia] AND consvigencia = $request[rp]";
				$presupuesto = $this->select_all($sql);
				$totalPresupuesto = 0;
				foreach ($presupuesto as &$ptto) {
					$indicador ="";
					if($ptto['bpim'] != ""){
						$ptto['subprograma'] = HelperPresupuesto::getSubprograma(substr($ptto['indicador'],0,4))['partes'];
						$ptto['indicador_codigo'] = $ptto['indicador'];
						$ptto['indicador'] = HelperPresupuesto::getIndicador($ptto['indicador'])['partes'];
						$parametrosRubro = HelperPresupuesto::getParametroRubro('inversion');
					}else{
						$parametrosRubro = HelperPresupuesto::getParametroRubro('funcionamiento');
					}
					$rubro = HelperPresupuesto::getRubro($parametrosRubro,$ptto);
					$ptto['rubro'] = $rubro;
					$ptto['indicador'] = $ptto['indicador_codigo'];
					$ptto['nombre'] = HelperPresupuesto::getNombreRubro($ptto);
					$totalPresupuesto+=$ptto['valor'];
				}

				$debito = 0;
				$credito = 0;

				$cuentas = [];
				foreach ($contabilidad as $cuenta) {
					if(!empty($cuentas)){
						$flag = true;
						$total = count($cuentas);
						for ($i=0; $i < $total; $i++) { 
							$e = $cuentas[$i];
							if($e['cuenta'] == $cuenta['cuenta']){
								$e['debito']+=$cuenta['debito'];
								$e['credito']+=$cuenta['credito'];
								$cuentas[$i] = $e;
								$flag = false;
								break;
							}
						}

						if($flag){
							array_push($cuentas,$cuenta);
						}
					}else{
						array_push($cuentas,$cuenta);
					}
				}

				foreach ($cuentas as &$cont) {
					$saldoCuenta = round($cont["debito"],2) - round($cont["credito"], 2);
					if($saldoCuenta < 0){
						$valDebito = 0;
						$valCredito = abs($saldoCuenta);
					}else{
						$valDebito = abs($saldoCuenta);
						$valCredito = 0;
					}
					$cont['debito'] = $valDebito;
					$cont['credito'] = $valCredito;
					$debito += $valDebito;
					$credito += $valCredito;
				}

				$request['contabilidad'] = $cuentas;
				$request['presupuesto'] = $presupuesto;
				$request['total_debito'] = $debito;
				$request['total_credito'] = $credito;
				$request['total_ptto'] = $totalPresupuesto;
			}
			return $request;
		}

		public function selectSearch($intPaginas,$intPaginaNow, $strFechaInicial,$strFechaFinal,$strCodigo,$strLiquidacion){
			$limit ="";
			$intInicio = ($intPaginaNow-1)*$intPaginas;
			if($intPaginas != 0){
				$limit = " LIMIT $intInicio,$intPaginas";
			}

			$sql = "SELECT
			cab.id_aprob as id,
			cab.id_nom as nomina,
			cab.id_cdp as cdp,
			cab.id_rp as rp,
			cab.id_solicitud as solicitud,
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
			LEFT JOIN terceros t ON cab.tercero = t.cedulanit
			WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.id_nom LIKE '$strLiquidacion%'
			AND cab.id_aprob LIKE '$strCodigo%' AND cab.tipo_mov = '201' ORDER BY cab.id_aprob DESC $limit";

			$sqlTotal = "SELECT count(*) total
			FROM humnomina_aprobado cab
			LEFT JOIN terceros t ON cab.tercero = t.cedulanit
			WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.id_nom LIKE '$strLiquidacion%'
			AND cab.id_aprob LIKE '$strCodigo%' AND cab.tipo_mov = '201'";

			$request = $this->select_all($sql);
			$totalRecords = $this->select($sqlTotal)['total'];
			$total = count($request);
			if($total > 0){
				for ($i=0; $i < $total ; $i++) {
					$sqlComp = "SELECT * FROM tesoegresosnomina WHERE id_orden = {$request[$i]['id']} AND estado = 'S'";
					$comp = $this->select($sqlComp);
					$request[$i]['comprobante'] = empty($comp) ? 0 : 1;
				}
			}
			
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = array("data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages);
            return $arrResponse;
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
			$sql = "SELECT T2.conceptoingreso as codigo FROM tesoretenciones T1, tesoretenciones_det T2 WHERE T1.codigo = T2.codigo AND T1.id = '$codigo'";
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
						$det['ptto_salario'] = "CP";
						$det['cod_pago'] = $det['comercial'];
					}else{
						$det['cod_pago'] = $det['funcionamiento'];
					}
					if($det['ptto_para'] == "I"){
						$det['ptto_para'] = "IN";
						$det['cod_pago'] = $det['inversion'];
					}else if($det['ptto_para'] == "G"){
						$det['ptto_para'] = "CP";
						$det['cod_pago'] = $det['comercial'];
					}else{
						$det['cod_pago'] = $det['funcionamiento'];
					}
					if($det['ptto_pago'] == "I"){
						$det['ptto_pago'] = "IN";
						$det['cod_pago'] = $det['inversion'];
					}else if($det['ptto_pago'] == "G"){
						$det['ptto_pago'] = "CP";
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
							"sector"=>$det['sector'],
							"tipo_pago" => $det['tipo_pago'],
							"valor_neto" => $det['valor_neto'],
							"tercero"=>$det['documento'],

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
							"sector"=>$det['sector'],
							"tercero"=>$det['documento'],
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
							"sector"=>$det['sector'],
							"tercero"=>$det['documento'],
						];
						array_push($arrCuentas, $data);
						if(isset($det['descuentos'])){$arrCuentas = $this->setDescuentos($arrCuentas,$det['descuentos'],$data,$strMes,$arrConfigBasica);}
					}
					//Otros pagos
					if($det['total'] > 0 && $det['tipo_pago'] != "01" && $det['tipo_pago'] != "04" && $det['tipo_pago'] != "05"){
						$resultado = 0;
						if(!empty($arrProvisiones)){
							$arrPagos = array_filter($detalle,function($e) use($det){return $e['documento'] == $det['documento'];});
							$resultado = getProvisionesNomina($det['fecha_ingreso'],$det['tipo_pago'],$arrProvisiones,$arrPagos,$arrGenerales,$det['salario']);
						}
						$data = [
							"centro_costo"=>$det['centro_costo'],
							"documento"=>$det['documento'],
							"total"=>$det['total'],
							"tipo"=>$det['ptto_pago'],
							"cod_pago"=>$det['cod_pago'],
							"detalle"=>$det['nombre_variable']." mes de ".$strMes,
							"provision"=>$resultado,
							"sector"=>$det['sector'],
							"tercero"=>$det['documento'],
						];
						array_push($arrCuentas,$data);
						if(isset($det['descuentos'])){$arrCuentas = $this->setDescuentos($arrCuentas,$det['descuentos'],$data,$strMes,$arrConfigBasica);}
					}
					/********************************Seguridad social*********************************** */
					//Pension empresa
					if($det['valor_pension_empresa'] > 0){
						$tipo = ($det['ptto_para'] =="IN" ? $arrPensionEmpresa['inversion'] : $det['ptto_para'] =="F") ? $arrPensionEmpresa['funcionamiento'] : $arrPensionEmpresa['comercial'];
						array_push($arrCuentas,[
								"centro_costo"=>$det['centro_costo'],
								"documento"=>$det['tercero_afp'],
								"total"=>$det['valor_pension_empresa'],
								"cod_pago"=>$det['cod_pago'],
								"tipo"=>$det['ptto_para'],
								"detalle"=>"Aporte pensión empleador mes de ".$strMes,
								"cod_para"=>$tipo,
								"sector"=>$det['sector'],
								"tercero"=>$det['documento'],
							]
						);
					}
					//Pension empleado
					if($det['valor_pension_empleado'] > 0){
						$tipo = ($det['ptto_para'] =="IN" ? $arrPensionEmpleado['inversion'] : $det['ptto_para'] =="F") ? $arrPensionEmpleado['funcionamiento'] : $arrPensionEmpleado['comercial'];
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
								"tercero"=>$det['documento'],
							]
						);
					}
					//Fondo
					if($det['valor_fondo'] > 0){

						$tipo = ($det['ptto_para'] =="IN" ? $arrPensionEmpleado['inversion'] : $det['ptto_para'] =="F") ? $arrPensionEmpleado['funcionamiento'] : $arrPensionEmpleado['comercial'];
						array_push($arrCuentas,[
								"centro_costo"=>$det['centro_costo'],
								"documento"=>$det['documento'],
								"total"=>$det['valor_fondo'],
								"cod_pago"=>$det['cod_pago'],
								"tipo"=>$det['ptto_para'],
								"detalle"=>"Fondo de solidaridad mes de ".$strMes,
								"cod_para"=>$tipo,
								"tipo_para"=>"empleado",
								"entidad"=>$det['tercero_afp'],
								"tercero"=>$det['documento'],
							]
						);
					}
					//Salud empresa
					if($det['valor_salud_empresa'] > 0){
						$tipo = ($det['ptto_para'] =="IN" ? $arrSaludEmpresa['inversion'] : $det['ptto_para'] =="F") ? $arrSaludEmpresa['funcionamiento'] : $arrSaludEmpresa['comercial'];
						array_push($arrCuentas,[
								"centro_costo"=>$det['centro_costo'],
								"documento"=>$det['tercero_eps'],
								"total"=>$det['valor_salud_empresa'],
								"cod_pago"=>$det['cod_pago'],
								"tipo"=>$det['ptto_para'],
								"detalle"=>"Aporte salud empleador mes de ".$strMes,
								"cod_para"=>$tipo,
								"sector"=>$det['sector'],
								"tercero"=>$det['documento'],
							]
						);
					}
					//Salud empleado
					if($det['valor_salud_empleado'] > 0){
						$tipo = ($det['ptto_para'] =="IN" ? $arrSaludEmpleado['inversion'] : $det['ptto_para'] =="F") ? $arrSaludEmpleado['funcionamiento'] : $arrSaludEmpleado['comercial'];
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
								"tercero"=>$det['documento'],
							]
						);
					}
					/********************************Parafiscales*********************************** */
					//CCF
					if($det['valor_aporte_ccf'] > 0){
						$tipo = ($det['ptto_para'] =="IN" ? $arrCcf['inversion'] : $det['ptto_para'] =="F") ? $arrCcf['funcionamiento'] : $arrCcf['comercial'];
						array_push($arrCuentas,[
								"centro_costo"=>$det['centro_costo'],
								"documento"=>$arrConfigBasica['cajac_doc'] !="0" && $arrConfigBasica['cajac_doc'] != "" ? $arrConfigBasica['cajac_doc'] : $det['documento'],
								"total"=>$det['valor_aporte_ccf'],
								"cod_pago"=>$det['cod_pago'],
								"tipo"=>$det['ptto_para'],
								"detalle"=>"Aporte caja compensación mes de ".$strMes,
								"cod_para"=>$tipo,
								"sector"=>$det['sector'],
								"tercero"=>$det['documento'],
							]
						);
					}
					//ARL
					if($det['valor_arl'] > 0){
						$tipo = ($det['ptto_para'] =="IN" ? $arrArl['inversion'] : $det['ptto_para'] =="F") ? $arrArl['funcionamiento'] : $arrArl['comercial'];
						array_push($arrCuentas,[
								"centro_costo"=>$det['centro_costo'],
								"documento"=>$det['tercero_arl'],
								"total"=>$det['valor_arl'],
								"cod_pago"=>$det['cod_pago'],
								"tipo"=>$det['ptto_para'],
								"detalle"=>"Aporte ARL mes de ".$strMes,
								"cod_para"=>$tipo,
								"sector"=>$det['sector'],
								"tercero"=>$det['documento'],
							]
						);
					}
					//ICBF
					if($det['valor_aporte_icbf'] > 0){
						$tipo = ($det['ptto_para'] =="IN" ? $arrIcbf['inversion'] : $det['ptto_para'] =="F") ? $arrIcbf['funcionamiento'] : $arrIcbf['comercial'];
						array_push($arrCuentas,[
								"centro_costo"=>$det['centro_costo'],
								"documento"=>$arrConfigBasica['icbf_doc'] !="0" && $arrConfigBasica['icbf_doc'] != "" ? $arrConfigBasica['icbf_doc'] : $det['documento'],
								"total"=>$det['valor_aporte_icbf'],
								"cod_pago"=>$det['cod_pago'],
								"tipo"=>$det['ptto_para'],
								"detalle"=>"Aporte ICBF mes de ".$strMes,
								"cod_para"=>$tipo,
								"sector"=>$det['sector'],
								"tercero"=>$det['documento'],
							]
						);
					}
					//SENA
					if($det['valor_aporte_sena'] > 0){
						$tipo = ($det['ptto_para'] =="IN" ? $arrSena['inversion'] : $det['ptto_para'] =="F") ? $arrSena['funcionamiento'] : $arrSena['comercial'];
						array_push($arrCuentas,[
								"centro_costo"=>$det['centro_costo'],
								"documento"=>$arrConfigBasica['sena_doc'] !="0" && $arrConfigBasica['sena_doc'] != "" ? $arrConfigBasica['sena_doc'] : $det['documento'],
								"total"=>$det['valor_aporte_sena'],
								"cod_pago"=>$det['cod_pago'],
								"tipo"=>$det['ptto_para'],
								"detalle"=>"Aporte SENA mes de ".$strMes,
								"cod_para"=>$tipo,
								"sector"=>$det['sector'],
								"tercero"=>$det['documento'],
							]
						);
					}
					//ESAP
					if($det['valor_aporte_esap'] > 0){
						$tipo = ($det['ptto_para'] =="IN" ? $arrEsap['inversion'] : $det['ptto_para'] =="F") ? $arrEsap['funcionamiento'] : $arrEsap['comercial'];
						array_push($arrCuentas,[
								"centro_costo"=>$det['centro_costo'],
								"documento"=>$arrConfigBasica['esap_cod'] != "0" && $arrConfigBasica['esap_cod'] != "" ? $arrConfigBasica['esap_cod'] : $det['documento'],
								"total"=>$det['valor_aporte_esap'],
								"cod_pago"=>$det['cod_pago'],
								"tipo"=>$det['ptto_para'],
								"detalle"=>"Aporte ESAP mes de ".$strMes,
								"cod_para"=>$tipo,
								"sector"=>$det['sector'],
								"tercero"=>$det['documento'],
							]
						);
					}
					//Institutos
					if($det['valor_aporte_inst'] > 0){
						$tipo = ($det['ptto_para'] =="IN" ? $arrInst['inversion'] : $det['ptto_para'] =="F") ? $arrInst['funcionamiento'] : $arrInst['comercial'];
						array_push($arrCuentas,[
								"centro_costo"=>$det['centro_costo'],
								"documento"=>$arrConfigBasica['istec_doc'] != "0" && $arrConfigBasica['istec_doc'] != "" ? $arrConfigBasica['istec_doc'] :  $det['documento'],
								"total"=>$det['valor_aporte_inst'],
								"cod_pago"=>$det['cod_pago'],
								"tipo"=>$det['ptto_para'],
								"detalle"=>"Aporte institutos técnicos mes de ".$strMes,
								"cod_para"=>$tipo,
								"sector"=>$det['sector'],
								"tercero"=>$det['documento'],
							]
						);
					}
				}
			}
			return $arrCuentas;
		}

		public function setDescuentos($arrData,$arrDescuentos,$det,$strMes,$arrConfigBasica){
			foreach ($arrDescuentos as $desc) {
				$documento = $det['documento'];
				$cuenta="";
				$tipoRetencion = $desc['tipo_retencion'];
				if($desc['tipo_descuento'] =="DE"){
					$arrCuenta = $this->selectCuentaDescuento($desc['tipo_retencion'],$desc['modo_pago']);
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
							"tercero"=>$det['documento'],
						]
					);
				}
			}
			return $arrData;
		}
	}
?>
