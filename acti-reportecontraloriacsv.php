<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

	//ini_set('max_execution_time',3600);
	require "comun.inc"; 
	$linkbd=conectar_v7();	
	$sql="SELECT * FROM acticrearact_det";
	$res=mysqli_query($linkbd,$sql);

	if($res > 0){
		$delimiter = ",";
		$filename = "reportecontraloria_" . date('Y-m-d') . ".csv";
		
		$f = fopen('php://memory', 'w');
		
		$fields = ['Fecha Adquisición O Baja', 'Concepto', 'Codigo Contable', 'Detalle', 'Valor'];
		fputcsv($f, $fields, $delimiter,"\t", escape: '\\');
		
		while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
			$rest = substr($row[1],0,-4);
			$sqlDebito = "SELECT cuenta_activo FROM acti_activos_det WHERE tipo LIKE '$rest' AND disposicion_activos = '$row[30]' AND centro_costos LIKE '$row[14]'";
			$rowDebito = ($legacyQueryResult = mysqli_query($linkbd, $sqlDebito)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			
			$detalle = $row[2];
			$detalle = trim($detalle, ",;\t\n\r\x0B\0");
			$caracteres = [",", ";", "\t", "\n", "\r", "\x0B", "\0", "?", "\r\n"];
			$detalle = str_replace($caracteres, "", $detalle);

			$lineData = [$row[8], "ADQUISICION", $rowDebito[0], $detalle , $row[15]];
			fputcsv($f, $lineData, $delimiter,"\t", escape: '\\');
		}
		
		fseek($f, 0);
		
		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="' . $filename . '";');
		
		fpassthru($f);
		fclose($f);
	}
	exit;

?>