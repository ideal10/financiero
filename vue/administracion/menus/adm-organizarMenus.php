<?php
	require_once '../../../comun.inc';
	require '../../../funciones.inc';
	session_start();
	if($_POST){
		$base = isset($_POST['base']) ?  base64_decode($_POST['base']) : null;
		$usuario = isset($_POST['usuario']) ? base64_decode($_POST['usuario']) : null;
		$obj = new Plantilla($base, $usuario);
		switch ($_POST['action']){
			case 'iniEntidad':
				$obj->entidadInicio();
				break;
			case 'iniModulo1':
				$obj->modulo1Inicio();
				break;
			case 'obtenerDetallesModulo':
				$obj->getModuleDetails();
				break;
			case 'obtenerOpciones':
				$obj->getOpciones();
				break;
			case 'updateOption':
				$obj->updateOption();
				break;
			case 'updateOrder':
				$obj->updateOrder();
				break;
			case 'deleteOption':
				$obj->deleteOption();
				break;
		}
	}
	class Plantilla{
		private $linkbd;
		private $arrData;
		public function __construct($base = null, $usuario = null) {
			if (!empty($base) && !empty($usuario)) {
				$this->linkbd = conectar_Multi($base, $usuario);
			} else {
				$this->linkbd = conectar_v7();
			}
			$this->linkbd->set_charset("utf8");
		}
		public function entidadInicio(){
			if(!empty($_SESSION)){
				echo json_encode($this->selectEntidades(),JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectEntidades(){
			$sql = "SELECT id, entidad, base, usuario FROM infogeneral ORDER BY id ASC";
			$request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
			return $request;
		}
		public function modulo1Inicio(){
			if(!empty($_SESSION)){
				echo json_encode($this->selectModulo1(),JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectModulo1(){
			$sql = "SELECT id_modulo, nombre, libre FROM modulos ORDER BY id_modulo ASC";
			$request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
			return $request;
		}
		public function getModuleDetails() {
			if (!empty($_SESSION)) {
				$id_modulo = $_POST['id_modulo'];
				echo json_encode($this->selectModulosDet($id_modulo), JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectModulosDet($id_modulo) {
			$sql = "SELECT id_item, id_detalle, id_modulo, nombre FROM modulos_det WHERE id_modulo = '$id_modulo' ORDER BY id_detalle ASC";
			$request = mysqli_fetch_all(mysqli_query($this->linkbd, $sql), MYSQLI_ASSOC);
			return $request;
		}
		public function getOpciones() {
			if (!empty($_SESSION)) {
				$id_modulo = $_POST['id_modulo'];
				$niv_opcion = $_POST['id_detalle'];
				echo json_encode($this->selectOpciones($id_modulo, $niv_opcion), JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectOpciones($id_modulo, $niv_opcion) {
			$sql = "SELECT id_opcion, nom_opcion, ruta_opcion, orden, comando FROM opciones WHERE modulo = '$id_modulo' AND niv_opcion = '$niv_opcion' ORDER BY orden ASC";
			$request = mysqli_fetch_all(mysqli_query($this->linkbd, $sql), MYSQLI_ASSOC);
			return $request;
		}
		public function updateOption() {
			if (!empty($_SESSION)) {
				$id_opcion = $_POST['id_opcion'];
				$nom_opcion = $_POST['nom_opcion'];
				$ruta_opcion = $_POST['ruta_opcion'];
				$comando = $_POST['comando'];
				$orden = $_POST['orden'];
			 	 $sql = "UPDATE opciones SET nom_opcion = '$nom_opcion', ruta_opcion = '$ruta_opcion', comando = '$comando', orden = '$orden' WHERE id_opcion = '$id_opcion'";
			  mysqli_query($this->linkbd, $sql);
			}
			die();
		}
		public function updateOrder() {
			if (!empty($_SESSION)) {
				$id_opcion = $_POST['id_opcion'];
				$new_order = $_POST['new_order'];
				$sql = "UPDATE opciones SET orden = '$new_order' WHERE id_opcion = '$id_opcion'";
				mysqli_query($this->linkbd, $sql);
			}
			die();
		}
		public function deleteOption() {
			if (!empty($_SESSION)) {
				$id_opcion = $_POST['id_opcion'];
			  	$sql = "DELETE FROM opciones WHERE id_opcion = '$id_opcion'";
			  	mysqli_query($this->linkbd, $sql);
			}
			die();
		}
	}
?>