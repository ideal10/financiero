<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Administraci&oacute;n</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
</head>
<style>

</style>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("adm");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("adm"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onClick="mypop=window.open('adm-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="2">.: Reflejar Comprobantes a Presupuesto</td>
				<td class="cerrar" style="width:7%;"><a href="adm-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<td width="60%" style="background-repeat:no-repeat; background-position:center;">
				<ol id="lista2">
					<table>
						<tr>
							<td style="width:45%;">
								<li onClick="location.href='presu-reflejarrecibosmasivoica.php'" style="cursor:pointer;">Reflejar Recibos de caja ICA masivos a presupuesto</li>
								<li onClick="location.href='presu-reflejarrecibosmasivo.php'" style="cursor:pointer;">Reflejar Recibos de caja masivos a presupuesto</li>
								<li onClick="location.href='presu-reflejarrecaudotransferenciamasivo.php'" style="cursor:pointer;">Reflejar Recaudos transferencia masivos a presupuesto</li>
								<li onClick="location.href='presu-reflejarretencionesmasivo.php'" style="cursor:pointer;">Reflejar retenciones</li>
								<li onClick="location.href='ccp-reflejaringresosinternosmasivo.php'" style="cursor:pointer;">Reflejar Ingesos Internos</li>
								<li onClick="location.href='adm-comparacion-retencionica-presupuesto.php'" style="cursor:pointer;">Reflejar Retenciones ICA</li>
							</td>
						</tr>
					</table>
				</ol>
			</td>
			</tr>
		</table>
	</form>
</body>

</html>