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
		<tr>
			<td colspan="3" class="cinta"><a class="mgbt"><img src="imagenes/add2.png" /></a> <a class="mgbt"><img src="imagenes/guardad.png" style="width:24px;" /></a> <a class="mgbt"><img src="imagenes/buscad.png" /></a> <a href="#" onClick="mypop=window.open('adm-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva Ventana"></a></td>
		</tr>
	</table>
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