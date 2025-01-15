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
				$obj->guardar();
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
			$sql = "SELECT c.consvigencia, c.vigencia, c.objeto, c.valor, sc.id_solicitud_cdp
			FROM ccpetcdp AS c
			INNER JOIN ccpet_solicitud_cdp AS sc
			ON c.consvigencia = sc.consecutivo AND c.vigencia = sc.vigencia
			WHERE c.vigencia = '$vigencia' AND c.tipo_mov = '201'";
			$request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
			$total = count($request);
			for ($i = 0; $i < $total; $i++) {
				$sql1 = "SELECT pc.id, pc.codplan, pc.modalidad, pc.duracionest, ps.tipo_contrato
				FROM plan_solicitud_cdp AS ps
				INNER JOIN contraplancompras AS pc
				ON ps.id_paa = pc.id
				WHERE ps.id = $request[$i]['id_solicitud_cdp']";
				$request1 = mysqli_fetch_all(mysqli_query($this->linkbd,$sql1),MYSQLI_ASSOC);
				$request[$i]['id_planc'] = $request1[0]['id'];
				$request[$i]['cod_planc'] = $request1[0]['codplan'];
				$request[$i]['id_modalidad'] = $request1[0]['modalidad'];
				$request[$i]['tipo_contrato'] = $request1[0]['tipo_contrato'];
				$request[$i]['duracion'] = $request1[0]['duracionest'];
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
		public function idregistrocontratos(){
			$sql = "SELECT MAX(codigo) as max_id FROM ccp_registro_contrato"; 
			$request = mysqli_fetch_all(mysqli_query($this->linkbd, $sql), MYSQLI_ASSOC); 
			$maxId = $request[0]['max_id']; 
			return $maxId + 1; 
		}
		public function guardar(){
			if(!empty($_SESSION)){
				$vaCodigo = $this->idregistrocontratos();
				$vaContrato = $_POST['sContrato'];
				$vaFecha = $_POST['sFecha'];
				$vaDiscodigo = $_POST['sDiscodigo'];
				$vaDisobjeto = $_POST['sDisobjeto'];
				$vaTerdocumento = $_POST['sTerdocumento'];
				$vaDisidpaa = $_POST['sDisidpaa'];
				$vaDiscodpaa = $_POST['sDiscodpaa'];
				$vaDismodalidad = $_POST['sDismodalidad'];
				$vaDistipoContrato = $_POST['sDistipoContrato'];
				$vaDisvalor = $_POST['sDisvalor'];
				$vaAnexos = $_POST['sAnexos'];
				$vaConcepto = $_POST['sConcepto"'];
				$vaPlazo = $_POST['sPlazo'];
				$vaclistaItems = isset($_POST["clistaItems"]) ? json_decode($_POST["clistaItems"], true) : array();
				/*$this->saveItems(array(
					"listaitems" => json_encode($vaclistaItems),
					"codigo"=>$vaCodigo  
				));*/
			}
		}
	}
?>