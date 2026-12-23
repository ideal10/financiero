<?php
	class OrdenarAprobarModel extends Mysql{
		private $strMes;
		private $nit;

		public function __construct(){
			parent::__construct();
		}

		public function orderData(array $detalle,string $strMes){
			$total = count($detalle);
			$arrCuentas = [];
			if($total > 0){
				$arrConfigBasica = configBasica();
				$this->nit = $arrConfigBasica['nit'];

				$arrGenerales = HelperNomina::getVariablesGenerales();
				$arrVariablesPago = HelperNomina::getVariablesPago();
				$arrVariablesPara = HelperNomina::getVariablesParafiscales();

				$arrSueldo = $this->getParametros($arrVariablesPago,"codigo","sueldo");
				$arrSueldoAprendiz = $this->getParametros($arrVariablesPago,"codigo","aprendiz_sena");
				$arrTransporte = $this->getParametros($arrVariablesPago,"codigo","aux_transporte");
				$arrAlimento = $this->getParametros($arrVariablesPago,"codigo","sub_alimentacion");
				
				$arrPensionEmpresa = $this->getParametros($arrVariablesPara,"codigo","pension_empleador");
				$arrPensionEmpleado = $this->getParametros($arrVariablesPara,"codigo","pension_empleado");
				$arrSaludEmpresa = $this->getParametros($arrVariablesPara,"codigo","salud_empleador");
				$arrSaludEmpleado = $this->getParametros($arrVariablesPara,"codigo","salud_empleado");
				$arrCcf = $this->getParametros($arrVariablesPara,"codigo","cajacompensacion");
				$arrArl = $this->getParametros($arrVariablesPara,"codigo","arp");
				$arrIcbf = $this->getParametros($arrVariablesPara,"codigo","icbf");
				$arrSena = $this->getParametros($arrVariablesPara,"codigo","sena");
				$arrEsap = $this->getParametros($arrVariablesPara,"codigo","esap");
				$arrInst = $this->getParametros($arrVariablesPara,"codigo","iti");

				for ($i=0; $i < $total ; $i++) {
					$det = $detalle[$i];
					$arrProvisiones = array_first(is_array($arrVariablesPago) ? array_filter($arrVariablesPago,fn($e) => $e['codigo'] == $det['tipo_pago']) : [])['provisiones'];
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
						if(isset($det['descuentos'])){$arrCuentas = $this->setDescuentos($arrCuentas,$det['descuentos'],$data,$strMes);}
					}

					//Otros pagos
					if($det['total'] > 0 && $det['tipo_pago'] != "01"){
						$resultado = 0;
						if(!empty($arrProvisiones)){
							$arrPagos = array_filter($detalle,fn($e) => $e['documento'] == $det['documento']);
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
						if(isset($det['descuentos'])){$arrCuentas = $this->setDescuentos($arrCuentas,$det['descuentos'],$data,$strMes);}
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

		public function setDescuentos($arrData,$arrDescuentos,$det,$strMes){
			foreach ($arrDescuentos as $desc) {
				$documento = $det['documento'];
				$cuenta="";
				$tipoRetencion = $desc['tipo_retencion'];
				if($desc['tipo_descuento'] =="DE"){
					$arrCuenta = $this->selectCuentaDescuento($desc['tipo_retencion'],$desc['modo_pago']);
					$cuenta = $arrCuenta['cuenta'];
					$documento = $arrCuenta['beneficiario'];
				}else{
					array_push($arrData,...$this->ordenarRetencion($desc,$det,$strMes));
					continue;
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

		private function getParametros($data,$llave,$llaveFiltro){
			$arrParametros = HelperNomina::getParametrosNomina();
			return array_first(is_array($data) ? array_filter($data,fn($e) => $e[$llave] == $arrParametros[$llaveFiltro]) : []);
		}

		private function selectCuentaDescuento($codigo,$medio="CSF"){
			if($medio =="CSF"){
				$sql = "SELECT DISTINCT T1.nombre,T1.beneficiario,T2.cuenta
					FROM humvariablesretenciones AS T1
					INNER JOIN humvariablesretenciones_det AS T2 ON T1.codigo = T2.codigo
					WHERE T1.codigo = '$codigo' AND T2.credito = 'S' ORDER BY T2.fechainicial LIMIT 1";
				$request = $this->select($sql);
			}else{
				$sql = "SELECT nombre,cuentacontable as cuenta FROM tesomediodepagossf WHERE id = '$codigo'";
				$request = $this->select($sql);
				$request['beneficiario'] = $this->nit;
			}
			return $request;
		}

		/**
		 * La retención de un empleado repartida entre las líneas de su
		 * parametrización, cada una con su concepto de ingreso.
		 *
		 * @throws \Modules\Tesoreria\RetencionPago\InvalidRetencionPago si la retención no existe o está mal parametrizada
		 */
		private function ordenarRetencion(array $desc,array $det,string $strMes): array{
			if($desc['valor'] <= 0){
				return [];
			}
			$con = \App\Database::mysqli();
			$retencion = \Modules\Tesoreria\RetencionPago\RetencionDefiniciones::forMysqli($con)->byCode((string) $desc['tipo_retencion']);
			if($retencion === null){
				throw new \Modules\Tesoreria\RetencionPago\InvalidRetencionPago("La retención ".$desc['tipo_retencion']." de la nómina no existe.");
			}
			\Modules\Tesoreria\RetencionPago\RetencionParametrizacionCheck::forMysqli($con)->assertUsable([$retencion],checksBudget: false);

			$arrData = [];
			$partes = \Modules\Tesoreria\RetencionPago\Reparto::of((float) $desc['valor'],$retencion->percentages(),100.0);
			foreach ($partes as $i => $valor) {
				if($valor > 0){
					$arrData[] = [
						"centro_costo"=>$det['centro_costo'],
						"documento"=>$det['documento'],
						"total"=>$valor,
						"tipo"=>$det['tipo'],
						"cod_pago"=>$det['cod_pago'],
						"detalle"=>$desc['descripcion']." mes de ".$strMes,
						"sector"=>"",
						"tipo_descuento"=>$desc['tipo_descuento'],
						"tipo_retencion"=>$retencion->lines[$i]->incomeConcept,
						"retencion"=>$retencion,
						"cuenta"=>"",
						"entidad"=>$this->nit != "" && $this->nit !="0" ? $this->nit : $det['documento'],
						"tercero"=>$det['documento'],
					];
				}
			}
			return $arrData;
		}
	}
?>
