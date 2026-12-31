<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

	//ini_set('max_execution_time',3600);
	require "comun.inc"; 
	$linkbd=conectar_v7();	
	
    $fecha = $_POST['fechaFinal'];
    $fechaReporte = explode("/", $fecha);

    $delimiter = ",";
    $filename = "formato_" . $fechaReporte[2] .$fechaReporte[1] . "_f26_cdm.csv";
    
    $f = fopen('php://memory', 'w');
    fputs($f, "\xEF\xBB\xBF"); // BOM para UTF-8
    
    $fields = ['(C) Número De Contrato', '(C) Objeto Del Contrato', '(F) Fecha De Suscripción', '(D) Valor Del Contrato', '(C) Modalidad', '(C) Nit O Cedula Del Contratista', '(C) Nombre Del Contratista', '(C) Afectación Presupuestal'];
    fputcsv($f, $fields, $delimiter,"\t", escape: '\\');

	$cantidad = count((array) $_POST['contrato']);
    for($i=0; $i<$cantidad; $i++){

			$objeto = trim($_POST['objeto'][$i], ",;\t\n\r\x0B\0");
			$caracteres = [",", ";", "\t", "\n", "\r", "\x0B", "\0", "?", "\r\n"];
			$objeto = str_replace($caracteres, "", $objeto);

            $fechaInicio = explode("-", $_POST['fecha_inicio'][$i]);
            $fechaInicioFormateada = $fechaInicio[0] . "/" . $fechaInicio[1] . "/" . $fechaInicio[2];

			$lineData = [$_POST['contrato'][$i], $objeto, $fechaInicioFormateada, $_POST['valor'][$i], $_POST['modalidadFut'][$i], $_POST['tercero'][$i], str_replace($caracteres, "",$_POST['nombreTercero'][$i]), $_POST['afectacion'][$i]];
			fputcsv($f, $lineData, $delimiter,"\t", escape: '\\');
		
	}
    fseek($f, 0);
		
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '";');
    
    fpassthru($f);
    fclose($f);
	exit;

?>