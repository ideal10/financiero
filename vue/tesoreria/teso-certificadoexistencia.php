<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
	require_once '../../comun.inc';
	require '../../funciones.inc';
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	if(isset($_GET['accion'])){
		$accion = $_GET['accion'];
		switch ($accion){
			case 'buscar':{
				$datosproceso1 = [];
				$keyword1 = $_POST['keywordCodigo'];
				$keyword2 = $_POST['keywordNombre'];
				$keyword3 = $_POST['keywordDirecc'];
				$sql = "SELECT cedulacatastral, ord, tot, documento, nombrepropietario, direccion, avaluo FROM tesopredios WHERE estado = 'S' AND cedulacatastral like '$keyword1%' AND nombrepropietario like '%$keyword2%' AND direccion like '%$keyword3%' ORDER BY cedulacatastral DESC"; 
				$res = mysqli_query($linkbd,$sql);
				while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
					$datos = [];
					array_push($datos, $row[0]);
					array_push($datos, $row[1]);
					array_push($datos, $row[2]);
					array_push($datos, $row[3]);
					array_push($datos, $row[4]);
					array_push($datos, $row[5]);
					array_push($datos, $row[6]);
					array_push($datosproceso1, $datos);
				}
				$out['datosproceso1'] = $datosproceso1;
			}break;
		}
	}

	header("Content-type: application/json");
	echo json_encode($out);
	die();
?>