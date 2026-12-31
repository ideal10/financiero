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
	$cpc = $_POST['cpc'];
	$fuente = $_POST['fuente'];
	$tabla = "<table class='inicio'>
	<tr style='text-align:center;'>
		<td class='titulos2'>Cuenta</td>
		<td class='titulos2'>Descripción</td>
		<td class='titulos2'>CPC</td>
		<td class='titulos2'>Aplica Destinación</td>
		<td class='titulos2'>Tipo Norma</td>
		<td class='titulos2'>Número Norma</td>
		<td class='titulos2'>Fecha Norma</td>
		<td class='titulos2'>Valor Destinación Especifica</td>
		<td class='titulos2'>Fuente</td>
		<td class='titulos2'>Tercero CHIP</td>
		<td class='titulos2'>Politica Publica</td>
		<td class='titulos2'>Recaudo Actual SCF</td>
		<td class='titulos2'>Recaudo Actual CCF</td>
		<td class='titulos2'>Recaudo Anterior SCF</td>
		<td class='titulos2'>recaudoanteriorccf</td>
		<td class='titulos2'>Total Recaudo</td>
		<td class='titulos2'>Tipo Tabla</td>
	</tr>";
	$sqlver="
	SELECT id, codigocuenta, nombrecuenta, cpc, aplicadestinacion, tiponorma, numeronorma, fechanorma, valordestinacionesp, fuente, tercerochip, politicapublica, recaudoactualscf, recaudoactualccf, recaudoanteriorscf, recaudoanteriorccf, totalrecaudo, tipotabla
	FROM ".$_SESSION['tablatemporal']."
	WHERE codigocuenta = '$cuenta' AND cpc = '$cpc' AND fuente2 = '$fuente'
	ORDER BY id ASC";
	$resver = mysqli_query($linkbd,$sqlver);
	while ($rowver = $resver instanceof \mysqli_result ? mysqli_fetch_row($resver) : null)
	{
		$tabla.="<tr class='cssdeta' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
onMouseOut=\"this.style.backgroundColor=anterior\" >
			<td>$cuenta</td>
			<td>$rowver[2]</td>
			<td>$cpc</td>
			<td>$rowver[4]</td>
			<td>$rowver[5]</td>
			<td>$rowver[6]</td>
			<td>$rowver[7]</td>
			<td>$rowver[8]</td>
			<td>$fuente</td>
			<td>$rowver[10]</td>
			<td>$rowver[11]</td>
			<td>$rowver[12]</td>
			<td>$rowver[13]</td>
			<td>$rowver[14]</td>
			<td>$rowver[15]</td>
			<td>$rowver[16]</td>
			<td>$rowver[17]</td>
		</tr>";
	}
$tabla.='</table>';
$data_row = ['detalle'=>$tabla];
header('Content-Type: application/json');
echo json_encode($data_row);
?>