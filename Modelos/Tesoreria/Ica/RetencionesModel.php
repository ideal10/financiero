<?php
	class RetencionesModel extends Mysql{
		
		private $strFecha;
		private $strTipoPeriodo;
		private $strMesPeriodo;
		private $strCuentaBanco;
		private $intValorTotal;
		private $strTerceroRecaudo;
		private $strObjeto;
		private $intConsecutivo;
		private $strVigencia;
		private $intSanciones;
		private $intIntereses;
		
		private $strDescripcion;
		private $intContrato;
		private $intValorDeuda;
		private $intCuotas;
		private $strVariablePago;
		private $strVariableRetencion;
		private $strModoPago;
		private $strTercero;


		private $intVigencia;
		private $strFechaInicial;
		private $strFechaFinal;
		private $strCodigo;
		private $strLiquidacion;
		private $intMovimiento;
		private $intTipoComp;
		private $intIdComp;
		private $intValor;
		private $intVigenciaV;

		function __construct(){
			parent::__construct();
		}

		public function insertCab(array $data){
			$this->strFecha = $data['fechaSolicitud'];
			$this->strTipoPeriodo = $data['tipoPeriodo'];
			$this->strMesPeriodo = $data['mesPeriodo'];
			$this->strCuentaBanco = $data['cuentaBanco'];
			$this->intValorTotal = $data['valorTotal'];
			$this->strTerceroRecaudo = $data['terceroRecaudo'];
			$this->strObjeto = $data['objeto'];
			$this->strVigencia = $data['vigenciaPeriodo'];
			$this->intSanciones = $data['valorSanciones'];
			$this->intIntereses = $data['valorIntereses'];

			$sql="INSERT INTO tesoindustriaretenciones_cab(fecha, periodo, mes, valor, tercero, banco, concepto, estado, vigencia, sanciones, intereses) VALUES(?,?,?,?,?,?,?,?,?,?,?)";
			$request = $this->insert($sql,[
				$this->strFecha,
				$this->strTipoPeriodo,
				$this->strMesPeriodo,
				$this->intValorTotal ?? 0,
				$this->strTerceroRecaudo,
				$this->strCuentaBanco,
				$this->strObjeto,
				'S',
				$this->strVigencia,
				$this->intSanciones ?? 0,
				$this->intIntereses ?? 0,
			]);
			return $request;
		}
		public function insertDet(int $intConsecutivo,array $data){
			$this->intConsecutivo = $intConsecutivo;
			
			foreach ($data as $d) {
				$sql="INSERT INTO tesoindustriaretenciones_det(id_cab, tercero, valor, estado) VALUES(?,?,?,?)";
				$request = $this->insert($sql,[
					$this->intConsecutivo,
					$d['documento'],
					$d['valor'],
					'S'
				]);
			}
			return $request;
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
		public function insertComprobanteDet(int $strLiquidacion,array $arrData,string $strFecha){
			//$arrCuentasSectores =$this->selectCuentasSectores();
			$this->strLiquidacion = $strLiquidacion;
			$this->intVigenciaV = substr($strFecha, 0, 4);
			foreach ($arrData as $det) {
				//Cuenta sector
				/* if($det['sector'] !=""){
					$det['sector'] = array_values(array_filter($arrCuentasSectores,function($e) use($det){
						return $det['sector'] == $e['id_sector'];
					}))[0]['id_cuenta'];
				} */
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
							4,
							$this->strLiquidacion,
						];
						$this->insert($sql,$data);
					}	
				}
			}
		}
		public function updateData(int $intConsecutivo,string $strDescripcion,string $strFecha, int $intContrato, float $intValorDeuda,int $intCuotas,
		string $strModoPago, string $strVariableRetencion,string $strTercero){
			$this->intConsecutivo = $intConsecutivo;
			$this->strDescripcion = $strDescripcion;
			$this->strFecha = $strFecha;
			$this->intContrato = $intContrato;
			$this->intValorDeuda = $intValorDeuda;
			$this->intCuotas = $intCuotas;
			$this->strModoPago = $strModoPago;
			$this->strVariableRetencion = $strVariableRetencion;
			$this->strTercero = $strTercero;
			$sql="UPDATE humretenempleados SET descripcion=?, id_retencion=?, fecha=?, empleado=?, deuda=?, ncuotas=?,idfuncionario=?, modo_pago=?
			WHERE id = $this->intConsecutivo";
			$request = $this->update($sql,[
				$this->strDescripcion,
				$this->strVariableRetencion,
				$this->strFecha,
				$this->strTercero,
				$this->intValorDeuda,
				$this->intCuotas,
				$this->intContrato,
				$this->strModoPago
			]);
			return $request;
		}
		public function updateStatus(int $intConsecutivo,int $intContrato,string $strVariableRetencion,string $estado){
			$this->intContrato = $intContrato;
			$this->intConsecutivo = $intConsecutivo;
			$this->strVariableRetencion = $strVariableRetencion;
			/*$sql = "UPDATE humretenempleados SET estado =? WHERE id_retencion = '$this->strVariableRetencion' AND idfuncionario=$this->intContrato AND estado = 'S'";
			$request = $this->update($sql, ["N"]);*/

			$sql = "UPDATE humretenempleados SET estado = ? WHERE id = $this->intConsecutivo";
			$request = $this->update($sql,[$estado]);

			return $request;
		}
		public function selectEdit($intConsecutivo){
			$this->intConsecutivo = $intConsecutivo;
			$sql = "SELECT id, fecha, periodo, mes, valor, tercero, banco, concepto, vigencia, sanciones, intereses
			FROM tesoindustriaretenciones_cab WHERE id = $this->intConsecutivo";
			$request = $this->select($sql);
			$nombrebanco = getPaginacionCuentasBancarias(1,1,$request['banco']);
			$request['nombreBanco'] = $nombrebanco['data'][0]['nombre'];
			$nombreTercero = getTercero($request['tercero']);
			$request['nombreTercero'] = $nombreTercero['nombre'];

			if(!empty($request)){
				$sqlDet = "SELECT tercero AS documento, valor
				FROM tesoindustriaretenciones_det
				WHERE id_cab = $this->intConsecutivo ORDER BY id_cab";
				$requestDet = $this->select_all($sqlDet);
				foreach ($requestDet as $key => $d) {
					$nombreR = getTercero($d["documento"]);
					$requestDet[$key]["nombre"] = $nombreR['nombre'];
				}
				$request['detalle'] = $requestDet;
			}
			return $request;
		}
		public function selectTempCuotas(){
			$this->delete("TRUNCATE TABLE humretenempleados_det");
			$sql = "SELECT * FROM humretenempleados";
			$request = $this->select_all($sql);
			$arrContratos = $this->select_all("SELECT id,tercero FROM hum_contratos");
			foreach ($request as $data) {
				$idContrato = array_values(array_filter($arrContratos,function($e) use($data){return $e['tercero'] == $data['empleado'];}))[0]['id'];
				$estadoCuota =$data['estado'];
				$estadoDescuento =$data['estado'];
				$totalCuotas = $data['ncuotas'];
				$totalDeuda = $data['deuda'];
				$valorCuota = $totalDeuda/$totalCuotas;
				$arrCuotas = [];
				$arrFecha = explode("-",$data['fecha']);
				$mes = $arrFecha[0]."-".$arrFecha[1];
				if($estadoDescuento !="P" && $data['habilitado'] == "D"){
					$estadoDescuento = "N";
				}else if($estadoDescuento =="P"){
					$estadoCuota ="P";
				}
				for ($i=0; $i < $totalCuotas; $i++) {
					array_push($arrCuotas,[
						"tipo_pago"=>$data['tipopago'],
						"cuota"=>$i+1,
						"valor"=>$valorCuota,
						"mes"=>$mes,
						"estado"=>$estadoCuota,
					]);
				}
				$sqlUpdate = "UPDATE humretenempleados SET estado=?,idfuncionario=? WHERE id = {$data['id']}";
				$this->update($sqlUpdate,[$estadoDescuento,$idContrato]);
				$this->insertDet($data['id'],$arrCuotas);
			}
		}
		public function selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strDocumento,$intContrato,$strDescripcion){
			$limit ="";
			$intInicio = ($intPaginaNow-1)*$intPaginas;
			if($intPaginas != 0){
				$limit = " LIMIT $intInicio,$intPaginas";
			}
			$sql = "SELECT *,DATE_FORMAT(fecha,'%d/%m/%Y') as fecha
			FROM tesoindustriaretenciones_cab
			WHERE estado != '' AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
			AND tercero LIKE '$strDocumento%' AND id LIKE '$intContrato%'
			AND concepto LIKE '$strDescripcion%'
			ORDER BY id DESC $limit";

			$sqlTotal = "SELECT count(*) as total
			FROM tesoindustriaretenciones_cab
			WHERE estado != '' AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
			AND tercero LIKE '$strDocumento%' AND id LIKE '$intContrato%'
			AND concepto LIKE '$strDescripcion%'
			ORDER BY id DESC $limit";
			

			$request = $this->select_all($sql);
			$totalRecords = $this->select($sqlTotal)['total'];
			foreach ($request as $key => $d) {
					$nombreR = getTercero($d["tercero"]);
					$request[$key]["nombre"] = $nombreR['nombre'];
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
		public function selectVariablesPago(){
			$sql = "SELECT * FROM ccpethumvariables WHERE estado = 'S'";
			$request = $this->select_all($sql);
			return $request;
		}
		public function selectVariablesRetenciones(){
			$sql = "SELECT * FROM humvariablesretenciones WHERE estado = 'S'";
			$request = $this->select_all($sql);
			return $request;
		}
		public function selectVariablesSsf(){
			$sql = "SELECT id as codigo, nombre FROM tesomediodepagossf WHERE estado = 'S'";
			$request = $this->select_all($sql);
			return $request;
		}
		public function selectTerceros(){
			$sql = "SELECT cedulanit AS codigo,
				CASE 
					WHEN COALESCE(TRIM(nombre1), '') = '' 
						THEN razonsocial
					ELSE CONCAT_WS(' ',
							NULLIF(TRIM(nombre1), ''),
							NULLIF(TRIM(nombre2), ''),
							NULLIF(TRIM(apellido1), ''),
							NULLIF(TRIM(apellido2), '')
						)
				END AS nombre
			FROM terceros
			ORDER BY nombre";
			$request = $this->select_all($sql);
			return $request;
		}
	}
?>
