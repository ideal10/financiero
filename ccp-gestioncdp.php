<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require "comun.inc";
	require "funciones.inc";
	require "conversor.php";
	require "validaciones.inc";

	$linkbd_V7 = conectar_v7();
	$linkbd_V7 -> set_charset("utf8");

	session_start();
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE > 
<html lang="es">
	<head>
		<meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Presupuesto</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2.css" rel="stylesheet" type="text/css" />
		<link href="css/css3.css" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js"></script>

	</head>
	<style>
	</style>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("ccpet");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("ccpet");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<img src="imagenes/add2.png" class="mgbt1">
					<img src="imagenes/guardad.png" class="mgbt1">
					<img src="imagenes/busca.png" title="Buscar" onClick="location.href='ccp-buscarcdp.php'" class="mgbt">
					<img src="imagenes/nv.png" title="Nueva Ventana" onClick="<?php echo paginasnuevas("ccpet");?>" class="mgbt">
				</td>
			</tr>
		</table>
		<form name="form2" method="post" action="">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="2">.: Gesti&oacute;n CDP</td>
					<td class="cerrar" style='width:7%' onClick="location.href='ccp-principal.php'">Cerrar</td>
				</tr>
				<tr>
				<td class='saludo1' width='70%'>
				<ol id="lista2">
					<li onClick="location.href='ccp-cdpnomina2022.php'" style="cursor:pointer">CDP N&oacute;mina</li>
					<li onClick="location.href='ccp-cdpbasico.php'" style="cursor:pointer">CDP B&aacute;sico</li>
					<li onClick="location.href='ccp-cdpcontra.php'" style="cursor:pointer">Contrataci&oacute;n</li>
				</ol>
				</tr>
			</table>
		</form>
	</body>
</html>