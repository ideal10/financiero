<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Presupuesto</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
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
		<div style="margin: 0px 10px 10px; border-radius: 0 0 0 5px; height: 500px; overflow: scroll; overflow-x: hidden; resize: vertical">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="2">.: Clasificadores </td>
					<td class="cerrar" style="width:7%;"><a href="ccp-principal.php">&nbsp;Cerrar</a></td>
				</tr>
				<td style="background-repeat:no-repeat; background-position:center;">
					<ol id="lista2">
						<!-- <li onClick="location.href='ccp-ingreso.php'" style="cursor:pointer;">Clasificadores de ingresos CCPET</li>
						<li onClick="location.href='ccp-gasto.php'" style="cursor:pointer;">Clasificadores de gastos CCPET</li>
						<li onClick="location.href='ccp-producto.php'" style="cursor:pointer;">Clasificador program&aacute;tico de inversi&oacute;n</li> -->
						<li onClick="location.href='ccp-bienestransportables.php'" style="cursor:pointer;">Clasificador Bienes transportables sec. 0-4</li>
						<li onClick="location.href='ccp-servicios.php'" style="cursor:pointer;">Clasificador Servicios sec. 5-9</li>
						<!-- <li onClick="location.href='ccp-cuin.php'" style="cursor:pointer;">Clasificador CUIN</li>
						<li onClick="location.href='ccp-fuentes-cuipo.php'" style="cursor:pointer;">Fuentes CUIPO</li>
						<li onClick="location.href='ccp-politicapublica.php'" style="cursor:pointer;">Politica publica</li>
						<li onClick="location.href='ccp-vigenciadelgasto.php'" style="cursor:pointer;">Vigencia del gasto</li> -->
						<li onClick="location.href='presupuesto/herramientas/clasificadores-gastos/buscar'" style="cursor:pointer;">Crear Clasificadores de gastos.</li>
						<li onClick="location.href='presupuesto/herramientas/clasificadores-ingresos/buscar'" style="cursor:pointer;">Crear Clasificadores de ingresos.</li>
						<!-- <li onClick="location.href='ccp-seleccionarcuentasingresos.php'" style="cursor:pointer;">Codificacion catalogo de presupuesto entidad territorial - Ingresos.</li>
						<li onClick="location.href='ccpet-catalogoCompIngresoBuscar.php'" style="cursor:pointer;">Clasificador complementario de ingresos.</li>
						<li onClick="location.href='ccpet-catalogoSuperavitBuscar.php'" style="cursor:pointer;">Clasificador de superavit.</li> -->
						<li onClick="location.href='presupuesto/herramientas/seleccion-cuentas-ingresos/buscar'" style="cursor:pointer;">Cuentas de ingresos</li>
						<li onClick="location.href='presupuesto/herramientas/seleccion-cuentas-gastos/buscar'" style="cursor:pointer;">Cuentas de gastos</li>
					</ol>
				</td>
			</table>
		</div>
	</form>
	</div>
	</div>
</body>

</html>