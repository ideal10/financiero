<?php
	require_once '../../../Librerias/core/Helpers.php';
	require_once '../models/registro_models.php';
	session_start();
	header('Content-Type: application/json');
	class registroController extends cdpModel {
		/* crear */
		public function get() {
			if (!empty($_SESSION)) {
				$arrResponse = array(
					"tiposDeMovimiento" => $this->get_tiposDeMovimiento(),
					"solicitudes" => $this->get_solicitudes()
				);
				echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
			}
			die();
		}
		public function dataSolicitud() {
			if (!empty($_SESSION)) {
				$nomina = $_POST['nomina'];
				$vigenCDP = $_POST['vigencia'];
				$arrResponse = array(
					"dataSolicitud" => $this->get_data_solicitud($nomina,$vigenCDP)
				);
				echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
			}
			die();
		}
		public function optenerFuentes() {
			if (!empty($_SESSION)) {
				$tipoGasto = $_POST['tipoGasto'];
				$proyecto = $_POST['proyecto'];
				$programatico = $_POST['programatico'];
				$cuentaPresu = $_POST['cuentaPresu'];
				$arrResponse = array(
					"dataFuentes" => $this->get_data_fuentes($tipoGasto, $proyecto, $programatico, $cuentaPresu)
				);
				echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
			}
			die();
		}
		public function bancosTercero() {
			if (!empty($_SESSION)) {
				$documento = $_POST["documento"];
				$arrResponse = array(
					"bancos" => $this->get_bancos($documento)
				);
				echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
			}
			die();
		}
		public function save() {
			if (!empty($_SESSION)) {
				$cab = [
					"fecha" => $_POST["fecha"],
					"cdp" => $_POST["codCdp"],
					"contrato" => $_POST["numContrato"],
					"tercero" => $_POST["tercero"],
					"objeto" => $_POST["objeto"],
					"plazo" => $_POST["plazo"],
					"garantias" => $_POST["garantias"],
					"valor" => $_POST["valor"],
					"formaPago" => $_POST["formaPago"],
					"cuentaBanco" => $_POST["cuentaBanco"]
				];

				$items = json_decode($_POST["items"], true);

				$id = $this->insert_cab($cab, $items);

				if ($id > 0) {
					$arrResponse = array(
						"status" => true,
						"msg" => "Guardado exitoso!",
						"id" => $id
					);
				} else {
					$arrResponse = array(
						"status" => false,
						"msg" => "Error en guardado!"
					);
				}
				
				echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
			}
			die();
		}
	}
	if($_POST){
		$obj = new registroController();
		$accion = $_POST["action"];
		switch ($accion){
			case 'get':
				$obj->get();
				break;
			case 'dataSolicitud':
				$obj->dataSolicitud();
				break;
			case 'optenerFuentes':
				$obj->optenerFuentes();
				break;
			case 'save':
				$obj->save();
				break;
			
		}
	}
?>