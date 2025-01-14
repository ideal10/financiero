<?php
	require_once '../../../../comun.inc';
	require '../../../../funciones.inc';
	require '../../../../funcionesSP.inc.php';
	require '../../../../validaciones.inc';
	session_start();
	if($_POST){
		$base = isset($_POST['base']) ?  base64_decode($_POST['base']) : null;
		$usuario = isset($_POST['usuario']) ? base64_decode($_POST['usuario']) : null;
		$obj = new Plantilla($base, $usuario);
		switch ($_POST['action']){
			case 'infoInicial':
				$obj->getData();
			break;
			case 'iniCDP':
				$obj->iniCDP();
			break;
			case 'iniTerceros':
				$obj->iniTerceros();
			break;
			case 'save':
				$obj->guardaRadicacion();
			break;
		}
	}
	class Plantilla{
		private $linkbd;
		public function __construct($base = null, $usuario = null) {
			if (!empty($base) && !empty($usuario)) {
				$this->linkbd = conectar_Multi($base, $usuario);
			} else {
				$this->linkbd = conectar_v7();
			}
			$this->linkbd->set_charset("utf8");
		}
		public function iniCDP(){
			if(!empty($_SESSION)){
				$arrData = array(
					"cdps" =>$this->selectCDP()
				);
				echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectCDP(){
			$fecha = $_POST['fechaf'];
			$vigencia = $_POST['vigencia'];
			$sql = "SELECT consvigencia, vigencia, objeto FROM ccpetcdp WHERE vigencia = '$vigencia' AND tipo_mov = '201'";
			$request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
			$total = count($request);
			for ($i = 0; $i < $total; $i++) {
				$request[$i]['saldoCDP'] = generaSaldoCDPccpetBasico($request[$i]['consvigencia'], $request[$i]['consvigencia'],$fecha);
			}
			return $request;
		}
		public function getData(){
			if(!empty($_SESSION)){
				$arrData = array(
					"consecutivo"=>$this->selectConsecutivo(),
					
				);
				echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectConsecutivo(){
			$vigusu = date('Y');
			$sql = "SELECT MAX(numeror) AS max FROM planacradicacion WHERE tipot = 'RA' AND YEAR(FECHAR) = '$vigusu'";
			$request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
			$mx = $request[0]['max'];
			if ($mx==Null || $mx ==0){
				$mx = $vigusu."000001"; 
			} else {
				$mx++; 
			}
			return $mx;
		}
		public function iniTerceros(){
			if(!empty($_SESSION)){
				$arrData = array(
					"terceros" =>$this->selectTerceros()
				);
				echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectTerceros(){
			$sql = "SELECT CONCAT(razonsocial,' ',nombre1,' ',nombre2,' ',apellido1,' ',apellido2) AS nombre, cedulanit AS documento, direccion, email, telefono, celular FROM terceros WHERE estado = 'S'";
			$request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
			return $request;
		}
		
	}
?>