<?php
require_once __DIR__.'/../../../../vendor/autoload.php';
App\Http\LoginRequired::check();

use App\Identity\ActiveUsers;
use App\Identity\Identity;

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
			case 'infoInicial':
				$obj->getData();
			break;
			case 'iniTipoRadica':
				$obj->iniTipoRadica();
			break;
			case 'obtenerMinMax':
				$obj->obtenerMinMax();
			break;
			case 'uploadFiles': 
				$obj->uploadFiles($_POST['txtRadicado'], $_FILES['archivos']); 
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
				$id = strClean($_POST['codigo']);
				$request = $this->selectData($id);
				$arrData = [
					"status"=>true,
					"data"=>$request
				];
				echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectData($id){
			$this->intId = $id;
			
			//carga la infoermacion el archivo general
			$sql = "SELECT * FROM planacradicacion WHERE tipot = 'RA' AND numeror = '$id'";
			$request['planacradicacion'] = ($legacyQueryResult = mysqli_query($this->linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
			if (!empty($request['planacradicacion'])) {
				$registro = $request['planacradicacion'][0]; 
				if (!empty($registro['idtercero'])) {
					$tercerosSql = "SELECT CONCAT(razonsocial, ' ', nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2) AS nombre FROM terceros WHERE cedulanit = {$registro['idtercero']}";
					$tercerosResult = mysqli_query($this->linkbd, $tercerosSql);
					$nombreTerceros = ($tercerosResult instanceof \mysqli_result ? mysqli_fetch_assoc($tercerosResult) : null)['nombre'];
					$registro['nombreTerceros'] = $nombreTerceros;
				} else {
					$registro['nombreTerceros'] = '';
				}
				$request['planacradicacion'][0] = $registro;
			}
			
			//carga la informacion del tercero sin documento
			$sql = "SELECT * FROM planradicacionsindoc WHERE numeror = '$id'";
			$request['planradicacionsindoc'] = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];

			//cargar informacion responsables 
			$sql = "SELECT * FROM planacresponsables WHERE tipot = 'RA' AND codradicacion = '$id' ORDER BY codradicacion ASC"; 
			$request['planacresponsables'] = ($legacyQueryResult = mysqli_query($this->linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : []; 
			$total = count($request['planacresponsables']);
			$isActive = (new ActiveUsers(Identity::users()))->lookup(array_map(strval(...), array_column($request['planacresponsables'], 'usuariocon')));
			for ($i=0; $i < $total; $i++) {
				$registro = $request['planacresponsables'][$i];

				// Traer nombre del funcionario y estado del usuario
				if (!empty($registro['usuariocon'])) { 
					$funcionarioSql = "SELECT CONCAT(razonsocial, ' ', nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2) AS nombre FROM terceros WHERE cedulanit = {$registro['usuariocon']}"; 
					$funcionarioResult = mysqli_query($this->linkbd, $funcionarioSql); 
					$registro['nombreFuncionario'] = ($funcionarioResult instanceof \mysqli_result ? mysqli_fetch_assoc($funcionarioResult) : null)['nombre']; 

					$registro['usuarioest'] = $isActive((string) $registro['usuariocon']) ? 'S' : 'N';
				} else { 
					$registro['nombreFuncionario'] = '';
					$registro['usuarioest'] = 'N';
				}
				if (!empty($registro['usuarioasig'])) { 
					$funcionarioSql = "SELECT CONCAT(razonsocial, ' ', nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2) AS nombre FROM terceros WHERE cedulanit = {$registro['usuarioasig']}"; 
					$funcionarioResult = mysqli_query($this->linkbd, $funcionarioSql); 
					$registro['nombreAsigna'] = ($funcionarioResult instanceof \mysqli_result ? mysqli_fetch_assoc($funcionarioResult) : null)['nombre']; 
				} else {
					$registro['nombreAsigna'] = '';
				}

				// Traer nombre del cargo 
				if (!empty($registro['codcargo'])) { 
					$cargoSql = "SELECT nombrecargo FROM planaccargos WHERE codcargo = {$registro['codcargo']}"; 
					$cargoResult = mysqli_query($this->linkbd, $cargoSql); 
					$registro['nombreCargo'] = ($cargoResult instanceof \mysqli_result ? mysqli_fetch_assoc($cargoResult) : null)['nombrecargo']; 
				} else { 
					$registro['nombreCargo'] = ''; 
				}

				// Traer nombre de la dependencia 
				if (!empty($registro['dependencia'])) { 
					$dependenciaSql = "SELECT nombrearea FROM planacareas WHERE codarea = {$registro['dependencia']}"; 
					$dependenciaResult = mysqli_query($this->linkbd, $dependenciaSql); 
					$registro['nombreDependencia'] = ($dependenciaResult instanceof \mysqli_result ? mysqli_fetch_assoc($dependenciaResult) : null)['nombrearea']; 
				} else { 
					$registro['nombreDependencia'] = ''; 
				}

				$request['planacresponsables'][$i] = $registro;
			}

			$sql = "SELECT * FROM planacarchivosad WHERE tipot = 'RA' AND idradicacion = '$id'";
			$request['planacarchivosad'] = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
			

			return ["consecutivos"=>$request];
		}
		public function iniTipoRadica(){
			if(!empty($_SESSION)){
				echo json_encode($this->selectTipoRadica(),JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectTipoRadica(){
			$sql = "SELECT codigo, nombre, dias, tdias, slectura, adjunto, clasificacion  FROM plantiporadicacion WHERE estado = 'S' AND radotar = 'RA' ORDER BY nombre ASC";
			$request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
			$total = count($request);
			$tiposPQR = [ 
				"N" => "N - Ninguno",
				"P" => "P - Petición",
				"Q" => "Q - Queja",
				"R" => "R - Reclamo",
				"S" => "S - Sugerencia",
				"D" => "D - Denuncia",
				"F" => "F - Felicitación"
			];
			for ($i = 0; $i < $total; $i++) {
				$request[$i]['tipoPQR'] = $tiposPQR[$request[$i]['clasificacion']] ?? $request[$i]['clasificacion'];
			}
			return $request;
		}
		public function obtenerMinMax() {
			$id = $_POST['id'];
			
			// Encontrar el número anterior
			$stmtAnterior = $this->linkbd->prepare("SELECT numeror FROM planacradicacion WHERE numeror < ? ORDER BY numeror DESC LIMIT 1");
			$stmtAnterior->bind_param('i', $id);
			$stmtAnterior->execute();
			$resultAnterior = $stmtAnterior->get_result();
			$resultAnterior = $resultAnterior->fetch_assoc();
			$anterior = $resultAnterior['numeror'] ?? null;
			$stmtAnterior->close();
		
			// Encontrar el número siguiente
			$stmtSiguiente = $this->linkbd->prepare("SELECT numeror FROM planacradicacion WHERE numeror > ? ORDER BY numeror ASC LIMIT 1");
			$stmtSiguiente->bind_param('i', $id);
			$stmtSiguiente->execute();
			$resultSiguiente = $stmtSiguiente->get_result();
			$resultSiguiente = $resultSiguiente->fetch_assoc();
			$siguiente = $resultSiguiente['numeror'] ?? null;
			$stmtSiguiente->close();
		
			echo json_encode(['anterior' => $anterior, 'siguiente' => $siguiente], JSON_UNESCAPED_UNICODE);
		}		
	}
?>