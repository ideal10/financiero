<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
header("Content-Type: text/html;charset=iso-8859-1");
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Servicios publicos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
				<td class="titulos" colspan="2">.: Men&uacute; Tramites Facturaci&oacute;n</td>
				<td class="cerrar" style="width:7%"><a onClick="location.href='serv-principal.php'">Cerrar</a></td>
			</tr>
			<tr>
				<td class="titulos2">&nbsp;Gesti&oacute;n Facturaci&oacute;n</td>
				<td class="titulos2">&nbsp;Par&aacute;metros Facturaci&oacute;n</td>
			</tr>
			<tr>
				<td class='saludo1' width='45%'>
					<ol id="lista2">
						<li onClick="location.href='serv-cortefact.php?menu=SI'" style="cursor:pointer">Corte Facturaci&oacute;n</li>
						<li onClick="location.href='serv-liquidarservicios.php?menu=SI'" style="cursor:pointer">Liquidar Servici&oacute;s</li>
						<li onClick="location.href='serv-facturarservicios.php?menu=SI'" style="cursor:pointer">Facturar Servici&oacute;s</li>
						<li onClick="location.href='serv-facturaver.php?menu=SI'" style="cursor:pointer">Imprimir Facturas</li>
						<li onClick="location.href='serv-facturasbuscar.php?menu=SI'" style="cursor:pointer">Ver y Editar Facturas</li>
						<li onClick="location.href='serv-prescripciones.php?menu=SI'" style="cursor:pointer">Prescripci&oacute;n de Facturas</li>
					</ol>
				</td>
				<td class='saludo1'>
					<ol id="lista2">

					</ol>
				<td>
			</tr>
		</table>
	</form>
	</div>
	</div>
</body>

</html>