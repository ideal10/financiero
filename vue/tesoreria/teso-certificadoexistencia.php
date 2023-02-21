<?php
	require_once '../../comun.inc';
	require '../../funciones.inc';
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	if(isset($_GET['accion'])){
		$accion = $_GET['accion'];
		switch ($accion){
			case 'buscar':{
				$datosproceso1 = array();
				$sql = "SELECT cedulacatastral, ord, tot, documento, nombrepropietario, direccion, avaluo FROM tesopredios ORDER BY cedulacatastral DESC"; 
				$res = mysqli_query($linkbd,$sql);
				while($row = mysqli_fetch_row($res)){
					$datos = array();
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