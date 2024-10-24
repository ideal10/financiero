<?php
	require_once '../../../comun.inc';
	require '../../../funciones.inc';
	session_start();
	if($_POST){
		$base = isset($_POST['base']) ? $_POST['base'] : null;
		$usuario = isset($_POST['usuario']) ? $_POST['usuario'] : null;
		$obj = new Plantilla($base, $usuario);
		switch ($_POST['action']){
			case 'iniEntidad':
				$obj->entidadInicio();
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
	}
?>