<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
	require_once '../../../comun.inc';
	require '../../../funciones.inc';
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	if($_POST){
		$obj = new Plantilla();
		switch ($_POST['action']){
			case 'get':
				$obj->getData();
				break;
		}
	}
	class Plantilla{
		private $linkbd;
		private $arrData;
		public function __construct() {
			$this->linkbd = conectar_v7();
			$this->linkbd->set_charset("utf8");
		}
		public function getData(){
			if(!empty($_SESSION)){
				echo json_encode($this->selectData(),JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectData(){
			$sql = "SELECT indices, fecha_inicio, titulos, texnombre FROM infor_interes ORDER BY indices DESC";
			$request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
			$total = count($request);
			for ($i=0; $i < $total; $i++) {
				$archivo = "informacion/archivos/".basename((string) $request[$i]['texnombre']); // @storage-path
				try {
					$request[$i]['descripcion'] = App\Storage::uploads()->exists($archivo)
						? substr(App\Storage::uploads()->get($archivo), 0, 500)
						: 'Archivo no encontrado';
				} catch (App\Storage\StorageException) {
					$request[$i]['descripcion'] = 'No se pudo abrir el archivo';
				}
			}
			return $request;
		}
	}
?>