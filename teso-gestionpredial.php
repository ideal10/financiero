<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
titlepag();
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: IDEAL - Tesoreria</title>
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
</head>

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
	<div class="container" style="overflow-y: scroll; height: 82%">
		<form name="form2" method="post" action="">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="2">.: Gestion Predial </td>
					<td class="cerrar" style="width:7%;"><a href="teso-principal.php">&nbsp;Cerrar</a></td>
				</tr>
				<tr>
					<td style="background-repeat:no-repeat; background-position:center;">
						<ol id="lista2">
							<li onClick="location.href='teso-causacionpredial.php'" style="cursor:pointer;">Causaci&oacute;n Predial</li>
							<li onClick="location.href='teso-predialactualizar.php'" style="cursor:pointer;">Actualizaci&oacute;n de predios </li>
							<li onClick="location.href='teso-predialhistorico.php'" style="cursor:pointer;">Historial de predio </li>
							<li onClick="location.href='teso-estratificacion.php'" style="cursor:pointer;">Estratificaci&oacute;n</li>
							<li onClick="location.href='teso-importapredial.php'" style="cursor:pointer;">Validaci&oacute;n Predial IGAC</li>
							<li onClick="location.href='teso-prescripciones.php'" style="cursor:pointer;">Prescripci&oacute;n predial</li>
							<li onClick="location.href='teso-exoneracionpredios.php'" style="cursor:pointer;">Exento y Exoneraci&oacute;n predial</li>
							<li onClick="location.href='teso-predialcrear.php'" style="cursor:pointer;">Crear predios </li>
							<li onClick="location.href='teso-autorizapredial.php'" style="cursor:pointer;">Autorizaci&oacute;n Liquidar Predial </li>
							<li onClick="location.href='teso-actualizaravaluos.php'" style="cursor:pointer;">Crear avaluos</li>
							<li onClick="location.href='teso-certificadoexistencia.php'" style="cursor:pointer;">Certificado de Existencia</li>
							<!-- <li onClick="location.href='teso-reportecobropredial_masivo.php'" style="cursor:pointer;">Cobro predial masivo </li>
							<li onClick="location.href='teso-preliquidacionmax.php'" style="cursor:pointer;">Preliquidaci&oacute;n masiva</li>
							
							<li onClick="location.href='teso-reporteestratificacion.php'" style="cursor:pointer;">Reporte de estratificacion</li>
							<li onClick="location.href='teso-prefacturacion.php'" style="cursor:pointer;">Proceso Prefacturacion</li> -->
						</ol>
					</td>
				</tr>
			</table>
		</form>
	</div>
</body>

</html>