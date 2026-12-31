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

    $dataPlacas = [
        2010100001,
        2010030004
    ];
    
    $clase = "1";
    $grupo = "04";
    $tipo = "030";
    $clasificacion = "104030";
    
    foreach ($dataPlacas as $placa) {
        $sqlPlaca = "SELECT MAX(SUBSTR(placa, 7, 4) * 1) FROM acticrearact_det WHERE SUBSTR(placa, 1, 6) LIKE '$clasificacion%' AND tipo_mov = '101' ORDER BY placa ASC";
        $rowPlaca = ($legacyQueryResult = mysqli_query($linkbd, $sqlPlaca)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $orden = $rowPlaca[0] + 1;
        $orden = $clasificacion.substr("0000".$orden, -4);
        
        $sqlUpdateActi = "
            UPDATE
                acticrearact_det
            SET 
                placa = '$orden',
                clasificacion = '$clase',
                grupo = '$grupo',
                tipo = '$tipo'
            WHERE
                placa = '$placa'
        ";
        
        mysqli_query($linkbd, $sqlUpdateActi);
        
        $sqlUpdateCont = "
            UPDATE
                comprobante_det
            SET
                numacti = '$orden'
            WHERE
                numacti = '$placa'
        ";
        
        mysqli_query($linkbd, $sqlUpdateCont);
        
        $sqlUpdateResponsable = "
            UPDATE
                acticrearact_det_responsable
            SET
                placa = '$orden'
            WHERE
                placa = '$placa'
        ";
        
        mysqli_query($linkbd, $sqlUpdateResponsable);
    }