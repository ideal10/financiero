<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd_V7 = conectar_v7();
$linkbd_V7->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
</head>
<style>

</style>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="2">.: Informes Predios </td>
				<td class="cerrar" style="width:7%;"><a href="teso-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" width=70%;>
					<ol id="lista2">
						<li onClick="location.href='teso-reportepredial.php'" style="cursor:pointer;">Estado predios por c&oacute;digo catastral</li>
						<li onClick="location.href='teso-reportepredialporvigencia.php'" style="cursor:pointer;">Estado predios acumulado</li>
						<li onClick="location.href='teso-reportepredios.php'" style="cursor:pointer;">Reporte predios</li>
						<li onClick="location.href='teso-reportecobropredial.php'" style="cursor:pointer;">Reporte liquidaci&oacute;n predial</li>
						<li onClick="location.href='teso-estadocuenta.php'" style="cursor:pointer;">Estado de cuenta</li>
						<li onClick="location.href='teso-estadocuenta-masivo.php'" style="cursor:pointer;">Estado de cuenta masivo</li>
						<li onClick="location.href='teso-reportecarterapredial.php'" style="cursor:pointer;">Reporte cartera predial</li>
						<li onClick="location.href='teso-reporteacuerdosdepago.php'" style="cursor:pointer;">Reporte Acuerdos de pago predial</li>
					</ol>
				</td>
				<td colspan="2" rowspan="1" style="background:url(imagenes/siglasideal.png); background-repeat:no-repeat; background-position:center; background-size: 100% 80%"></td>

			</tr>

			</tr>
		</table>
	</form>
	</div>
	</div>
</body>

</html>