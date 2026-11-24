<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
sesion();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=utf8" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
				<td class="cerrar" style="width:7%" onClick="location.href='ccp-principal.php'">Cerrar</td>
			</tr>
			<td style="background-repeat:no-repeat; background-position:center;">
				<ol id="lista2">
					<li onClick="location.href='ccp-informeCDP.php'" style="cursor:pointer;">Auxiliar Certificados de Disponibilidades Presupuestal (CDP)</li>
					<li onClick="location.href='ccp-informeRP.php'" style="cursor:pointer;">Auxiliar Registros Presupuestales (RP)</li>
					<!-- <li onClick="location.href='ccp-rptcp.php'" style="cursor:pointer;">Auxiliar de obligaciones</li>
							<li onClick="location.href='ccp-rptegresos.php'" style="cursor:pointer;">Auxiliar Egresos</li>
							<li onClick="location.href='ccp-rptegresosnomina.php'" style="cursor:pointer;">Auxiliar Egresos de Nomina</li>
							<li onClick="location.href='ccp-rptegresosterceros.php'" style="cursor:pointer;">Auxiliar Pago recaudo terceros</li>
							<li onClick="location.href='ccp-rptotrosegresos.php'" style="cursor:pointer;">Otros egresos</li>
							<li onClick="location.href='ccp-auxiliaringresos.php'" style="cursor:pointer;">Auxiliar Ingresos</li> -->
					<!-- <li onClick="location.href='ayuda.html'" style="cursor:pointer;">Auxiliar Resoluciones Presupuestales</li>
							<li onClick="location.href='ayuda.html'" style="cursor:pointer;">Auxiliar Vigencias Futuras</li>
							<li onClick="location.href='ayuda.html'" style="cursor:pointer;">Auxiliar Cuentas por Cobrar</li> -->
				</ol>
			</td>
			</tr>
		</table>
	</form>
	</div>
	</div>
</body>

</html>