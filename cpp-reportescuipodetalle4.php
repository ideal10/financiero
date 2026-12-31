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
	$seccpresupuestal = $_POST['seccpresupuestal'];
	$programatico = $_POST['programatico'];
	$cpc = $_POST['cpc'];
	$fuente = $_POST['fuente'];
	$bpin = $_POST['bpin'];
	$vigengasto = $_POST['vigengasto'];
	$tabla = "<table class='inicio'>
	<tr style='text-align:center;'>
		<td class='titulos2'>Cuenta</td>
		<td class='titulos2'>Descripción</td>
		<td class='titulos2'>Vigencia Del Gasto</td>
		<td class='titulos2'>Sección Ppresupuestal</td>
		<td class='titulos2'>Programatico MGA</td>
		<td class='titulos2'>CPC</td>
		<td class='titulos2'>Fuentes</td>
		<td class='titulos2'>BPIN</td>
		<td class='titulos2'>Situación de Fondos</td>
		<td class='titulos2'>Politica Publica</td>
		<td class='titulos2'>Tercero CHIP</td>
		<td class='titulos2'>Compromisos</td>
		<td class='titulos2'>Obligaciones</td>
		<td class='titulos2'>Pagos</td>
		<td class='titulos2'>Tipo Tabla</td>
		<td class='titulos2'>RP</td>
	</tr>";
	$sqlver="
	SELECT id, codigocuenta, nombrecuenta, seccpresupuestal, vigenciagastos, programatico, bpin, cpc, fuente, situacionfondo, politicapublica, tercerochip, compromisos, obligaciones, pagos, tipotabla, fuente2, cpc2, programatico2, numrp
	FROM ".$_SESSION['tablatemporal']."
	WHERE codigocuenta = '$cuenta'AND seccpresupuestal = '$seccpresupuestal' AND programatico2 = '$programatico' AND cpc2 = '$cpc' AND fuente2 = '$fuente' AND bpin = '$bpin' AND vigenciagastos = $vigengasto
	ORDER BY id ASC";
	$resver = mysqli_query($linkbd,$sqlver);
	while ($rowver = $resver instanceof \mysqli_result ? mysqli_fetch_row($resver) : null)
	{
		$tabla.="<tr class='cssdeta'>
			<td>$rowver[1]</td>
			<td>$rowver[2]</td>
			<td>$rowver[4]</td>
			<td>$rowver[3]</td>
			<td>$rowver[18]</td>
			<td>$rowver[17]</td>
			<td>$rowver[16]</td>
			<td>$rowver[6]</td>
			<td>$rowver[9]</td>
			<td>$rowver[10]</td>
			<td>$rowver[11]</td>
			<td style='text-align:right;'>$".number_format((float) ($rowver[12] ?? 0),2,',','.')."</td>
			<td style='text-align:right;'>$".number_format((float) ($rowver[13] ?? 0),2,',','.')."</td>
			<td style='text-align:right;'>$".number_format((float) ($rowver[14] ?? 0),2,',','.')."</td>
			<td>$rowver[15]</td>
			<td>$rowver[19]</td>
		</tr>";
	}
$tabla.='</table>';
$data_row = ['detalle'=>$tabla];
header('Content-Type: application/json');
echo json_encode($data_row);
?>