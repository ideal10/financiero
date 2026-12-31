<?php
require_once __DIR__.'/../../../../vendor/autoload.php';
App\Http\LoginRequired::check();
	require_once '../../../../comun.inc';
	require '../../../../funciones.inc';
	require '../../../../funcionesSP.inc.php';
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	if($_POST){
		$base = isset($_POST['base']) ?  base64_decode($_POST['base']) : null;
		$usuario = isset($_POST['usuario']) ? base64_decode($_POST['usuario']) : null;
		$obj = new Plantilla($base, $usuario);
		switch ($_POST['action']){
			case 'getData':
				$obj->getData();
			break;
			case 'save':
				$obj->save();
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
		public function getData(){
			if(!empty($_SESSION)){
				$arrData = [
					"consecutivo"=>$this->selectConsecutivo(),
				];
				echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectConsecutivo(){
			$sql = "SELECT MAX(codigo) AS max FROM plantiporadicacion";
			$request = (($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['max']+1;
			return $request;
		}
		public function save(){
			if(!empty($_SESSION)){
				$varCodigo = $_POST['codigo'];
				$varNombre = replaceChar(strClean($_POST['nombre']));
				$varTipopqr = $_POST['tipopqr'];
				$varTiporespuesta = $_POST['tiporespuesta'];
				$varTiempo = $_POST['tiempo'];
				$varDescripcion = replaceChar(strClean($_POST['descripcion']));
				$varTipocalendario = $_POST['tipocalendario'];
				$varAdjuntos = $_POST['adjuntos'];
				$request = $this->insertData(["codigo"=>$varCodigo,"nombre"=>$varNombre, "tipopqr"=>$varTipopqr, "tiporespuesta"=>$varTiporespuesta, "tiempo"=>$varTiempo, "descripcion"=>$varDescripcion, "tipocalendario"=>$varTipocalendario, "adjuntos"=>$varAdjuntos]);
				if(is_numeric($request) && $request> 0 ){
					$arrResponse = ["status"=>true,"msg"=>"Datos guardados."];
				}else if($request =="existe"){
					$arrResponse = ["status"=>false,"msg"=>"El nombre del ya existe, pruebe con otro."];
				}else{
					$arrResponse = ["status"=>false,"msg"=>"Ha ocurrido un error, intente de nuevo."];
				}
				echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function insertData(array $data){
			$this->arrData = $data;
			$request = ($legacyQueryResult = mysqli_query($this->linkbd,"SELECT * FROM plantiporadicacion WHERE nombre = '{$this->arrData['nombre']}'")) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
			if(empty($request)){
				$sql = "INSERT INTO plantiporadicacion(codigo, nombre, descripcion, dias, tdias, slectura, adjunto, estado, radotar,  clasificacion) VALUES (
					'{$this->arrData['codigo']}',
					'{$this->arrData['nombre']}',
					'{$this->arrData['descripcion']}',
					'{$this->arrData['tiempo']}',
					'{$this->arrData['tipocalendario']}',
					'{$this->arrData['tiporespuesta']}',
					'{$this->arrData['adjuntos']}',
					'S',
					'RA',
					'{$this->arrData['tipopqr']}'
				)";
				$request = intval(mysqli_query($this->linkbd,$sql));
			}else{
				$request = "existe";
			}
			return $request;
		}
	}
?>