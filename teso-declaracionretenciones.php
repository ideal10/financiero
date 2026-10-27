<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "teso-declaracionretenciones")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>

</head>
<style>

</style>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="2">.: Declaraci&oacute;n retenciones </td>
				<td class="cerrar" style="width:7%;"><a href="teso-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<td style="background-repeat:no-repeat; background-position:center;">
				<ol id="lista2">
					<!-- <li onClick="location.href='teso-reportesparatrasladar.php'" style="cursor:pointer;">Reportes para traslado de recursos</li>
                            <li onClick="location.href='teso-pagotercerosdetalle_rete.php'" style="cursor:pointer;">Declaraci&oacute;n detallado Retenciones - Documento</li>
                            <li onClick="location.href='teso-pagotercerosdetalle_fechas.php'" style="cursor:pointer;">Declaraci&oacute;n detallado Retenciones - Documento / por fechas</li> -->
					<li onClick="location.href='teso-declaracionRetencionesDet.php'" style="cursor:pointer;">declaraci&oacute;n detallado Retenciones - Documento / por fechas</li>
					<li onClick="location.href='teso-declaracionRetencionesDetBanco.php'" style="cursor:pointer;">declaraci&oacute;n detallado Retenciones - Banco / por fechas</li>
					<!-- <li onClick="location.href='teso-ingresospropios.php'" style="cursor:pointer;">Retenciones ingresos internos - Banco</li>
                            <li onClick="location.href='teso-ingresospropiosdetalle.php'" style="cursor:pointer;">Retenciones detallado de ingresos internos - Documento</li>
							<li onClick="location.href='teso-ingresosretenciones.php'" style="cursor:pointer;">Retenciones e ingresos - Documento </li> -->
					<!-- <li onClick="location.href='teso-pagotercerosbancosfechas.php'" style="cursor:pointer;">Reporte de retenciones - Bancos - Por fechas </li> -->
					<li onClick="location.href='teso-pagoRetenciones.php'" style="cursor:pointer;">Reporte de pagos de retenciones </li>
				</ol>
			</td>
			</tr>
		</table>
	</form>
</body>

</html>