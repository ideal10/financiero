<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

	//ini_set('max_execution_time',3600);
	require "comun.inc"; 
	$linkbd=conectar_v7();	
	
    $fecha = $_POST['fechaFinal'];
    $fechaReporte = explode("/", $fecha);

    $delimiter = ",";
    $filename = "formato_" . $fechaReporte[2] .$fechaReporte[1] . "_f26d_cdm.csv";
    
    $f = fopen('php://memory', 'w');
    fputs($f, "\xEF\xBB\xBF"); // BOM para UTF-8
    
    $fields = ['(C) Número Del Contrato,(C) Número Proceso Secop,(C) Objeto Del Contrato,(F) Fecha De Suscripción,(F) Fecha De Inicio,(D) Valor Total Del Contrato,(D) Valor Financiado Con Recursos Propios,(D) Valor Financiado Con Otras Fuentes,(D) Valor Adiciones Con Recursos Propios,(D) Valor Adiciones Otros Recursos,(C) Modalidad,(C) Tipo De Contrato,(C) Nit O Cedula Del Contratista,(C) Nombre Del Contratista,(F) Fecha De Liquidación'];
    fputcsv($f, $fields, $delimiter,"\t", escape: '\\');

	$cantidad = count((array) $_POST['contrato']);
    for($i=0; $i<$cantidad; $i++){

			$objeto = trim($_POST['objeto'][$i], ",;\t\n\r\x0B\0");
			$caracteres = [",", ";", "\t", "\n", "\r", "\x0B", "\0", "?", "\r\n"];
			$objeto = str_replace($caracteres, "", $objeto);

            //(F) Fecha AAAA/MM/DD
            $fechaSuscripcion = explode("-", $_POST['fecha_suscripcion'][$i]);
            $fechaSuscripcionFormateada = $fechaSuscripcion[0] . "/" . $fechaSuscripcion[1] . "/" . $fechaSuscripcion[2];

            $fechaInicio = explode("-", $_POST['fecha_inicio'][$i]);
            $fechaInicioFormateada = $fechaInicio[0] . "/" . $fechaInicio[1] . "/" . $fechaInicio[2];

            $fechaLiquidacion = explode("-", $_POST['fecha_liquidacion'][$i]);
            $fechaLiquidacionFormateada = $fechaLiquidacion[0] . "/" . $fechaLiquidacion[1] . "/" . $fechaLiquidacion[2];

			$lineData = [$_POST['contrato'][$i], $_POST['numSecop'][$i], $objeto, $fechaSuscripcionFormateada, $fechaInicioFormateada, $_POST['valorTotal'][$i], $_POST['valorRecursosPropios'][$i], $_POST['valorOtrosRecursos'][$i], $_POST['valorAdRecursosPropios'][$i], $_POST['valorAdOtrosRecursos'][$i], $_POST['modalidadFut'][$i], $_POST['tipoContrato'][$i], $_POST['tercero'][$i], str_replace($caracteres, "",$_POST['nombreTercero'][$i]), $fechaLiquidacionFormateada];
			fputcsv($f, $lineData, $delimiter,"\t", escape: '\\');
		
	}
    fseek($f, 0);
		
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '";');
    
    fpassthru($f);
    fclose($f);
	exit;

?>