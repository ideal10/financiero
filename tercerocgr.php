<?php
require"../../comun.inc";
require"../../funciones.inc";

	$linkbd=conectar_bd();	
		$result = mysql_query("Select * from pptosidefterceros order by codigo",$linkbd);	
	
	
	while ($row = mysql_fetch_array($result)) {
		$data[] = @["codigo" => "$row[0]", "nombre" => mb_convert_encoding($row[1], 'UTF-8', 'ISO-8859-1')];
	}	
	echo json_encode($data);


?>