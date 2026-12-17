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
		private $intConsecutivoCombi;
		private $strVigencia;
		private $intSanciones;
		private $intIntereses;
		private $strComprobante;
		private $strSeccion;
		
		private $strDescripcion;
		private $strCuentaPresu;
		private $strFuentePresu;
		private $intContrato;
		private $intValorDeuda;
		private $intCuotas;
		private $strVariablePago;
		private $strVariableRetencion;
		private $strModoPago;
		private $strTercero;
		private $intIdEditar;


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
		Private $strCuentaContable;
		Private $strCuentaContableBanco;
		private $intValorSanciones;
		private $intValorIntereses;

		public function __construct(){
			parent::__construct();
		}

		public function insertCab(array $data){

			$this->strFecha = $data['fechaSolicitud'];
			$this->strTipoPeriodo = $data['tipoPeriodo'];
			$this->strMesPeriodo = $data['mesPeriodo'];
			$this->strCuentaBanco = $data['cuentaBanco'];
			$this->intValorTotal = (float)($data['valorTotal'] ?? 0);
			$this->strTerceroRecaudo = $data['terceroRecaudo'];
			$this->strObjeto = $data['objeto'];
			$this->strVigencia = $data['vigenciaPeriodo'];
			$this->intSanciones = (float)($data['valorSanciones'] ?? 0);
			$this->intIntereses = (float)($data['valorIntereses'] ?? 0);

			$sql = "INSERT INTO tesoindustriaretenciones_cab(fecha, periodo, mes, valor, tercero, banco, concepto, estado, vigencia, sanciones, intereses) VALUES(?,?,?,?,?,?,?,?,?,?,?)";
			$request = $this->insert($sql,[
				$this->strFecha,
				$this->strTipoPeriodo,
				$this->strMesPeriodo,
				$this->intValorTotal,
				$this->strTerceroRecaudo,
				$this->strCuentaBanco,
				$this->strObjeto,
				'S',
				$this->strVigencia,
				$this->intSanciones,
				$this->intIntereses
			]);

			return $request;
		}
		public function insertDet(int $intConsecutivo,array $data){
			$this->intConsecutivo = $intConsecutivo;
			$this->intConsecutivoCombi = '43 '.$intConsecutivo ;

			$sql = "DELETE FROM tesoindustriaretenciones_det WHERE id_cab = ?";
			$this->delete($sql, [$this->intConsecutivo]);

			foreach ($data as $d) {
				$strDocumentoDet = $d['documento'];
				$intValorDet = (float)($d['valor'] ?? 0);
				$sql="INSERT INTO tesoindustriaretenciones_det(id_cab, tercero, valor, estado) VALUES(?,?,?,?)";
				$request = $this->insert($sql,[
					$this->intConsecutivo,
					$strDocumentoDet,
					$intValorDet,
					'S'
				]);
			}
			return $request;
		}

		/**
		 * Opens the type 43 voucher draft of the withholding; its lines are
		 * added and written by insertComprobanteDet().
		 */
		public function insertComprobanteCab(int $strLiquidacion,string $strDescripcion,string $strFecha,int $intTipoComp,$intValor = 0){

			$this->strLiquidacion = $strLiquidacion;
			$this->strDescripcion = $strDescripcion;
			$this->strFecha = $strFecha;
			$this->intTipoComp = $intTipoComp;
			$this->intValor = (float)($intValor ?? 0);

			\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open(
				new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $this->intTipoComp, (int) $this->strLiquidacion),
				$this->strFecha,
				$this->strDescripcion
			);
			return $this->strLiquidacion;
		}

		/**
		 * Adds the type 43 voucher lines to the draft opened by
		 * insertComprobanteCab() or updateComprobanteCab() and writes it
		 * through VoucherStore for $strUsuario.
		 *
		 * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when the voucher is refused
		 */
		public function insertComprobanteDet(int $strLiquidacion, array $arrData, array $detalles, string $strUsuario = ""){
			$this->strLiquidacion = $strLiquidacion;
			$this->strComprobante = '43 '.$strLiquidacion;
			$this->strFecha = $arrData['fechaSolicitud'];
			$this->strVigencia = $arrData['vigenciaPeriodo'];
			$this->strTerceroRecaudo = $arrData['terceroRecaudo'] ?? '';
			$this->strCuentaBanco = $arrData['cuentaBanco'];
			$this->intValorSanciones = $arrData['valorSanciones'] ?? 0;
			$this->intValorIntereses = $arrData['valorIntereses'] ?? 0;
			$this->strCuentaContable = '';


			$sqlbanco = "SELECT cuenta FROM tesobancosctas WHERE ncuentaban = '$this->strCuentaBanco'";
			$reBanco = $this->select($sqlbanco);
			$this->strCuentaContableBanco = $reBanco['cuenta'] ?? '';
			

			$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(43, (int) $this->strLiquidacion);
			$draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get($voucherKey);

			//********Comprobante contable sanciones
			if((float)$this->intValorSanciones > 0){

				$sql = "SELECT tipocuenta, debito, cuenta FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='00' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='00' AND tipo='C' AND fechainicial <= '$this->strFecha')";
				$requestDet = $this->select_all($sql);
				foreach ($requestDet as $key => $d) {
					if ($d['tipocuenta'] == 'N') {
						if ($d['debito'] == 'N') {
							$this->strCuentaContable = $d['cuenta'];
						}
					}
				}
				
				$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of(
					(string) $this->strCuentaContableBanco,
					(string) $this->strTerceroRecaudo,
					'01',
					'Sanciones Industria y Comercio Banco',
					(float) $this->intValorSanciones,
					0.0
				));

				$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of(
					(string) $this->strCuentaContable,
					(string) $this->strTerceroRecaudo,
					'01',
					'Sanciones Industria y Comercio',
					0.0,
					(float) $this->intValorSanciones
				));

			}
			//********Comprobante contable intereses
			if((float)$this->intValorIntereses > 0){

				$sql = "SELECT tipocuenta, debito, cuenta FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P16' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P16' AND tipo='C' AND fechainicial <= '$this->strFecha')";
				$requestDet = $this->select_all($sql);
				foreach ($requestDet as $key => $d) {
					if ($d['tipocuenta'] == 'N') {
						if ($d['debito'] == 'N') {
							$this->strCuentaContable = $d['cuenta'];
						}
					}
				}

				$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of(
					(string) $this->strCuentaContableBanco,
					(string) $this->strTerceroRecaudo,
					'01',
					'Intereses Industria y Comercio Banco',
					(float) $this->intValorIntereses,
					0.0
				));

				$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of(
					(string) $this->strCuentaContable,
					(string) $this->strTerceroRecaudo,
					'01',
					'Intereses Industria y Comercio',
					0.0,
					(float) $this->intValorIntereses
				));

			}

			//********Comprobante contable detalle retenciones
				
			$sql = "SELECT tipocuenta, debito, cuenta FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P11' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P11' AND tipo='C' AND fechainicial <= '$this->strFecha')";
			$requestDet = $this->select_all($sql);
			foreach ($requestDet as $key => $d) {
				if ($d['tipocuenta'] == 'N') {
					if ($d['debito'] == 'N') {
						$this->strCuentaContable = $d['cuenta'];
					}
				}
			}

			foreach ($detalles as $det) {
				
				$this->intValor = (float)($det['valor'] ?? 0);
				$this->strTerceroRecaudo = $det['documento'];

				$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of(
					(string) $this->strCuentaContableBanco,
					(string) $this->strTerceroRecaudo,
					'01',
					'Retenciones Industria y Comercio Banco',
					(float) $this->intValor,
					0.0
				));

				$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of(
					(string) $this->strCuentaContable,
					(string) $this->strTerceroRecaudo,
					'01',
					'Retenciones Industria y Comercio',
					0.0,
					(float) $this->intValor
				));
			}

			$con = \App\Database::mysqli();
			\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::save(
				$voucherKey,
				$con,
				\Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario)
			);
		}

		public function insertPresupuesto(int $intConsecutivo, string $valorTotal, string $vigencia){

			$this->strLiquidacion = $intConsecutivo;
			$this->intValorTotal = $valorTotal;
			$this->strVigencia = $vigencia;
			$this->strSeccion = getBasesActiva();

			$sql = "DELETE FROM tesoindustriaretencione_ppto WHERE idrecibo = ?";
			$this->delete($sql, [$this->strLiquidacion]);

			$sqlCuenta = "SELECT cuentapres, fuente FROM tesoingresos_ica_det WHERE codigo = '04' AND concepto = 'P11' AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_ica_det WHERE codigo = '04' AND concepto = 'P11') ORDER BY concepto";
			$request = $this->select($sqlCuenta);
			$this->strCuentaPresu = $request['cuentapres'];
			$this->strFuentePresu = $request['fuente'];
			$fuente=0;

			$sql = "INSERT INTO tesoindustriaretencione_ppto(cuenta, idrecibo, valor, vigencia, tipo, ingreso, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
			$data = [
				$this->strCuentaPresu,
				$this->strLiquidacion,
				$this->intValorTotal,
				$this->strVigencia,
				'N',
				'P11',
				$this->strFuentePresu,
				'',
				$this->strSeccion['codigo'],
				'CSF', 
				'1'
			];
			$this->insert($sql,$data);

		}

		public function updateData(array $data){
			$this->intIdEditar = $data['idConsecutivo'];
			$this->strFecha = $data['fechaSolicitud'];
			$this->strTipoPeriodo = $data['tipoPeriodo'];
			$this->strMesPeriodo = $data['mesPeriodo'];
			$this->strCuentaBanco = $data['cuentaBanco'];
			$this->intValorTotal = (float)($data['valorTotal'] ?? 0);
			$this->strTerceroRecaudo = $data['terceroRecaudo'];
			$this->strObjeto = $data['objeto'];
			$this->strVigencia = $data['vigenciaPeriodo'];
			$this->intSanciones = (float)($data['valorSanciones'] ?? 0);
			$this->intIntereses = (float)($data['valorIntereses'] ?? 0);
			
			$sql="UPDATE tesoindustriaretenciones_cab SET fecha=?, periodo=?, mes=?, valor=?, tercero=?, banco=?, concepto=?, estado=?, vigencia=?, sanciones=?, intereses=? WHERE id = $this->intIdEditar";
			$request = $this->update($sql,[
				$this->strFecha,
				$this->strTipoPeriodo,
				$this->strMesPeriodo,
				$this->intValorTotal,
				$this->strTerceroRecaudo,
				$this->strCuentaBanco,
				$this->strObjeto,
				'S',
				$this->strVigencia,
				$this->intSanciones,
				$this->intIntereses
			]);
			return $request;
		}

		/**
		 * Opens the type 43 voucher draft that replaces the stored one; its
		 * lines are added and written by insertComprobanteDet().
		 */
		public function updateComprobanteCab(array $data){
			$this->intIdEditar = $data['idConsecutivo'];
			$this->strFecha = $data['fechaSolicitud'];
			$this->intValorTotal = (float)($data['valorTotal'] ?? 0);
			$this->strObjeto = $data['objeto'];
			

			\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open(
				new \Modules\Contabilidad\Comprobante\ComprobanteKey(43, (int) $this->intIdEditar),
				$this->strFecha,
				$this->strObjeto,
				replaces: true
			);
			return true;
		}

		public function selectEdit(int $intConsecutivo){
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

		public function selectSearch(int $intPaginas, int $intPaginaNow, string $strFechaInicial, string $strFechaFinal, string $strDocumento, string $intContrato, string $strDescripcion){
			$limit ="";
			$intInicio = ($intPaginaNow-1)*$intPaginas;
			if($intPaginas != 0){
				$limit = " LIMIT $intInicio,$intPaginas";
			}
			if($strDocumento != '' || $intContrato != '' || $strDescripcion != ''){
				$validaFechas = "";
			}else{
				$validaFechas = "AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'";
			}
			$sql = "SELECT *,DATE_FORMAT(fecha,'%d/%m/%Y') as fecha
			FROM tesoindustriaretenciones_cab
			WHERE estado != '' $validaFechas
			AND tercero LIKE '$strDocumento%' AND id LIKE '$intContrato%'
			AND concepto LIKE '$strDescripcion%'
			ORDER BY id DESC $limit";

			$sqlTotal = "SELECT count(*) as total
			FROM tesoindustriaretenciones_cab
			WHERE estado != '' $validaFechas
			AND tercero LIKE '$strDocumento%' AND id LIKE '$intContrato%'
			AND concepto LIKE '$strDescripcion%'
			ORDER BY id DESC $limit";
			

			$request = $this->select_all($sql);
			$totalRecords = $this->select($sqlTotal)['total'];
			foreach ($request as $key => $d) {
					$nombreR = getTercero($d["tercero"]);
					$request[$key]["nombre"] = $nombreR['nombre'];
				}
			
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

		public function selectId(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM tesoindustriaretenciones_cab WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            return $request;
        }

		/**
		 * Annuls the withholding and its type 43 voucher (header and lines,
		 * through VoucherStore, for $strUsuario).
		 *
		 * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when the voucher is refused
		 */
		public function updateAnular(int $intConsecutivo, string $strUsuario = ""){
			$this->intConsecutivo = $intConsecutivo;
			$request = $this->update("UPDATE tesoindustriaretenciones_cab SET estado = ? WHERE id = ?", ['N', $this->intConsecutivo]);
			$request = $this->update("UPDATE tesoindustriaretenciones_det SET estado = ? WHERE id_cab = ?", ['N', $this->intConsecutivo]);
			$con = \App\Database::mysqli();
			$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(43, (int) $this->intConsecutivo);
			if((new \Modules\Contabilidad\Comprobante\ComprobanteReader($con))->activeHeaderExists($voucherKey)){
				(new \Modules\Contabilidad\Comprobante\ComprobanteStore($con))->annul(
					$voucherKey,
					\Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario)
				);
			}
			$request = $this->delete("DELETE FROM tesoindustriaretencione_ppto WHERE idrecibo = ?", [$this->intConsecutivo]);
			return $request;
		}
	}
?>
