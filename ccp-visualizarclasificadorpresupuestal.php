<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
session_start();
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
	<title>:: Ideal - Presupuesto</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("ccpet");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("ccpet"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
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
</body>

</html>