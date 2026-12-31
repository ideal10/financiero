<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
/**
 * RETIRED: nothing calls this anymore. cont-conciliacionNuevo.php forwards to
 * contabilidad/procesos/conciliacion-bancaria
 * (app/Http/Controllers/Contabilidad/Procesos/ConciliacionBancariaController.php), whose logic
 * lives in Modules\Contabilidad\ConciliacionBancaria. Kept only as a record of the
 * legacy behavior; see docs/es/tesoreria/conciliacion-bancaria.md.
 */
	require_once '../../../Librerias/core/Helpers.php';
	require_once '../models/ConciliacionModel.php';
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

	class ConciliacionController extends ConciliacionModel{
		public function getData(){
			if(!empty($_SESSION)){
				$arrData = [
					"cuentas"=>$this->selectCuentas()
				];
				echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function generate(){
			if(!empty($_SESSION)){
				if(empty($_POST['fecha_inicial']) || empty($_POST['fecha_final']) || empty($_POST['cuenta'])){
					$arrResponse = ["status"=>false,"msg"=>"Error de datos"];
				}else{
					$strFechaInicial = strClean($_POST['fecha_inicial']);
					$strFechaFinal = strClean($_POST['fecha_final']);
					$intFechaInicial = strtotime($strFechaInicial);
					$strFechaFinalCompare = new DateTime($strFechaFinal);
					$strFechaFinalCompare->modify('last day of this month');
					$intFechaFinalCompare = strtotime($strFechaFinalCompare->format("Y-m-d"));
					$arrFilterData = [];
					$debitoConciliado = 0;
					$debitoNoConciliado = 0;
					$creditoConciliado = 0;
					$creditoNoConciliado = 0;
					$totalDebito = 0;
					$totalCredito = 0;
					$strCuenta = strClean($_POST['cuenta']);
					$arrConciliacion = $this->selectConciliacionCab($strFechaInicial,$strFechaFinal,$strCuenta);
					$intSaldoInicial = $this->selectSaldoInicial($strFechaInicial,$strCuenta);
					$intSaldoFinal = $this->selectSaldoFinal($strFechaInicial,$strFechaFinal,$strCuenta,$intSaldoInicial);
					$arrComprobantes = $this->selectComprobantes($strFechaInicial,$strFechaFinal,$strCuenta);
					$arrConciliado = $this->selectConciliado($strFechaInicial,$strFechaFinal,$strCuenta);
					$arrConciliadoFecha = $this->selectConciliacionFecha($strCuenta,$strFechaInicial,$strFechaFinal);
					//dep($arrConciliadoFecha);exit;

					//Convierto los los valores de los arreglos en llaves para una búsqueda óptima
					$arrConcilioActual = array_flip(array_column($arrConciliado['periodo_actual'],"id_comp"));
					$arrConcilioAnterior = array_flip(array_column($arrConciliado['periodo_anterior'],"id_comp"));
					$arrConcilioFechas = array_flip(array_column($arrConciliadoFecha,"id_comp"));
					
					foreach ($arrComprobantes as &$e) {
						$e['is_status'] = 0;
						$e['is_checked'] = 0;
						$e['is_checkedAux'] = 0;
						$e['is_show'] = 0;
						$e['periodo_final']="";
						$e['periodo_inicial']="";
						$e['periodo_format']="";

						$intFechaComprobante = strtotime($e['fecha']);
						$flagActual = isset($arrConcilioActual[$e['id_comp_det']]);

						if($flagActual){
							$e['is_status'] = 1;
							$e['is_checked'] = 1;
							$e['is_checkedAux'] = 1;
							$data = [];
							foreach ($arrConciliado['periodo_actual'] as &$d) {
								if($d['id_comp'] == $e['id_comp_det']){$data=$d;break;}
							}
							$e['periodo_final'] = $data['periodo2'];
							$e['periodo_format']=$data['periodo_format'];
							$e['periodo_inicial'] = $data['periodo1'];
						}else {
							if ($intFechaComprobante > $intFechaInicial){
								$e['is_status'] = 1;
							}else{
								$e['is_status'] =  isset($arrConcilioAnterior[$e['id_comp_det']]) ? 0 : 1;
							}
						}
						if($e['is_status']){
							$totalCredito +=$e['credito'];
							$totalDebito +=$e['debito'];
							if($e['is_checked']){
								$debitoConciliado+=$e['debito'];
								$creditoConciliado+=$e['credito'];
							}else{
								$debitoNoConciliado+=$e['debito'];
								$creditoNoConciliado+=$e['credito'];
							}
							if($e['periodo_final'] != ""){
								if($intFechaFinalCompare >=  strtotime($e['periodo_final'])){
									$e['is_show'] = 1;
								}
							}
							if(!$e['is_show'] && isset($arrConcilioFechas[$e['id_comp_det']])){
								foreach ($arrConciliadoFecha as $d) {
									if($d['id_comp'] == $e['id_comp_det']){$data=$d;break;}
								}
								$e['periodo_final'] = $data['periodo2'];
								$e['periodo_format'] = $data['periodo_format'];
							}else{
								$e['is_show'] = 1;
							}
							array_push($arrFilterData,$e);
						}
					}

					$saldoExtracto = round($arrConciliacion['saldo_extracto'],2);
					$intSaldoInicial = round($intSaldoInicial,2);
					$intSaldoFinal = round($intSaldoFinal,2);
					$intSaldoCalculado = $intSaldoFinal-$debitoNoConciliado+$creditoNoConciliado;
					$diferencia = $saldoExtracto - $intSaldoCalculado;
					$diferencia = $diferencia >= 0 && $diferencia <= 1 ? 0 : $diferencia;
					usort($arrFilterData,function($a,$b){
						$strFecha1 = strtotime($a['fecha']);
						$strFecha2 = strtotime($b['fecha']);
						return $strFecha1 > $strFecha2;
					});
					$arrData =  [
						"saldo_extracto"=>$saldoExtracto,
						"diferencia"=>$diferencia,
						"saldo_inicial"=>$intSaldoInicial,
						"saldo_final"=>$intSaldoFinal,
						"debito_conciliado"=>$debitoConciliado,
						"credito_conciliado"=>$creditoConciliado,
						"debito_noconciliado"=>$debitoNoConciliado,
						"credito_noconciliado"=>$creditoNoConciliado,
						"total_debito"=>$totalDebito,
						"total_credito"=>$totalCredito,
						"saldo_extracto_calculado"=>$intSaldoCalculado,
						"data"=>$arrFilterData
					];
					$arrResponse = ["status"=>true,"data"=>$arrData];
				}
				echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function save(){
			if(!empty($_SESSION)){
				$raw = file_get_contents('php://input');
				$json = json_decode($raw, true);

				if(empty($json['fecha_inicial']) || empty($json['fecha_final']) || empty($json['cuenta']) ){
					$arrResponse = ["status"=>false,"msg"=>"Error de datos"];
				}else{
					$arrData = $json['data'];
					if(!is_array($arrData)){
						$arrResponse = ["status"=>false,"msg"=>"Los datos no son válidos."];
					}else{
						$strFechaInicial = strClean($json['fecha_inicial']);
						$arrFechaInicial = explode("-",$strFechaInicial);
						$strFechaInicial = $arrFechaInicial[0]."-".$arrFechaInicial[1]."-01";
						$strFechaFinal = strClean($json['fecha_final']);
						$strFechaFinal = new DateTime($strFechaFinal);
						$strFechaFinal->modify('last day of this month');
						$strFechaFinal = $strFechaFinal->format("Y-m-d");
						$strCuenta = strClean($json['cuenta']);
						$floatExtractoCalculado = floatval($json['extracto_calculado']);
						$floatExtractoBanco = floatval($json['extracto_banco']);
						$floatDiferencia = floatval($json['diferencia']);
						$request = $this->insertCab($strCuenta,$floatExtractoBanco,$floatExtractoCalculado,$floatDiferencia,$strFechaInicial,$strFechaFinal);
						if($request > 0){
							if(!empty($arrData)){
								$this->insertDet($arrData,$strFechaInicial,$strFechaFinal);
							}
							$arrResponse = ["status"=>true,"msg"=>"Datos guardados"];

						}else{
							$arrResponse = ["status"=>false,"msg"=>"Error en la cabecera"];
						}
					}
					echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
				}
			}
			die();
		}
		public function cargaNota(){
			if(!empty($_SESSION)){
				$cuenta = $_POST["numCuenta"];
				$tipoComp = $_POST["tipoComp"];
				$numComp = $_POST["numComp"];
				$fechaf = $_POST["fecha"];
				$tipoNota = $_POST["tipoNota"];
				$arrData = [
					"status"=>true,
					"notas"=>$this->selectNotas($cuenta, $tipoComp, $numComp, $fechaf, $tipoNota)
				];
			} else {
				$arrData = ["status"=>false,"msg"=>"Error con la Sesión"];
			}
			echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
			die();
		}
		public function guardarNota(){
			if(!empty($_SESSION)){
				$cuenta = $_POST["numCuenta"];
				$tipoComp = $_POST["tipoComp"];
				$numComp = $_POST["numComp"];
				$nomComp = $_POST["nomComp"];
				$tipoNota = $_POST["tipoNota"];

				$tipomov = $_POST["tipomovimiento"];
				$valor = $_POST["valor"];
				$fechaaux = $_POST["fechaaux"];
				$registro = $_POST["registro"];

				if($tipoNota == 'D'){
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$fecha);
					$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
				} else {
					$fechaf = $_POST['fecha'];
				}
				$request = $this->insertNotas($tipoComp, $fechaf, $cuenta, $numComp, $nomComp, $registro, $tipoNota, $tipomov, $valor, $fechaaux);
				if($request > 0){
					$arrData = ["status"=>true,"msg"=>"Nota guardada"];
				}else{
					$arrData = ["status"=>false,"msg"=>"Error al guardar Nota"];
				}
			} else {
				$arrData = ["status"=>false,"msg"=>"Error con la Sesión"];
			}
			echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
			die();
		}
		public function eliminarNota(){
			if(!empty($_SESSION)){
				$numID = $_POST["numID"];
				$request = $this->delNotas($numID);
				if($request > 0){
					$arrData = ["status"=>true,"msg"=>"Nota guardada"];
				}else{
					$arrData = ["status"=>false,"msg"=>"Error al guardar Nota"];
				}
			} else {
				$arrData = ["status"=>false,"msg"=>"Error con la Sesión"];
			}
			echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
			die();
		}
		public function cargaExtracto(){
			$strFechaInicial = strClean($_POST['fecha_inicial']);
			$strFechaFinal = strClean($_POST['fecha_final']);
			$strCuenta = strClean($_POST['cuenta']);
			$arrData = [
				"status"=>true,
				"extractos"=>$this->selectExtracto($strFechaInicial, $strFechaFinal, $strCuenta),
				"arrExtractos"=>$this->dataExtractos($strFechaInicial, $strFechaFinal, $strCuenta)
			];
			if (!empty($arrData['extractos']['archivo']) ) {

				$extracto = $arrData['extractos']['archivo'];

				$codigo_dominio = $_SESSION['codigo_dominio'] ?? null;

				if ($codigo_dominio) {
					$ruta_descarga = \App\Storage::uploads()->url("informacion/extractos/$codigo_dominio/" . basename($extracto));
				} else {
					$ruta_descarga = \App\Storage::uploads()->url("informacion/extractos/" . basename($extracto));
				}

				if (!empty($arrData['extractos']['archivo'])) {
					$arrData['ruta'] = $ruta_descarga;
				} else {
					$arrData['ruta'] = '';
				}
			} else {
				$arrData['ruta'] = '';
			}

			echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
		}
		public function eliminarExtracto(){
			if(!empty($_SESSION)){
				$numID = $_POST["numID"];
				$request = $this->delExtracto($numID);
				if($request > 0){
					$arrData = ["status"=>true,"msg"=>"Extracto Eliminado"];
				}else{
					$arrData = ["status"=>false,"msg"=>"Error al intentar eliminar extracto"];
				}
			} else {
				$arrData = ["status"=>false,"msg"=>"Error con la Sesión"];
			}
			echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
			die();
		}
		public function saveExtracto(){
			if($_FILES){
				if(isset($_FILES['pdf_extracto'])){

					$strFechaInicial = strClean($_POST['fecha_inicial']);
					$strFechaFinal = strClean($_POST['fecha_final']);
					$strCuenta = strClean($_POST['cuenta']);
					$intValorSaldo = strClean($_POST['valorSaldo']);
					$intValorSaldoCalculado = strClean($_POST['SaldoCalculado']);
					$intValorSaldoDiferencia = strClean($_POST['SaldoDiferencia']);
					$strUsuario =  $_SESSION['cedulausu'];
					
					$strFechahoy = date("Y-m-d");
					$consec = searchConsec("cont_extractos_conciliacion", "id");

					$codigo_dominio = $_SESSION['codigo_dominio'] ?? null;

					if ($codigo_dominio) {
						$ruta_descarga = "/informacion/extractos/$codigo_dominio/"; // @storage-path
					} else {
						$ruta_descarga = "/informacion/extractos/"; // @storage-path
					}
					
					$extracto = $this->montarArchivo($_FILES['pdf_extracto'], $ruta_descarga);

					$this->infoArchivo($consec, $strCuenta, $extracto, $intValorSaldo, $strFechaInicial, $strFechaFinal, $strUsuario, $strFechahoy, $intValorSaldoCalculado, $intValorSaldoDiferencia);
					$arrData = ["status"=>true,"msg"=>"Extracto guardado"];
				} else {
					$arrData = ["status"=>false,"msg"=>"No se guardo el extracto"];
				}
			} else {
				$arrData = ["status"=>false,"msg"=>"No se guardo el extracto"];
			}
			echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
			die();
		}
	}
	// Validar si viene por POST o por Axios (JSON)
	$raw = file_get_contents('php://input');
	$json = json_decode($raw, true);

	if($_POST || $json !== null){
		$obj = new ConciliacionController();
		$accion = $_POST["action"] ?? $json["action"];
		switch ($accion){
			case 'get':
				$obj->getData();
				break;
			case 'gen':
				$obj->generate();
				break;
			case 'cargaNota':
				$obj->cargaNota();
				break;
			case 'guardarNota':
				$obj->guardarNota();
				break;
			case 'eliminarNota':
				$obj->eliminarNota();
				break;
			case 'save':
				$obj->save();
				break;
			case 'getExtracto':
				$obj->cargaExtracto();
				break;
			case 'eliminarEstracto':
				$obj->eliminarExtracto();
				break;
			case 'saveExtracto':
				$obj->saveExtracto();
				break;
			
		}
	}
?>
