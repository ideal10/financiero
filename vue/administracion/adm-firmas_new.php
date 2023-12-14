<?php
	require_once '../../comun.inc';
	require '../../funciones.inc';
	require '../../funcionesnomima.inc';

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	session_start();

	if(isset($_GET['accion'])){
		$accion = $_GET['accion'];
		switch ($accion){
			case 'general':{
				$datosfirmas = array();
				$sql = "SELECT idfirmas, descripcion, modulo, estado FROM firmaspdf ORDER BY idfirmas ASC";
				$res = mysqli_query($linkbd,$sql);
				while($row = mysqli_fetch_row($res)){
					array_push($datosfirmas, $row);
				}
				$out['datosfirmas'] = $datosfirmas;
			}break;
		}
	}
	header("Content-type: application/json");
	echo json_encode($out);
	die();
?>