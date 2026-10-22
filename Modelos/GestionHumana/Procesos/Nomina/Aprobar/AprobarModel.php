<?php
	HelperVarios::getFile("/Modelos/GestionHumana/Procesos/Nomina/Aprobar/OrdenarAprobarModel");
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
		private $ordenar;

		function __construct(){
			parent::__construct();
			$this->intVigencia = date_create(date("Y-m-d"))->format('Y');
			$this->intTipoComp = 4;
			$this->ordenar = new OrdenarAprobarModel();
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
			$total = count(is_array($request ?? null) ? $request : []);
			if($total){
				$arrDescuentos = $this->selectNominaDescuentos($this->strLiquidacion);
				for ($i=0; $i < $total ; $i++) {
					$det = $request[$i];
					$sector = substr($det['indicador_producto'],0,2);
					$contrato = getContratoLaboral($det['documento']);
					if($det['valor_descuento'] != 0 || $det['valor_retencion'] != 0){
						$descuentos = array_values(array_filter(is_array($arrDescuentos ?? null) ? $arrDescuentos : [],function($e) use($det){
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
			$id = $this->selectLastNomina();

			$sql = "INSERT INTO humnomina_aprobado (id_aprob,id_nom,fecha,estado,tipo_mov,id_cdp,tercero,vigencia,id_solicitud,descripcion,id_rp)
			VALUES (?,?,?,?,?,?,?,?,?,?,?)";
			$values = [
				$id,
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

			$descripcion = "CAUSACION ".$request." MES $this->strMes";
			$this->insertComprobanteCab($request,$descripcion,4);
			$detalle = $this->selectNominaDetalle($arrLiquidacion['nomina']);
			$detalle = $this->ordenar($detalle);
			$this->insertComprobanteDet($request,$detalle);

			return $request;
		}

		private function insertEmpleados(){
			$arrLiquidacion = $this->arrData['liquidacion'];
			$arrRps = $arrLiquidacion['detalle_rp'];
			$detalle = $this->selectNominaDetalle($arrLiquidacion['nomina']);
			$detalle = $this->ordenar($detalle);
			$terceros = array_unique(array_column($detalle,'tercero'));
			$request = "";
			$id = $this->selectLastNomina();
			foreach ($terceros as $tercero) {
				$nombreTercero = getNombreTercero($tercero);
				$det = array_filter(is_array($detalle ?? null) ? $detalle : [],function($e)use($tercero){return $tercero == $e['tercero'];});
				$rp = array_values(array_filter(is_array($arrRps ?? null) ? $arrRps : [],function($e)use($tercero){return $tercero == $e['tercero'];}))[0]['rp'];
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
			$arrVariablesPara = HelperNomina::getVariablesParafiscales();
			$arrCuentasSectores = HelperPresupuesto::getCuentasSectores();

			$this->strLiquidacion = $strLiquidacion;
			$this->intVigenciaV = substr($this->strFecha, 0, 4);

			foreach ($arrData as $det) {
				//Cuenta sector
				if($det['sector'] !=""){
					$det['sector'] = array_values(array_filter(is_array($arrCuentasSectores ?? null) ? $arrCuentasSectores : [],function($e) use($det){
						return $det['sector'] == $e['id_sector'];
					}))[0]['id_cuenta'];
				}
				//Parafiscales
				if(isset($det['cod_para'])){
					$arrDetCredito = array_values(array_filter(is_array($arrVariablesPara ?? null) ? $arrVariablesPara : [],function($e)use($det){return $e['codigo'] == $det['cod_para'];}))[0];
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
						$debito = HelperContabilidad::getCuentaContable([
							"concepto"=>$det['cod_pago'],
							"tipo"=>$det['tipo'],
							"centro_costo"=>$det['centro_costo'],
							"modulo"=>2
						]);

						$debito['debito'] = "S";
						$debito['credito'] ="N";
						$debito['cuenta'] = $debito['asociado_a'];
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
				$this->update("UPDATE comprobante_cab SET estado = ? WHERE tipo_comp = '4' AND numerotipo = $this->intConsecutivo",[0]);
				$this->delete("DELETE FROM comprobante_det  WHERE tipo_comp = '4' AND numerotipo = $this->intConsecutivo");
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

				$id = $request['id'];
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
						$total = count(is_array($cuentas ?? null) ? $cuentas : []);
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
			$total = count(is_array($request ?? null) ? $request : []);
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

		public function ordenar($detalle,$strMes=""){
			return $this->ordenar->orderData($detalle,$strMes == "" ? $this->strMes : $strMes);
		}

	}
?>
