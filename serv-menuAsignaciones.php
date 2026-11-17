<?php
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header('Cache-control: private');
date_default_timezone_set('America/Bogota');
if (!checkPermisoLegacy("r", "serv-menuAsignaciones.php")) {
    header("location: index2");
    die();
}
?>

<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: IDEAL 10 - Servicios P&uacute;blicos</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>

	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("serv");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("serv"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>

	<form name="form2" method="post" action="">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="2">.: Asignaci&oacute;n de servicios </td>
				<td class="cerrar" style="width:7%;"><a href="serv-principal.php">&nbsp;Cerrar</a></td>
			</tr>

			<tr>
				<td>
					<ol id="lista2">
						<li onClick="location.href='serv-asignacion.php'" style="cursor:pointer;">Asignaci&oacute;n servicio</li>
						<li onClick="location.href='serv-asignacionOtrosCobros.php'" style="cursor:pointer;">Asignaci&oacute;n otros cobros</li>
						<li onClick="location.href='serv-asignacionExoneracion.php'" style="cursor:pointer;">Asignaci&oacute;n exoneraci&oacute;n</li>
					</ol>
				</td>
			</tr>
		</table>
	</form>
</body>

</html>