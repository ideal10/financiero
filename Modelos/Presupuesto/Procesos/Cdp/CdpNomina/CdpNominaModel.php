<?php
class CdpNominaModel extends Mysql
{
	private $cedula;
	private $vigencia;
	private $versionGastos;
	private $versionFuentes;
	private $intVigenciaPago;
	private $intVigencia;
	private $medioPago;
	public $cacheSaldos = [];

	function __construct()
	{
		parent::__construct();
		$this->cedula = $_SESSION["cedulausu"];
		$this->intVigencia = date("Y");
		$this->versionGastos = getVersionGastosCcpet();
		$this->versionFuentes = getVersionFuentesCcpet();
		$this->medioPago = "CSF";
		$this->intVigenciaPago = 1;
	}

	public function get_tiposDeMovimiento()
	{
		$sql = "SELECT id, codigo, descripcion FROM tipo_movdocumentos WHERE estado='S' AND modulo = 3 AND (id='2' OR id='4') AND codigo = '01'";
		$data = $this->select_all($sql);
		return $data;
	}
	public function get_solicitudes()
	{
		$data = [];
		$sql = "SELECT consecutivo AS idSolicitud, id_nom AS idNomina, DATE_FORMAT(fecha,'%d/%m/%Y') as sFecha, descripcion AS sDescrip, consecutivo AS sConsec, vigencia AS sVigen
			FROM ccpet_solicitudnomina_cdp_cab
			WHERE estado = 'S'
			ORDER BY id DESC";
		$vSolic = $this->select_all($sql);
		foreach ($vSolic as &$solic) {
			if ($this->valida_exist_solicitud($solic["idSolicitud"])) {
				$dataArray = array(
					"solicitud" => $solic["idSolicitud"],
					"fecha" => $solic["sFecha"],
					"nomina" => $solic["idNomina"],
					"descripcion" => $solic["sDescrip"]
				);
				array_push($data, $dataArray);
			}
		}
		return $data;
	}

	private function valida_exist_solicitud($solic)
	{
		$sql = "SELECT * FROM hum_nom_cdp_rp WHERE solicitud = '$solic' AND cdp = 0 AND estado = 'S'";
		$data = $this->select($sql);
		return !empty($data);
	}
	
	public function saldoRubroGastoCcpetCache($parametros)
	{
		if (!isset($parametros['fuente']) || trim((string)$parametros['fuente']) === '') {
			return 0;
		}

		ksort($parametros);
		$key = md5(json_encode($parametros));

		if (!array_key_exists($key, $this->cacheSaldos)) {
			$this->cacheSaldos[$key] = saldoRubroGastoCcpet($parametros);
		}

		return $this->cacheSaldos[$key];
	} 

	public function get_data_solicitud($nomina, $vigenCDP)
	{
		$data = [];
		$maxVersion = $this->versionGastos;
		$id = 0;
		$sql = "UPDATE humnomina_det SET totaldev = devendias WHERE id_nom = ? AND detalle <> 'VACACIONES - SUELDO PERSONAL DE NOMINA'";
		$arrData = array($nomina);
		$this->update($sql, $arrData);
		$sql = "SELECT cedulanit, 
			SUM(totaldev) AS stotaldev, 
			SUM(saludemp) AS ssaludemp, 
			SUM(pensionemp) AS spensionemp, 
			SUM(cajacf) AS scajacf, 
			SUM(sena) AS ssena, 
			SUM(icbf) AS sicbf, 
			SUM(instecnicos) AS sinstecnicos, 
			SUM(esap) AS sesap, 
			SUM(arp) AS sarp, 
			cc, 
			tipopago, 
			idfuncionario, 
			seccion_presupuestal,
			vinculacion, 
			ptto_salario, 
			ptto_pago, 
			ptto_para, 
			bpin, 
			indicador_producto, 
			fuente,
			meta  
			FROM humnomina_det 
			WHERE id_nom = '$nomina' 
			GROUP BY idfuncionario, tipopago";
		$vliq = $this->select_all($sql);
		foreach ($vliq as &$liq) {
			$sqlPago = "SELECT * FROM hum_contratos_ptto_pagos WHERE contrato_id = {$liq['idfuncionario']} AND estado = 'S'";
			$arrFormasPago = $this->select_all($sqlPago);
			$nombre_funcionario = getNombreTercero($liq["cedulanit"]);
			if ($liq["stotaldev"] > 0) { // SALARIOS Y OTROS PAGOS
				$sueldo = $this->codigos_parametros('sueldo');
				if ($liq["tipopago"] == $sueldo) {
					$tipoCuenta = $this->tipo_cuenta($liq["vinculacion"], $liq["ptto_salario"]);
					$tipoGasto = $liq["ptto_salario"];
				} else {
					$tipoCuenta = $this->tipo_cuenta($liq["vinculacion"], $liq["ptto_pago"]);
					$tipoGasto = $liq["ptto_pago"];
				}
				$conceptoCuenta = $this->concepto_cuenta($liq["tipopago"], $tipoCuenta);
				$cuenta_presu = $this->cuenta_presupuestal($conceptoCuenta, $tipoCuenta);

				if ($tipoCuenta == 'IN' || $tipoCuenta == 'IT') {
					$vproyecto = $liq["bpin"];
					$vprogramatico = $liq["indicador_producto"];
					$vfuente = $liq["fuente"];
					$vmeta = $liq['meta'];
				} else {
					$fuentes = $this->get_data_fuentes($tipoGasto, '', '', $cuenta_presu);
					$vmeta = '';
					if (!empty($fuentes)) {
						$totalFuentes = count($fuentes);
						if ($totalFuentes == 1) {
							$vfuente = $fuentes[0]['codigo_fuente'];
						} else {
							$vfuente = '';
						}
					} else {
						$vfuente = '';
					}
					$vproyecto = $vprogramatico = '';
				}
				$nombre_cuentaP = $this->nombre_cuentaPresupuestal($cuenta_presu, $maxVersion);

				$id++;
				$saldoParametros = [
					"cuenta" => $cuenta_presu,
					"fuente" => $vfuente,
					"tipo_presupuesto" => $vproyecto != "" ? 3 : 1,
					"dependencia" => $liq['seccion_presupuestal'],
					"medio_pago" => $this->medioPago,
					"vig_gasto" => $this->intVigenciaPago,
					"bpin" => $vproyecto,
					"indicador" => $vprogramatico,
					"vigencia" => $vigenCDP,
					"meta" => $vmeta,
				];
				$id++;
				if (!empty($arrFormasPago)) {
					foreach ($arrFormasPago as $pago) {
						$nombre_seccionP = $this->nombre_seccionPresupuestal($pago["seccion"]);
						$porcentaje = $pago['porcentaje'] / 100;
						$valor = round((($liq["stotaldev"] * $porcentaje) / 100) * 100, 2);
						$saldoParametros['dependencia'] = $pago['seccion'];
						$dataArray = array(
							"id" => (int)($id  ?? 0),
							"idAux" => (int)($id  ?? 0),
							"documento" => $liq["cedulanit"] ?? "",
							"codFuncionario" => $liq["idfuncionario"] ?? "",
							"nomFuncionario" => $nombre_funcionario ?? "",
							"tipoPago" => $liq["tipopago"]  ?? "",
							"valor" => $valor  ?? 0,
							"seccionPresu" => $pago["seccion"] ?? "",
							"nombreSeccionP" => $nombre_seccionP ?? "",
							"centroCosto" => $pago["centro"] ?? "",
							"cuentaPresu" => $cuenta_presu ?? "",
							"NombreCuentaP" => $nombre_cuentaP ?? "",
							"proyecto" => $vproyecto ?? "",
							"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
							"programatico" => $vprogramatico ?? "",
							"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
							"meta"=>$liq['meta'],
							"fuente" => $vfuente ?? "",
							"tipoGasto" => $tipoGasto ?? "",
							//"saldo" => saldoRubroGastoCcpet($saldoParametros)  ?? 0,
							"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),

						);
						array_push($data, $dataArray);
					}
				} else {
					$nombre_seccionP = $this->nombre_seccionPresupuestal($liq["seccion_presupuestal"]);
					$dataArray = array(
						"id" => $id,
						"idAux" => $id,
						"documento" => $liq["cedulanit"],
						"codFuncionario" => $liq["idfuncionario"],
						"nomFuncionario" => $nombre_funcionario,
						"tipoPago" => $liq["tipopago"],
						"valor" => $liq["stotaldev"],
						"seccionPresu" => $liq["seccion_presupuestal"],
						"nombreSeccionP" => $nombre_seccionP,
						"centroCosto" => $liq["cc"],
						"cuentaPresu" => $cuenta_presu,
						"NombreCuentaP" => $nombre_cuentaP,
						"proyecto" => $vproyecto,
						"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
						"programatico" => $vprogramatico,
						"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
						"fuente" => $vfuente,
						"tipoGasto" => $tipoGasto,
						//"saldo" => saldoRubroGastoCcpet($saldoParametros),
						"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
						"meta"=>$liq['meta'],
					);
					array_push($data, $dataArray);
				}
			}

			$tipoCuenta = $this->tipo_cuenta($liq["vinculacion"], $liq["ptto_para"]);
			$tipoGasto = $liq["ptto_para"];
			if ($tipoCuenta == 'IN' || $tipoCuenta == 'IT') {
				$vproyecto = $liq["bpin"];
				$vprogramatico = $liq["indicador_producto"];
				$vfuente = $liq["fuente"];
				$nombre_proye = $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "";
				$nombre_programati =  $this->nombre_programatico($vprogramatico) ?? '';
			} else {
				$vproyecto = $vprogramatico = $nombre_proye = $nombre_programati = '';
			}

			if ($liq["ssaludemp"] > 0) { // SALUD EMPRESA
				$salud = $this->codigos_parametros('salud');
				$conceptoCuenta = $this->concepto_cuenta($salud, $tipoCuenta, 'N/A');
				$cuenta_presu = $this->cuenta_presupuestal($conceptoCuenta, $tipoCuenta);
				$nombre_cuentaP = $this->nombre_cuentaPresupuestal($cuenta_presu, $maxVersion);
				if ($tipoCuenta != 'IN' && $tipoCuenta != 'IT') {
					$fuentes = $this->get_data_fuentes($tipoGasto, '', '', $cuenta_presu);
					if (!empty($fuentes)) {
						$totalFuentes = count($fuentes);
						if ($totalFuentes == 1) {
							$vfuente = $fuentes[0]['codigo_fuente'];
						} else {
							$vfuente = '';
						}
					} else {
						$vfuente = '';
					}
				}
				$tpago = 'S' . $salud;
				$id++;
				$saldoParametros = [
					"cuenta" => $cuenta_presu,
					"fuente" => $vfuente,
					"tipo_presupuesto" => $vproyecto != "" ? 3 : 1,
					"dependencia" => $liq['seccion_presupuestal'],
					"medio_pago" => $this->medioPago,
					"vig_gasto" => $this->intVigenciaPago,
					"bpin" => $vproyecto,
					"indicador" => $vprogramatico,
					"vigencia" => $vigenCDP,
					"meta" => $liq['meta'],
				];
				if (!empty($arrFormasPago)) {
					foreach ($arrFormasPago as $pago) {
						$nombre_seccionP = $this->nombre_seccionPresupuestal($pago["seccion"]);
						$porcentaje = $pago['porcentaje'] / 100;
						$valor = round((($liq["ssaludemp"] * $porcentaje) / 100) * 100, 2);
						$saldoParametros['dependencia'] = $pago['seccion'];
						$dataArray = array(
							"id" => $id,
							"idAux" => $id,
							"documento" => $liq["cedulanit"],
							"codFuncionario" => $liq["idfuncionario"],
							"nomFuncionario" => $nombre_funcionario,
							"tipoPago" => $tpago,
							"valor" => $valor,
							"seccionPresu" => $pago["seccion"],
							"nombreSeccionP" => $nombre_seccionP,
							"centroCosto" => $pago["centro"],
							"cuentaPresu" => $cuenta_presu,
							"NombreCuentaP" => $nombre_cuentaP,
							"proyecto" => $vproyecto,
							"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
							"programatico" => $vprogramatico,
							"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
							"fuente" => $vfuente,
							"tipoGasto" => $tipoGasto,
							//"saldo" => saldoRubroGastoCcpet($saldoParametros),
							"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
							"meta" => $liq['meta'],
						);
						array_push($data, $dataArray);
					}
				} else {
					$nombre_seccionP = $this->nombre_seccionPresupuestal($liq["seccion_presupuestal"]);
					$dataArray = array(
						"id" => $id,
						"idAux" => $id,
						"documento" => $liq["cedulanit"],
						"codFuncionario" => $liq["idfuncionario"],
						"nomFuncionario" => $nombre_funcionario,
						"tipoPago" => $tpago,
						"valor" => $liq["ssaludemp"],
						"seccionPresu" => $liq["seccion_presupuestal"],
						"nombreSeccionP" => $nombre_seccionP,
						"centroCosto" => $liq["cc"],
						"cuentaPresu" => $cuenta_presu,
						"NombreCuentaP" => $nombre_cuentaP,
						"proyecto" => $vproyecto,
						"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
						"programatico" => $vprogramatico,
						"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
						"fuente" => $vfuente,
						"tipoGasto" => $tipoGasto,
						//"saldo" => saldoRubroGastoCcpet($saldoParametros),
						"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
						"meta" => $liq['meta'],
					);
					array_push($data, $dataArray);
				}
			}

			if ($liq["spensionemp"] > 0) { //PENSION EMPRESA
				$pension = $this->codigos_parametros('pension');
				$conceptoCuenta = $this->concepto_cuenta($pension, $tipoCuenta, 'privado');
				$cuenta_presu = $this->cuenta_presupuestal($conceptoCuenta, $tipoCuenta);
				$nombre_cuentaP = $this->nombre_cuentaPresupuestal($cuenta_presu, $maxVersion);
				if ($tipoCuenta != 'IN' && $tipoCuenta != 'IT') {
					$fuentes = $this->get_data_fuentes($tipoGasto, '', '', $cuenta_presu);
					if (!empty($fuentes)) {
						$totalFuentes = count($fuentes);
						if ($totalFuentes == 1) {
							$vfuente = $fuentes[0]['codigo_fuente'];
						} else {
							$vfuente = '';
						}
					} else {
						$vfuente = '';
					}
				}
				$tpago = 'P' . $pension;
				$id++;
				$saldoParametros = [
					"cuenta" => $cuenta_presu,
					"fuente" => $vfuente,
					"tipo_presupuesto" => $vproyecto != "" ? 3 : 1,
					"dependencia" => $liq['seccion_presupuestal'],
					"medio_pago" => $this->medioPago,
					"vig_gasto" => $this->intVigenciaPago,
					"bpin" => $vproyecto,
					"indicador" => $vprogramatico,
					"vigencia" => $vigenCDP,
					"meta" => $liq['meta'],
				];
				if (!empty($arrFormasPago)) {
					foreach ($arrFormasPago as $pago) {
						$nombre_seccionP = $this->nombre_seccionPresupuestal($pago["seccion"]);
						$porcentaje = $pago['porcentaje'] / 100;
						$valor = round((($liq["spensionemp"] * $porcentaje) / 100) * 100, 2);
						$saldoParametros['dependencia'] = $pago['seccion'];
						$dataArray = array(
							"id" => $id,
							"idAux" => $id,
							"documento" => $liq["cedulanit"],
							"codFuncionario" => $liq["idfuncionario"],
							"nomFuncionario" => $nombre_funcionario,
							"tipoPago" => $tpago,
							"valor" => $valor,
							"seccionPresu" => $pago["seccion"],
							"nombreSeccionP" => $nombre_seccionP,
							"centroCosto" => $pago["centro"],
							"cuentaPresu" => $cuenta_presu,
							"NombreCuentaP" => $nombre_cuentaP,
							"proyecto" => $vproyecto,
							"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
							"programatico" => $vprogramatico,
							"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
							"fuente" => $vfuente,
							"tipoGasto" => $tipoGasto,
							//"saldo" => saldoRubroGastoCcpet($saldoParametros),
							"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
							"meta" => $liq['meta'],
						);
						array_push($data, $dataArray);
					}
				} else {
					$nombre_seccionP = $this->nombre_seccionPresupuestal($liq["seccion_presupuestal"]);
					$dataArray = array(
						"id" => $id,
						"idAux" => $id,
						"documento" => $liq["cedulanit"],
						"codFuncionario" => $liq["idfuncionario"],
						"nomFuncionario" => $nombre_funcionario,
						"tipoPago" => $tpago,
						"valor" => $liq["spensionemp"],
						"seccionPresu" => $liq["seccion_presupuestal"],
						"nombreSeccionP" => $nombre_seccionP,
						"centroCosto" => $liq["cc"],
						"cuentaPresu" => $cuenta_presu,
						"NombreCuentaP" => $nombre_cuentaP,
						"proyecto" => $vproyecto,
						"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
						"programatico" => $vprogramatico,
						"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
						"fuente" => $vfuente,
						"tipoGasto" => $tipoGasto,
						//"saldo" => saldoRubroGastoCcpet($saldoParametros),
						"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
						"meta" => $liq['meta'],
					);
					array_push($data, $dataArray);
				}
			}

			if ($liq["sarp"] > 0) { //ARL
				$arl = $this->codigos_parametros('arl');
				$conceptoCuenta = $this->concepto_cuenta($arl, $tipoCuenta, 'N/A');
				$cuenta_presu = $this->cuenta_presupuestal($conceptoCuenta, $tipoCuenta);
				$nombre_cuentaP = $this->nombre_cuentaPresupuestal($cuenta_presu, $maxVersion);
				if ($tipoCuenta != 'IN' && $tipoCuenta != 'IT') {
					$fuentes = $this->get_data_fuentes($tipoGasto, '', '', $cuenta_presu);
					if (!empty($fuentes)) {
						$totalFuentes = count($fuentes);
						if ($totalFuentes == 1) {
							$vfuente = $fuentes[0]['codigo_fuente'];
						} else {
							$vfuente = '';
						}
					} else {
						$vfuente = '';
					}
				}
				$tpago = 'F' . $arl;
				$id++;
				$saldoParametros = [
					"cuenta" => $cuenta_presu,
					"fuente" => $vfuente,
					"tipo_presupuesto" => $vproyecto != "" ? 3 : 1,
					"dependencia" => $liq['seccion_presupuestal'],
					"medio_pago" => $this->medioPago,
					"vig_gasto" => $this->intVigenciaPago,
					"bpin" => $vproyecto,
					"indicador" => $vprogramatico,
					"vigencia" => $vigenCDP,
					"meta" => $liq['meta'],
				];
				if (!empty($arrFormasPago)) {
					foreach ($arrFormasPago as $pago) {
						$nombre_seccionP = $this->nombre_seccionPresupuestal($pago["seccion"]);
						$porcentaje = $pago['porcentaje'] / 100;
						$saldoParametros['dependencia'] = $pago['seccion'];
						$valor = round((($liq["sarp"] * $porcentaje) / 100) * 100, 2);
						$dataArray = array(
							"id" => $id,
							"idAux" => $id,
							"documento" => $liq["cedulanit"],
							"codFuncionario" => $liq["idfuncionario"],
							"nomFuncionario" => $nombre_funcionario,
							"tipoPago" => $tpago,
							"valor" => $valor,
							"seccionPresu" => $pago["seccion"],
							"nombreSeccionP" => $nombre_seccionP,
							"centroCosto" => $pago["centro"],
							"cuentaPresu" => $cuenta_presu,
							"NombreCuentaP" => $nombre_cuentaP,
							"proyecto" => $vproyecto,
							"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
							"programatico" => $vprogramatico,
							"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
							"fuente" => $vfuente,
							"tipoGasto" => $tipoGasto,
							//"saldo" => saldoRubroGastoCcpet($saldoParametros),
							"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
							"meta" => $liq['meta'],
						);
						array_push($data, $dataArray);
					}
				} else {
					$nombre_seccionP = $this->nombre_seccionPresupuestal($liq["seccion_presupuestal"]);
					$dataArray = array(
						"id" => $id,
						"idAux" => $id,
						"documento" => $liq["cedulanit"],
						"codFuncionario" => $liq["idfuncionario"],
						"nomFuncionario" => $nombre_funcionario,
						"tipoPago" => $tpago,
						"valor" => $liq["sarp"],
						"seccionPresu" => $liq["seccion_presupuestal"],
						"nombreSeccionP" => $nombre_seccionP,
						"centroCosto" => $liq["cc"],
						"cuentaPresu" => $cuenta_presu,
						"NombreCuentaP" => $nombre_cuentaP,
						"proyecto" => $vproyecto,
						"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
						"programatico" => $vprogramatico,
						"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
						"fuente" => $vfuente,
						"tipoGasto" => $tipoGasto,
						//"saldo" => saldoRubroGastoCcpet($saldoParametros),
						"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
						"meta" => $liq['meta'],
					);
					array_push($data, $dataArray);
				}
			}

			if ($liq["scajacf"] > 0) { //CCF
				$ccf = $this->codigos_parametros('ccf');
				$conceptoCuenta = $this->concepto_cuenta($ccf, $tipoCuenta, 'N/A');
				$cuenta_presu = $this->cuenta_presupuestal($conceptoCuenta, $tipoCuenta);
				$nombre_cuentaP = $this->nombre_cuentaPresupuestal($cuenta_presu, $maxVersion);
				if ($tipoCuenta != 'IN' && $tipoCuenta != 'IT') {
					$fuentes = $this->get_data_fuentes($tipoGasto, '', '', $cuenta_presu);
					if (!empty($fuentes)) {
						$totalFuentes = count($fuentes);
						if ($totalFuentes == 1) {
							$vfuente = $fuentes[0]['codigo_fuente'];
						} else {
							$vfuente = '';
						}
					} else {
						$vfuente = '';
					}
				}
				$tpago = 'F' . $ccf;
				$id++;
				$saldoParametros = [
					"cuenta" => $cuenta_presu,
					"fuente" => $vfuente,
					"tipo_presupuesto" => $vproyecto != "" ? 3 : 1,
					"dependencia" => $liq['seccion_presupuestal'],
					"medio_pago" => $this->medioPago,
					"vig_gasto" => $this->intVigenciaPago,
					"bpin" => $vproyecto,
					"indicador" => $vprogramatico,
					"vigencia" => $vigenCDP,
					"meta" => $liq['meta'],
				];
				if (!empty($arrFormasPago)) {
					foreach ($arrFormasPago as $pago) {
						$nombre_seccionP = $this->nombre_seccionPresupuestal($pago["seccion"]);
						$porcentaje = $pago['porcentaje'] / 100;
						$saldoParametros['dependencia'] = $pago['seccion'];
						$valor = round((($liq["scajacf"] * $porcentaje) / 100) * 100, 2);
						$dataArray = array(
							"id" => $id,
							"idAux" => $id,
							"documento" => $liq["cedulanit"],
							"codFuncionario" => $liq["idfuncionario"],
							"nomFuncionario" => $nombre_funcionario,
							"tipoPago" => $tpago,
							"valor" => $valor,
							"seccionPresu" => $pago["seccion"],
							"nombreSeccionP" => $nombre_seccionP,
							"centroCosto" => $pago["centro"],
							"cuentaPresu" => $cuenta_presu,
							"NombreCuentaP" => $nombre_cuentaP,
							"proyecto" => $vproyecto,
							"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
							"programatico" => $vprogramatico,
							"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
							"fuente" => $vfuente,
							"tipoGasto" => $tipoGasto,
							//"saldo" => saldoRubroGastoCcpet($saldoParametros),
							"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
							"meta" => $liq['meta'],
						);
						array_push($data, $dataArray);
					}
				} else {
					$nombre_seccionP = $this->nombre_seccionPresupuestal($liq["seccion_presupuestal"]);
					$dataArray = array(
						"id" => $id,
						"idAux" => $id,
						"documento" => $liq["cedulanit"],
						"codFuncionario" => $liq["idfuncionario"],
						"nomFuncionario" => $nombre_funcionario,
						"tipoPago" => $tpago,
						"valor" => $liq["scajacf"],
						"seccionPresu" => $liq["seccion_presupuestal"],
						"nombreSeccionP" => $nombre_seccionP,
						"centroCosto" => $liq["cc"],
						"cuentaPresu" => $cuenta_presu,
						"NombreCuentaP" => $nombre_cuentaP,
						"proyecto" => $vproyecto,
						"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
						"programatico" => $vprogramatico,
						"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
						"fuente" => $vfuente,
						"tipoGasto" => $tipoGasto,
						//"saldo" => saldoRubroGastoCcpet($saldoParametros),
						"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
						"meta" => $liq['meta'],
					);
					array_push($data, $dataArray);
				}
			}

			if ($liq["sicbf"] > 0) { //ICBF
				$icbf = $this->codigos_parametros('icbf');
				$conceptoCuenta = $this->concepto_cuenta($icbf, $tipoCuenta, 'N/A');
				$cuenta_presu = $this->cuenta_presupuestal($conceptoCuenta, $tipoCuenta);
				$nombre_cuentaP = $this->nombre_cuentaPresupuestal($cuenta_presu, $maxVersion);
				if ($tipoCuenta != 'IN' && $tipoCuenta != 'IT') {
					$fuentes = $this->get_data_fuentes($tipoGasto, '', '', $cuenta_presu);
					if (!empty($fuentes)) {
						$totalFuentes = count($fuentes);
						if ($totalFuentes == 1) {
							$vfuente = $fuentes[0]['codigo_fuente'];
						} else {
							$vfuente = '';
						}
					} else {
						$vfuente = '';
					}
				}
				$tpago = 'F' . $icbf;
				$id++;
				$saldoParametros = [
					"cuenta" => $cuenta_presu,
					"fuente" => $vfuente,
					"tipo_presupuesto" => $vproyecto != "" ? 3 : 1,
					"dependencia" => $liq['seccion_presupuestal'],
					"medio_pago" => $this->medioPago,
					"vig_gasto" => $this->intVigenciaPago,
					"bpin" => $vproyecto,
					"indicador" => $vprogramatico,
					"vigencia" => $vigenCDP,
					"meta" => $liq['meta'],
				];
				if (!empty($arrFormasPago)) {
					foreach ($arrFormasPago as $pago) {
						$nombre_seccionP = $this->nombre_seccionPresupuestal($pago["seccion"]);
						$porcentaje = $pago['porcentaje'] / 100;
						$saldoParametros['dependencia'] = $pago['seccion'];
						$valor = round((($liq["sicbf"] * $porcentaje) / 100) * 100, 2);
						$dataArray = array(
							"id" => $id,
							"idAux" => $id,
							"documento" => $liq["cedulanit"],
							"codFuncionario" => $liq["idfuncionario"],
							"nomFuncionario" => $nombre_funcionario,
							"tipoPago" => $tpago,
							"valor" => $valor,
							"seccionPresu" => $pago["seccion"],
							"nombreSeccionP" => $nombre_seccionP,
							"centroCosto" => $pago["centro"],
							"cuentaPresu" => $cuenta_presu,
							"NombreCuentaP" => $nombre_cuentaP,
							"proyecto" => $vproyecto,
							"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
							"programatico" => $vprogramatico,
							"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
							"fuente" => $vfuente,
							"tipoGasto" => $tipoGasto,
							//"saldo" => saldoRubroGastoCcpet($saldoParametros),
							"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
							"meta" => $liq['meta'],
						);
						array_push($data, $dataArray);
					}
				} else {
					$nombre_seccionP = $this->nombre_seccionPresupuestal($liq["seccion_presupuestal"]);
					$dataArray = array(
						"id" => $id,
						"idAux" => $id,
						"documento" => $liq["cedulanit"],
						"codFuncionario" => $liq["idfuncionario"],
						"nomFuncionario" => $nombre_funcionario,
						"tipoPago" => $tpago,
						"valor" => $liq["sicbf"],
						"seccionPresu" => $liq["seccion_presupuestal"],
						"nombreSeccionP" => $nombre_seccionP,
						"centroCosto" => $liq["cc"],
						"cuentaPresu" => $cuenta_presu,
						"NombreCuentaP" => $nombre_cuentaP,
						"proyecto" => $vproyecto,
						"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
						"programatico" => $vprogramatico,
						"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
						"fuente" => $vfuente,
						"tipoGasto" => $tipoGasto,
						//"saldo" => saldoRubroGastoCcpet($saldoParametros),
						"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
						"meta" => $liq['meta'],
					);
					array_push($data, $dataArray);
				}
			}

			if ($liq["ssena"] > 0) { //SENA
				$sena = $this->codigos_parametros('sena');
				$conceptoCuenta = $this->concepto_cuenta($sena, $tipoCuenta, 'N/A');
				$cuenta_presu = $this->cuenta_presupuestal($conceptoCuenta, $tipoCuenta);
				$nombre_cuentaP = $this->nombre_cuentaPresupuestal($cuenta_presu, $maxVersion);
				if ($tipoCuenta != 'IN' && $tipoCuenta != 'IT') {
					$fuentes = $this->get_data_fuentes($tipoGasto, '', '', $cuenta_presu);
					if (!empty($fuentes)) {
						$totalFuentes = count($fuentes);
						if ($totalFuentes == 1) {
							$vfuente = $fuentes[0]['codigo_fuente'];
						} else {
							$vfuente = '';
						}
					} else {
						$vfuente = '';
					}
				}
				$tpago = 'F' . $sena;
				$id++;
				$saldoParametros = [
					"cuenta" => $cuenta_presu,
					"fuente" => $vfuente,
					"tipo_presupuesto" => $vproyecto != "" ? 3 : 1,
					"dependencia" => $liq['seccion_presupuestal'],
					"medio_pago" => $this->medioPago,
					"vig_gasto" => $this->intVigenciaPago,
					"bpin" => $vproyecto,
					"indicador" => $vprogramatico,
					"vigencia" => $vigenCDP,
					"meta" => $liq['meta'],
				];
				if (!empty($arrFormasPago)) {
					foreach ($arrFormasPago as $pago) {
						$nombre_seccionP = $this->nombre_seccionPresupuestal($pago["seccion"]);
						$porcentaje = $pago['porcentaje'] / 100;
						$saldoParametros['dependencia'] = $pago['seccion'];
						$valor = round((($liq["ssena"] * $porcentaje) / 100) * 100, 2);
						$dataArray = array(
							"id" => $id,
							"idAux" => $id,
							"documento" => $liq["cedulanit"],
							"codFuncionario" => $liq["idfuncionario"],
							"nomFuncionario" => $nombre_funcionario,
							"tipoPago" => $tpago,
							"valor" => $valor,
							"seccionPresu" => $pago["seccion"],
							"nombreSeccionP" => $nombre_seccionP,
							"centroCosto" => $pago["centro"],
							"cuentaPresu" => $cuenta_presu,
							"NombreCuentaP" => $nombre_cuentaP,
							"proyecto" => $vproyecto,
							"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
							"programatico" => $vprogramatico,
							"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
							"fuente" => $vfuente,
							"tipoGasto" => $tipoGasto,
							//"saldo" => saldoRubroGastoCcpet($saldoParametros),
							"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
							"meta" => $liq['meta'],
						);
						array_push($data, $dataArray);
					}
				} else {
					$nombre_seccionP = $this->nombre_seccionPresupuestal($liq["seccion_presupuestal"]);
					$dataArray = array(
						"id" => $id,
						"idAux" => $id,
						"documento" => $liq["cedulanit"],
						"codFuncionario" => $liq["idfuncionario"],
						"nomFuncionario" => $nombre_funcionario,
						"tipoPago" => $tpago,
						"valor" => $liq["ssena"],
						"seccionPresu" => $liq["seccion_presupuestal"],
						"nombreSeccionP" => $nombre_seccionP,
						"centroCosto" => $liq["cc"],
						"cuentaPresu" => $cuenta_presu,
						"NombreCuentaP" => $nombre_cuentaP,
						"proyecto" => $vproyecto,
						"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
						"programatico" => $vprogramatico,
						"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
						"fuente" => $vfuente,
						"tipoGasto" => $tipoGasto,
						//"saldo" => saldoRubroGastoCcpet($saldoParametros),
						"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
						"meta" => $liq['meta'],
					);
					array_push($data, $dataArray);
				}
			}

			if ($liq["sinstecnicos"] > 0) { //INSTEC
				$instec = $this->codigos_parametros('instec');
				$conceptoCuenta = $this->concepto_cuenta($instec, $tipoCuenta, 'N/A');
				$cuenta_presu = $this->cuenta_presupuestal($conceptoCuenta, $tipoCuenta);
				$nombre_cuentaP = $this->nombre_cuentaPresupuestal($cuenta_presu, $maxVersion);
				if ($tipoCuenta != 'IN' && $tipoCuenta != 'IT') {
					$fuentes = $this->get_data_fuentes($tipoGasto, '', '', $cuenta_presu);
					if (!empty($fuentes)) {
						$totalFuentes = count($fuentes);
						if ($totalFuentes == 1) {
							$vfuente = $fuentes[0]['codigo_fuente'];
						} else {
							$vfuente = '';
						}
					} else {
						$vfuente = '';
					}
				}
				$tpago = 'F' . $instec;
				$id++;
				$saldoParametros = [
					"cuenta" => $cuenta_presu,
					"fuente" => $vfuente,
					"tipo_presupuesto" => $vproyecto != "" ? 3 : 1,
					"dependencia" => $liq['seccion_presupuestal'],
					"medio_pago" => $this->medioPago,
					"vig_gasto" => $this->intVigenciaPago,
					"bpin" => $vproyecto,
					"indicador" => $vprogramatico,
					"vigencia" => $vigenCDP,
					"meta" => $liq['meta'],
				];
				if (!empty($arrFormasPago)) {
					foreach ($arrFormasPago as $pago) {
						$nombre_seccionP = $this->nombre_seccionPresupuestal($pago["seccion"]);
						$porcentaje = $pago['porcentaje'] / 100;
						$saldoParametros['dependencia'] = $pago['seccion'];
						$valor = round((($liq["sinstecnicos"] * $porcentaje) / 100) * 100, 2);
						$dataArray = array(
							"id" => $id,
							"idAux" => $id,
							"documento" => $liq["cedulanit"],
							"codFuncionario" => $liq["idfuncionario"],
							"nomFuncionario" => $nombre_funcionario,
							"tipoPago" => $tpago,
							"valor" => $valor,
							"seccionPresu" => $pago["seccion"],
							"nombreSeccionP" => $nombre_seccionP,
							"centroCosto" => $pago["centro"],
							"cuentaPresu" => $cuenta_presu,
							"NombreCuentaP" => $nombre_cuentaP,
							"proyecto" => $vproyecto,
							"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
							"programatico" => $vprogramatico,
							"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
							"fuente" => $vfuente,
							"tipoGasto" => $tipoGasto,
							//"saldo" => saldoRubroGastoCcpet($saldoParametros),
							"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
							"meta" => $liq['meta'],
						);
						array_push($data, $dataArray);
					}
				} else {
					$nombre_seccionP = $this->nombre_seccionPresupuestal($liq["seccion_presupuestal"]);
					$dataArray = array(
						"id" => $id,
						"idAux" => $id,
						"documento" => $liq["cedulanit"],
						"codFuncionario" => $liq["idfuncionario"],
						"nomFuncionario" => $nombre_funcionario,
						"tipoPago" => $tpago,
						"valor" => $liq["sinstecnicos"],
						"seccionPresu" => $liq["seccion_presupuestal"],
						"nombreSeccionP" => $nombre_seccionP,
						"centroCosto" => $liq["cc"],
						"cuentaPresu" => $cuenta_presu,
						"NombreCuentaP" => $nombre_cuentaP,
						"proyecto" => $vproyecto,
						"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
						"programatico" => $vprogramatico,
						"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
						"fuente" => $vfuente,
						"tipoGasto" => $tipoGasto,
						//"saldo" => saldoRubroGastoCcpet($saldoParametros),
						"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
						"meta" => $liq['meta'],
					);
					array_push($data, $dataArray);
				}
			}

			if ($liq["sesap"] > 0) { //ESAP
				$esap = $this->codigos_parametros('esap');
				$conceptoCuenta = $this->concepto_cuenta($esap, $tipoCuenta, 'N/A');
				$cuenta_presu = $this->cuenta_presupuestal($conceptoCuenta, $tipoCuenta);
				$nombre_cuentaP = $this->nombre_cuentaPresupuestal($cuenta_presu, $maxVersion);
				if ($tipoCuenta != 'IN' && $tipoCuenta != 'IT') {
					$fuentes = $this->get_data_fuentes($tipoGasto, '', '', $cuenta_presu);
					if (!empty($fuentes)) {
						$totalFuentes = count($fuentes);
						if ($totalFuentes == 1) {
							$vfuente = $fuentes[0]['codigo_fuente'];
						} else {
							$vfuente = '';
						}
					} else {
						$vfuente = '';
					}
				}
				$tpago = 'F' . $esap;
				$id++;
				$saldoParametros = [
					"cuenta" => $cuenta_presu,
					"fuente" => $vfuente,
					"tipo_presupuesto" => $vproyecto != "" ? 3 : 1,
					"dependencia" => $liq['seccion_presupuestal'],
					"medio_pago" => $this->medioPago,
					"vig_gasto" => $this->intVigenciaPago,
					"bpin" => $vproyecto,
					"indicador" => $vprogramatico,
					"vigencia" => $vigenCDP,
					"meta" => $liq['meta'],
				];
				if (!empty($arrFormasPago)) {
					foreach ($arrFormasPago as $pago) {
						$nombre_seccionP = $this->nombre_seccionPresupuestal($pago["seccion"]);
						$porcentaje = $pago['porcentaje'] / 100;
						$saldoParametros['dependencia'] = $pago['seccion'];
						$valor = round((($liq["sesap"] * $porcentaje) / 100) * 100, 2);
						$dataArray = array(
							"id" => $id,
							"idAux" => $id,
							"documento" => $liq["cedulanit"],
							"codFuncionario" => $liq["idfuncionario"],
							"nomFuncionario" => $nombre_funcionario,
							"tipoPago" => $tpago,
							"valor" => $valor,
							"seccionPresu" => $pago["seccion"],
							"nombreSeccionP" => $nombre_seccionP,
							"centroCosto" => $pago["centro"],
							"cuentaPresu" => $cuenta_presu,
							"NombreCuentaP" => $nombre_cuentaP,
							"proyecto" => $vproyecto,
							"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
							"programatico" => $vprogramatico,
							"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
							"fuente" => $vfuente,
							"tipoGasto" => $tipoGasto,
							//"saldo" => saldoRubroGastoCcpet($saldoParametros),
							"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
							"meta" => $liq['meta'],
						);
						array_push($data, $dataArray);
					}
				} else {
					$nombre_seccionP = $this->nombre_seccionPresupuestal($liq["seccion_presupuestal"]);
					$dataArray = array(
						"id" => $id,
						"idAux" => $id,
						"documento" => $liq["cedulanit"],
						"codFuncionario" => $liq["idfuncionario"],
						"nomFuncionario" => $nombre_funcionario,
						"tipoPago" => $tpago,
						"valor" => $liq["sesap"],
						"seccionPresu" => $liq["seccion_presupuestal"],
						"nombreSeccionP" => $nombre_seccionP,
						"centroCosto" => $liq["cc"],
						"cuentaPresu" => $cuenta_presu,
						"NombreCuentaP" => $nombre_cuentaP,
						"proyecto" => $vproyecto,
						"nombreProyecto" => $this->nombre_proyecto($vproyecto, $vigenCDP) ?? "",
						"programatico" => $vprogramatico,
						"nombreProgramatico" => $this->nombre_programatico($vprogramatico) ?? "",
						"fuente" => $vfuente,
						"tipoGasto" => $tipoGasto,
						//"saldo" => saldoRubroGastoCcpet($saldoParametros),
						"saldo" => $this->saldoRubroGastoCcpetCache($saldoParametros),
						"meta" => $liq['meta'],
					);
					array_push($data, $dataArray);
				}
			}
		}
		return $data;
	}

	private function cuenta_presupuestal($concepto, $tipo)
	{
		$sql = "SELECT cuenta_p FROM ccpetcuentas_concepto_contable WHERE concepto_nom = '$concepto' AND tipo = '$tipo' AND estado = 'S'";
		$data = $this->select($sql);
		return $data['cuenta_p'];
	}

	private function nombre_cuentaPresupuestal($cuenta, $maxVersion)
	{

		$sql = "SELECT nombre FROM cuentasccpet WHERE codigo = '$cuenta' AND version = '$maxVersion'";
		$data = $this->select($sql);
		return $data['nombre'];
	}

	private function nombre_seccionPresupuestal($codigo)
	{
		$sql = "SELECT nombre FROM pptoseccion_presupuestal WHERE id_seccion_presupuestal = '$codigo'";
		$data = $this->select($sql);
		return $data['nombre'];
	}

	private function nombre_proyecto($codigo, $vigen)
	{
		$sql = "SELECT nombre FROM ccpproyectospresupuesto WHERE codigo = '$codigo' AND vigencia = '$vigen'";
		$data = $this->select($sql);
		return $data['nombre'];
	}
	private function nombre_programatico($codigo)
	{
		$sql = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$codigo'";
		$data = $this->select($sql);
		return $data['indicador_producto'];
	}

	private function concepto_cuenta($tipo, $tpresu, $sector = '')
	{
		switch ($tpresu) {
			case 'F':
				$valBusqueda1 = $valBusqueda2 = 'funcionamiento';
				break;
			case 'FT':
				$valBusqueda1 = 'funtemporal';
				$valBusqueda2 = 'funcionamientotemp';
				break;
			case 'IN':
				$valBusqueda1 = $valBusqueda2 = 'inversion';
				break;
			case 'IT':
				$valBusqueda1 = 'invtemporal';
				$valBusqueda2 = 'inversiontemp';
				break;
			case 'CP':
				$valBusqueda1 = $valBusqueda2 = 'gastoscomerc';
				break;
			case 'CT':
				$valBusqueda1 = 'gastoscomerctemporal';
				$valBusqueda2 = 'gastoscomerctemp';
				break;
		}
		if ($sector == '') {
			$sql = "SELECT $valBusqueda1 FROM ccpethumvariables WHERE codigo = '$tipo'";
			$data = $this->select($sql);
			return $data[$valBusqueda1];
		} else {
			$sql = "SELECT $valBusqueda2 FROM humparafiscalesccpet_det WHERE codigo = '$tipo' AND sector = '$sector'";
			$data = $this->select($sql);
			return $data[$valBusqueda2];
		}
	}
	public function get_data_fuentes($tipoGasto, $proyecto, $programatico, $cuentaPresu,$meta="")
	{
		$fuentes = []; //logContabilidad("verificarcdp", ['tipoGasto'=>$tipoGasto], 'cdpnomina');
		$maxFuente = $this->versionFuentes;
		switch ($tipoGasto) {
			case 'G':
			case 'F':
				$sql = "SELECT ccp_f.codigo_fuente, ccp_f.nombre FROM ccpet_fuentes_cuipo AS ccp_f, ccpetinicialgastosfun AS ccp_g_i WHERE ccp_f.version = '$maxFuente' AND ccp_f.codigo_fuente = ccp_g_i.fuente AND ccp_g_i.cuenta = '$cuentaPresu' AND ccp_g_i.valor > 0 GROUP BY ccp_f.codigo_fuente";
				$cuentaAd = "AND ccp_ad.cuenta LIKE '%$cuentaPresu%'";
				$cuentaCred = "AND ccp_cred.cuenta LIKE '%$cuentaPresu%'";
				break;
			case 'I':
				$meta = $meta !="" && $meta != 0 ? " AND cpp_g_i_d.metas = '$meta'" : "";
				$sql = "SELECT ccp_f.codigo_fuente, ccp_f.nombre 
				FROM ccpet_fuentes_cuipo AS ccp_f, ccpproyectospresupuesto AS ccp_g_i, ccpproyectospresupuesto_presupuesto AS cpp_g_i_d 
				WHERE ccp_f.version = '$maxFuente' AND ccp_f.codigo_fuente = cpp_g_i_d.id_fuente AND ccp_g_i.codigo = '$proyecto' 
				AND (cpp_g_i_d.valorcsf > 0 OR cpp_g_i_d.valorssf > 0) AND cpp_g_i_d.indicador_producto = '$programatico' $meta
				AND ccp_g_i.id = cpp_g_i_d.codproyecto GROUP BY ccp_f.codigo_fuente";

				$cuentaAd = '';
				$cuentaCred = '';
				break;
		}
		$data = $this->select_all($sql);
		if (is_array($data)) {
			foreach ($data as $fila) {
				$codigoFuente = $fila['codigo_fuente'];
				if (!isset($fuentes[$codigoFuente])) {
					$fuentes[$codigoFuente] = $fila;
				}
			}
		}

		$sqlrAd = "SELECT ccp_f.codigo_fuente, ccp_f.nombre FROM ccpet_fuentes_cuipo AS ccp_f, ccpet_adiciones AS ccp_ad WHERE ccp_f.version = '$maxFuente' AND ccp_f.codigo_fuente = ccp_ad.fuente $cuentaAd AND ccp_ad.bpim LIKE '%$proyecto%' AND ccp_ad.programatico LIKE '%$programatico%' GROUP BY ccp_f.codigo_fuente";
		$data = $this->select_all($sqlrAd);
		if (is_array($data)) {
			foreach ($data as $fila) {
				$codigoFuente = $fila['codigo_fuente'];
				if (!isset($fuentes[$codigoFuente])) {
					$fuentes[$codigoFuente] = $fila;
				}
			}
		}

		$sqlrCred = "SELECT ccp_f.codigo_fuente, ccp_f.nombre FROM ccpet_fuentes_cuipo AS ccp_f, ccpet_traslados AS ccp_cred WHERE ccp_f.version = '$maxFuente' AND ccp_cred.tipo = 'C' AND ccp_f.codigo_fuente = ccp_cred.fuente $cuentaCred AND ccp_cred.bpim LIKE '%$proyecto' AND ccp_cred.programatico LIKE '%$programatico%' GROUP BY ccp_f.codigo_fuente";
		$data = $this->select_all($sqlrCred);
		if (is_array($data)) {
			foreach ($data as $fila) {
				$codigoFuente = $fila['codigo_fuente'];
				if (!isset($fuentes[$codigoFuente])) {
					$fuentes[$codigoFuente] = $fila;
				}
			}
		}
		return array_values($fuentes);
	}
	private function tipo_cuenta($tipo_vincula, $tipopago)
	{
		if ($tipo_vincula == 'P') {
			if ($tipopago == 'F') {
				$tipoD = 'F';
			} elseif ($tipopago == 'I') {
				$tipoD = 'IN';
			} else {
				$tipoD = 'CP';
			}
		} else {
			if ($tipopago == 'F') {
				$tipoD = 'FT';
			} elseif ($tipopago == 'I') {
				$tipoD = 'IT';
			} else {
				$tipoD = 'CT';
			}
		}
		return $tipoD;
	}
	private function codigos_parametros($tipo)
	{
		switch ($tipo) {
			case 'sueldo':
				$valBusqueda = 'sueldo';
				break;
			case 'salud':
				$valBusqueda = 'salud_empleador';
				break;
			case 'pension':
				$valBusqueda = 'pension_empleador';
				break;
			case 'arl':
				$valBusqueda = 'arp';
				break;
			case 'ccf':
				$valBusqueda = 'cajacompensacion';
				break;
			case 'icbf':
				$valBusqueda = 'icbf';
				break;
			case 'sena':
				$valBusqueda = 'sena';
				break;
			case 'instec':
				$valBusqueda = 'iti';
				break;
			case 'esap':
				$valBusqueda = 'esap';
				break;
		}
		$sql = "SELECT $valBusqueda FROM humparametrosliquida";
		$data = $this->select($sql);
		return $data[$valBusqueda];
	}

	private function get_search_consecutivo()
	{
		$sql = "SELECT MAX(consvigencia) AS consecutivo FROM ccpetcdp WHERE vigencia = '$this->vigencia'";
		$data = $this->select($sql);
		return $data["consecutivo"];
	}

	private function get_divipola()
	{
		$sql = "SELECT  depto, mnpio FROM configbasica ";
		$data = $this->select($sql);
		return $data["depto"] . $data["mnpio"];
	}

	/* Create data */
	public function insert_cab($data, $items, $items_aux){
		$this->vigencia = explode("-", $data['fecha'])[0];
		$consecutivo = $this->get_search_consecutivo() + 1;
		$sql = "INSERT INTO ccpetcdp (vigencia, consvigencia, fecha, valor, estado, solicita, objeto, saldo, tipo_mov, user) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
		$cab = [
			$this->vigencia,
			$consecutivo,
			$data["fecha"],
			$data["valor"],
			"S",
			$data["solicitante"],
			$data["objeto"],
			$data["valor"],
			"201",
			$_SESSION['nickusu']
		];

		$id = $this->insert($sql, $cab);

		if ($id > 0) {
			$cons_t = $this->get_search_consecutivo();
			$this->insert_items($items, $cons_t);
			$this->insert_items_aux($items_aux, $cons_t);
			$this->update_solicitud($data["solicitud"], $cons_t);
		} else {
			$cons_t = $id;
		}
		return $cons_t;
	}

	private function insert_items($items, $consecutivo)
	{
		$divipola = $this->get_divipola();
		$sql = "INSERT INTO ccpetcdp_detalle (vigencia, consvigencia, cuenta, productoservicio, fuente, valor, estado, saldo, saldo_liberado, 
		tipo_mov, indicador_producto, medio_pago, proyecto, codigo_vigenciag, codigo_politicap, bpim, seccion_presupuestal, tipo_gasto, divipola, 
		chip, area, detalle_sectorial,meta) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
		foreach ($items as $item) {
			if ($item["tipoGasto"] == 'F') {
				$tipoGasto = "Funcionamiento";
			} else if ($item["tipoGasto"] == 'I') {
				$tipoGasto = "Inversion";
			} else {
				$tipoGasto = "Gastos de opera";
			}

			$data = [
				$this->vigencia,
				$consecutivo,
				$item["cuentaPresu"],
				"",
				$item["fuente"],
				$item["valor"],
				"S",
				$item["valor"],
				0,
				"201",
				$item["programatico"],
				$this->medioPago,
				"",
				"1",
				"",
				$item["proyecto"],
				$item["seccionPresu"],
				$tipoGasto,
				$divipola,
				"1",
				"",
				"",
				$item['meta'] ?? ''
			];
			$this->insert($sql, $data);
		}
	}

	private function insert_items_aux($items, $consecutivo)
	{
		$sql = "INSERT INTO ccpetcdp_proyecto_aux (vigencia, consvigencia, id, idAux, documento, codFuncionario, nomFuncionario, tipoPago, valor, seccionPresu, centroCosto, cuentaPresu, proyecto, programatico, fuente, tipoGasto,meta) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
		foreach ($items as $item) {
			$data = [
				$this->vigencia,
				$consecutivo,
				$item["id"],
				$item["idAux"],
				$item["documento"],
				$item["codFuncionario"],
				$item["nomFuncionario"],
				$item["tipoPago"],
				$item["valor"],
				$item["seccionPresu"],
				$item["centroCosto"],
				$item["cuentaPresu"],
				$item["proyecto"],
				$item["programatico"],
				$item["fuente"],
				$item["tipoGasto"],
				$item['meta'] ?? ''
			];
			$this->insert($sql, $data);
		}
	}

	private function update_solicitud($solicitud, $cdpid)
	{
		$sql = "UPDATE hum_nom_cdp_rp SET cdp = ? WHERE solicitud = $solicitud";
		$resp = $this->update($sql, ["$cdpid"]);
		return $resp;
	}
}
