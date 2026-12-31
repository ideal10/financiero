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
		private $arrData;
		private $intId;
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
				$id = strClean($_POST['codigo']);
				$request = $this->selectData($id);
				if(!empty($request['data'])){
					$arrData = [
						"consecutivo"=>$this->selectConsecutivo(),
						"status"=>true,
						"data"=>$request
					];
				}else{
					$arrData = ["status"=>false,"consecutivo"=>$this->selectConsecutivo()-1];
				}
				echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectData($id){
			$this->intId = $id;
			$sql = "SELECT * FROM plantiporadicacion ORDER BY codigo ASC";
			$request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
			$data = array_first(array_filter($request,fn($e) => $e['codigo'] == $this->intId));
			return ["consecutivos"=>$request,"data"=>$data];
		}
		public function selectConsecutivo(){
			$sql = "SELECT MAX(codigo) AS max FROM plantiporadicacion WHERE codigo";
			$request = (($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['max']+1;
			return $request;
		}
		public function save(){
			if(!empty($_SESSION)){
				if($_POST){
					if(empty($_POST['codigo']) || empty($_POST['nombre'])){
						$arrResponse = ["status"=>false,"msg"=>"Error de datos"];
					}else{
						$varCodigo = intval($_POST['codigo']);
						$varNombre = replaceChar(strClean($_POST['nombre']));
						$varTipopqr = $_POST['tipopqr'];
						$varTiporespuesta = $_POST['tiporespuesta'];
						$varTiempo = $_POST['tiempo'];
						$varDescripcion = replaceChar(strClean($_POST['descripcion']));
						$varTipocalendario = $_POST['tipocalendario'];
						$varAdjuntos = $_POST['adjuntos'];
						$request = $this->updateData(["codigo"=>$varCodigo,"nombre"=>$varNombre, "tipopqr"=>$varTipopqr, "tiporespuesta"=>$varTiporespuesta, "tiempo"=>$varTiempo, "descripcion"=>$varDescripcion, "tipocalendario"=>$varTipocalendario, "adjuntos"=>$varAdjuntos]);
						if(is_numeric($request) && $request> 0 ){
							$arrResponse = ["status"=>true,"msg"=>"Datos guardados."];
						}else if($request =="existe"){
							$arrResponse = ["status"=>false,"msg"=>"El nombre del ya existe, pruebe con otro."];
						}else{
							$arrResponse = ["status"=>false,"msg"=>"Ha ocurrido un error, intente de nuevo."];
						}
					}
				}
				echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function updateData(array $data){
			$this->arrData = $data;
			$sql = "SELECT * FROM plantiporadicacion WHERE nombre = '{$this->arrData['nombre']}' AND codigo != {$this->arrData['codigo']}";
			$request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
			if(empty($request)){
				$sql = "UPDATE plantiporadicacion SET nombre = '{$this->arrData['nombre']}', descripcion = '{$this->arrData['descripcion']}', dias = '{$this->arrData['tiempo']}', tdias = '{$this->arrData['tipocalendario']}', slectura = '{$this->arrData['tiporespuesta']}', adjunto = '{$this->arrData['adjuntos']}', clasificacion = '{$this->arrData['tipopqr']}' WHERE codigo = {$this->arrData['codigo']}";
				$request = intval(mysqli_query($this->linkbd,$sql));
			}else{
				$request="existe";
			}
			return $request;
		}
	}
?>
