<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	require"comun.inc";
	require"funciones.inc";
	require "funcionesSP.inc.php";
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$linkbd=conectar_v7();
	ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);

	// $sql = "SELECT SUM(cargo_f) AS cargo_fijo, SUM(subsidio_cf) AS subsidio_cf, SUM(consumo_b + consumo_c + consumo_s) AS consumo, SUM(subsidio_cb + subsidio_cc + subsidio_cs) AS subsidio_cs FROM srvfacturas WHERE cliente = 48 AND corte >= 15 AND id_servicio = 1";
	// $row = mysqli_fetch_all(mysqli_query($linkbd, $sql), MYSQLI_ASSOC);

	// $cargoFijo = round($row[0]['cargo_fijo'], 2);
	// $subsidioCf = round($row[0]['subsidio_cf'], 2);
	// $consumo = round($row[0]['consumo'], 2);
	// $subsidioCs = round($row[0]['subsidio_cs'], 2);

	// $totalCargoFijo = $cargoFijo - $subsidioCf;
	// dep($totalCargoFijo);

	// $totalConsumo = $consumo - $subsidioCs;
	// dep($totalConsumo);

	//id, tercero, placa, estado, fecha_cambio, motivo, usuario
	// $sql = "SELECT responsable, placa_nueva, fecha_compra FROM acti_activos_inicial ORDER BY id ASC";
	// $items = mysqli_fetch_all(mysqli_query($linkbd, $sql), MYSQLI_ASSOC);
	// $i = 1;
	// foreach ($items as $item) {
	// 	$sqlInsert = "INSERT INTO acticrearact_det_responsable (id, tercero, placa, estado, fecha_cambio, motivo, usuario) 
	// 	VALUES (
	// 		$i,
	// 		'$item[responsable]',
	// 		'$item[placa_nueva]',
	// 		'S',
	// 		'$item[fecha_compra]',
	// 		'',
	// 		''
	// 	)";

	// 	mysqli_query($linkbd, $sqlInsert);
	// 	$i +=1;
	// }