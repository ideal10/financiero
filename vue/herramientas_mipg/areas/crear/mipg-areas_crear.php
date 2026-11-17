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
						$intCodigo = $_POST['codigo'];
						$strNombre = ucwords(replaceChar(strClean($_POST['nombre'])));
						$request = $this->insertData(["codigo"=>$intCodigo,"nombre"=>$strNombre]);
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
				echo json_encode($this->selectConsecutivo(),JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function insertData(array $data){
			$this->arrData = $data;
			$request = ($legacyQueryResult = mysqli_query($this->linkbd,"SELECT * FROM admareas WHERE nombre = '{$this->arrData['nombre']}'")) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
			if(empty($request)){
				$sql = "INSERT INTO admareas(id_cc,nombre,estado) VALUES(
					'{$this->arrData['codigo']}',
					'{$this->arrData['nombre']}',
					'S'
				)";
				$request = intval(mysqli_query($this->linkbd,$sql));
			}else{
				$request="existe";
			}
			return $request;
		}
		public function selectConsecutivo(){
			$sql = "SELECT MAX(CAST(id_cc AS UNSIGNED)) AS max FROM admareas WHERE id_cc REGEXP '^-?[0-9]+$'";
			//dep($sql);exit;
			$request = (($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['max']+1;
			$numeroDeDigitos = strlen(strval($request));
			if($numeroDeDigitos < 2){
				$request = "0$request";
			}
			return $request;
		}

	}
?>
