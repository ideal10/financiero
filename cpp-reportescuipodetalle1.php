<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	sesion();
	$linkbd=conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
	date_default_timezone_set("America/Bogota");

	$cuenta = $_POST['cuenta'];
	$tabla = "<table class='inicio'>
	<tr style='text-align:center;'>
		<td class='titulos2'>Cuenta</td>
		<td class='titulos2'>Descripción</td>
		<td class='titulos2'>Ingresos Transportables</td>
		<td class='titulos2'>Ingresos CUIN</td>
		<td class='titulos2'>Ingresos Servicios</td>
		<td class='titulos2'>Ingresos</td>
		<td class='titulos2'>Adiciones</td>
		<td class='titulos2'>Reducciones</td>
		<td class='titulos2'>Adiciones2</td>
		<td class='titulos2'>Reducciones2</td>
	</tr>";
	$sqlver="
	SELECT id, codigocuenta, nombrecuenta, initransp, inicuin, iniservicios, iniingresos, adicion, reduccion, adicion2, reduccion2
	FROM ".$_SESSION['tablatemporal']."
	WHERE codigocuenta = '$cuenta'
	ORDER BY id ASC";
	$resver = mysqli_query($linkbd,$sqlver);
	while ($rowver = $resver instanceof \mysqli_result ? mysqli_fetch_row($resver) : null)
	{
		$tabla.="<tr class='cssdeta' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
onMouseOut=\"this.style.backgroundColor=anterior\" >
			<td>$rowver[1]</td>
			<td>$rowver[2]</td>
			<td>$".number_format((float) ($rowver[3] ?? 0),0,',','.')."</td>
			<td>$".number_format((float) ($rowver[4] ?? 0),0,',','.')."</td>
			<td>$".number_format((float) ($rowver[5] ?? 0),0,',','.')."</td>
			<td>$".number_format((float) ($rowver[6] ?? 0),0,',','.')."</td>
			<td>$".number_format((float) ($rowver[7] ?? 0),0,',','.')."</td>
			<td>$".number_format((float) ($rowver[8] ?? 0),0,',','.')."</td>
			<td>$".number_format((float) ($rowver[9] ?? 0),0,',','.')."</td>
			<td>$".number_format((float) ($rowver[10] ?? 0),0,',','.')."</td>
		</tr>";
	}
$tabla.='</table>';
$data_row = ['detalle'=>$tabla];
header('Content-Type: application/json');
echo json_encode($data_row);
?>