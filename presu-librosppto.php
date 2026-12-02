<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<?php titlepag(); ?>
</head>
<style>

</style>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'presu']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'presu']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
				<td class="titulos" colspan="2">.: Libros Presupuestales </td>
				<td class="cerrar" style="width:7%;"><a href="presu-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<td style="background-repeat:no-repeat; background-position:center;">
				<ol id="lista2">
					<li onClick="location.href='presu-rptdisponibilidad.php'" style="cursor:pointer;">Auxiliar Disponibilidades</li>
					<li onClick="location.href='presu-rptregistros.php'" style="cursor:pointer;">Auxiliar Registros</li>
					<li onClick="location.href='presu-rptcp.php'" style="cursor:pointer;">Auxiliar Cuentas por Pagar</li>
					<li onClick="location.href='presu-rptegresos.php'" style="cursor:pointer;">Auxiliar Egresos</li>
					<li onClick="location.href='presu-rptegresosnomina.php'" style="cursor:pointer;">Auxiliar Egresos de Nomina</li>
					<li onClick="location.href='presu-rptegresosterceros.php'" style="cursor:pointer;">Auxiliar Pago recaudo terceros</li>
					<li onClick="location.href='presu-rptotrosegresos.php'" style="cursor:pointer;">Otros egresos</li>
					<li onClick="location.href='presu-auxiliaringresos.php'" style="cursor:pointer;">Auxiliar Ingresos</li>
					<li onClick="location.href='ayuda.html'" style="cursor:pointer;">Auxiliar Resoluciones Presupuestales</li>
					<li onClick="location.href='ayuda.html'" style="cursor:pointer;">Auxiliar Vigencias Futuras</li>
					<li onClick="location.href='ayuda.html'" style="cursor:pointer;">Auxiliar Cuentas por Cobrar</li>
				</ol>
			</td>
			</tr>
		</table>
	</form>
	</div>
	</div>
</body>

</html>