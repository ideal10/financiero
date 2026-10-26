<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Herramientas MIPG</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("meci");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("meci"); ?></tr>
		<tr>
			<td colspan="3" class="cinta">
				<img src="imagenes/add2.png" class="mgbt1" />
				<img src="imagenes/guardad.png" style="width:24px;" class="mgbt1" />
				<img src="imagenes/buscad.png" class="mgbt1" />
				<img src="imagenes/nv.png" title="Nueva Ventana" onClick="mypop=window.open('meci-principal.php','','');mypop.focus();" class="mgbt">
			</td>
		</tr>
	</table>
	<form name="form2" method="post" action="">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="2">.: Menu Estructura Organizacional</td>
				<td class="cerrar" style="width:7%"><a onClick="location.href='meci-principal.php'">Cerrar</a></td>
			</tr>
			<tr>
				<td width='45%'>
					<ol id="lista2">
						<li class='icoom' onClick="location.href='mipg-areas_buscar.php'">Areas</li>
						<li class='icoom' onClick="location.href='mipg-dependencias_buscar.php'">Dependencias</li>
						<li class='icoom' onClick="location.href='mipg-nivelSalarial_buscar.php'">Nivel Salarial</li>
						<li class='icoom' onClick="location.href=''">Cargos</li>
						<li class='icoom' onClick="location.href=''">Asignar Cargos</li>
					</ol>
				</td>
				<td></td>
			</tr>
		</table>
	</form>
</body>

</html>