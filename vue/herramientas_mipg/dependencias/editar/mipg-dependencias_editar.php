<?php
	require_once '../../../../comun.inc';
	require '../../../../funciones.inc';
	require '../../../../funcionesSP.inc.php';
	if (session_status() === PHP_SESSION_NONE) {
        /*ini_set('display_errors', '1');
        	ini_set('display_startup_errors', '1');
        	error_reporting(E_ALL);*/
        session_start();
    }
	//dep($_POST);exit;
	if($_POST){
		$obj = new Plantilla();
		if($_POST['action']=="get"){
			$obj->getData();
		}else if($_POST['action']=="save"){
			$obj->save();
		}
	}

	class Plantilla{
		private $linkbd;
		private $arrData;
		private $intId;
		public function __construct() {
			$this->linkbd = conectar_v7();
			$this->linkbd->set_charset("utf8");
		}
		public function save(){
			if(!empty($_SESSION)){
				if($_POST){
					if(empty($_POST['codigo']) || empty($_POST['nombre'])){
						$arrResponse = ["status"=>false,"msg"=>"Error de datos"];
					}else{
						$intCodigo = intval($_POST['codigo']);
						$strNombre = ucwords(replaceChar(strClean($_POST['nombre'])));
						$intCodPadre = $_POST['codpadre'];
						$request = $this->updateData(["codigo"=>$intCodigo,"nombre"=>$strNombre,"codpadrearea"=>$intCodPadre]);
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
		public function getData(){
			if(!empty($_SESSION)){
				//$id = intval(strClean($_POST['codigo']));
				$id = strClean($_POST['codigo']);
				$request = $this->selectData($id);
				if(!empty($request['data'])){
					$arrData = [
						"dependencias"=>$this->selectDependencias(),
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
		public function updateData(array $data){
			$this->arrData = $data;
			$sql = "SELECT * FROM planacareas WHERE nombrearea = '{$this->arrData['nombre']}' AND codarea!={$this->arrData['codigo']}";
			$request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
			if(empty($request)){
				$sql = "UPDATE planacareas SET nombrearea = '{$this->arrData['nombre']}', codpadrearea = '{$this->arrData['codpadrearea']}' WHERE codarea = {$this->arrData['codigo']}";
				$request = intval(mysqli_query($this->linkbd,$sql));
			}else{
				$request="existe";
			}
			return $request;
		}
		public function selectData($id){
			$this->intId = $id;
			$sql = "SELECT * FROM planacareas ORDER BY codarea ASC";
			$request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
			$data = array_first(array_filter($request,fn($e) => $e['codarea'] == $this->intId));
			return ["consecutivos"=>$request,"data"=>$data];
		}
		public function selectConsecutivo(){
			$sql = "SELECT MAX(codarea) as max FROM planacareas";
			$request = (($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['max']+1;
			return $request;		
		}
		public function selectDependencias(){
			$sql = "SELECT * FROM planacareas ORDER BY codarea ASC";
			$request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
			$arrData = array_values(array_filter($request,fn($e) => $e['estado'] == "S"));
			return $arrData;
        }
	}
?>
