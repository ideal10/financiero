<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "Librerias/core/Helpers.php";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

session_start();
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE html>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
</head>

<body>
	<header>
		<table>
			<tr>
				<script>
					barra_imagenes("cont");
				</script><?php cuadro_titulos(); ?>
			</tr>
		</table>
		<nav>
			<table>
				<tr><?php menu_desplegable("cont"); ?></tr>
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
					<button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
						<span>Nueva ventana</span>
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
							<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
						</svg>
					</button>
					<button type="button" onClick="location.href='cont-estadocomprobantes.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
						<span>Atrás</span>
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
							<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
						</svg>
					</button>
				</div>
		</nav>

		<span id="todastablas2"></span>
	</header>
	<section>
		<div style="height:79vh; width:99.9%; overflow-x:hidden;">
			<div class="subpantalla" style="height:93%; width:49%; overflow-x: hidden; float:left;">
				<table class="inicio">
					<tr>
						<td class="titulos" colspan="4">.: Revisión bancos</td>
					</tr>

					<tr style="vertical-align: top;text-align: left;" id="listamenus">
						<td width='45%'>
							<ol>
								<li onClick="location.href='cont-comparabancoegreso.php'" class='mgbt3'>Comparar Valor Banco - Egreso Neto</li>
								<li onClick="location.href='cont-comparabancoegresonomina.php'" class='mgbt3'>Comparar Valor Banco - Egreso Nomina Neto</li>
								<li onClick="location.href='adm-reciboscaja-cont.php'" class='mgbt3'>Comparar Recibo de ingreso (Recibo de caja) - Contabilidad</li>
								<li onClick="location.href='cont-comparacion-ingresosInternos-contabilidad.php'" class='mgbt3'>Comparar Ingresos internos - Contabilidad</li>
								<li onClick="location.href='cont-comparacion-ingresosClasificar-contabilidad.php'" class='mgbt3'>Comparar Recaudo por clasificar - Contabilidad</li>
								<li onClick="location.href='cont-comparacion-ingresosTransferencias-contabilidad.php'" class='mgbt3'>Comparar Recaudo por transferencias - Contabilidad</li>
								<li onClick="location.href='cont-recibocajasp-cont.php'" class='mgbt3'>Comparar recaudo servicios publicos - Contabilidad</li>
								<!-- <li onClick="location.href='serv-comparacion-cont-serv.php'" class='mgbt3'>Comparar recaudo completo servicios publicos nuevo - Contabilidad</li> -->
								<li onClick="location.href='cont-comparartrasladosbancos.php'" class='mgbt3'>Comparar traslados bancarios - Contabilidad</li>
								<li onClick="location.href='cont-compararrecaudoterceros.php'" class='mgbt3'>Comparar pagos recaudos terceros - Contabilidad</li>
								<li onClick="location.href='cont-compararotrosegresos.php'" class='mgbt3'>Comparar pagos otros egresos - Contabilidad</li>
								<li onClick="location.href='cont-comparacion-retencionica-contabilidad.php'" class='mgbt3'>Comparar Retenciones ICA - Contabilidad</li>
							</ol>
						</td>
					</tr>
				</table>
			</div>


			<div class="subpantalla" style="height:93%; width:50%; overflow-x: hidden; float:left;">
				<table class="inicio">
					<tr>
						<td class="titulos" colspan="4">.: Revisión otros documentos</td>
					</tr>

					<tr style="vertical-align: top;text-align: left;" id="listamenus">
						<td width='45%'>
							<ol>
								<!-- <li onClick="location.href='cont-comparaegresocxp.php'" class='mgbt3'>Comparar cuentas de egreso y cxp en contabilidad </li> -->
								<li onClick="location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/liquidaciones-sin-recaudo/reporte'" style="cursor:pointer">Liquidaciones sin Recaudo</li>
								<li onClick="location.href='cont-comparacion-liquidacionNomina.php'" class='mgbt3'>Comparar Liquidación de nomina - contabilidad hasta 2025</li>
								<li onClick="location.href='cont-comparacion-liquidacionNomina2026.php'" class='mgbt3'>Comparar Liquidación de nomina - contabilidad 2026</li>
								<li onClick="location.href='cont-comparacion-egresoNomina2026.php'" class='mgbt3'>Comparar Egreso de nomina - contabilidad 2026</li>

								<li onClick="location.href='cont-comparacion-nomina_egreso_Old.php'" class='mgbt3'>Comparar Nomina - Egresos Hasta 2025</li>
								<li onClick="location.href='cont-comparacion-nomina_egreso.php'" class='mgbt3'>Comparar Nomina - Egresos 2026</li>

								<li onClick="location.href='cont-comparacion-liquidacion_ingresos.php'" class='mgbt3'>Comparar Ingresos Liquidacion - Recaudo Transferencia o Ingresos Internos </li>
								<li onClick="location.href='cont-comparacion-liquidacion_ingresosb.php'" class='mgbt3'>Comparar Liquidacion Ingresos- Recibos de caja</li>
								<li onClick="location.href='cont-comparacion-liquidacion_egreso.php'" class='mgbt3'>Comparar Obligación - Egresos </li>
								<li onClick="location.href='cont-comparacion-egreso_liquidacion.php'" class='mgbt3'>Comparar Egresos - Obligación </li>
								<?php
								$query = "SELECT conta_pago FROM tesoparametros";
								$resultado = mysqli_query($linkbd, $query);
								$arreglo = mysqli_fetch_row($resultado);
								$opcion = $arreglo[0];

								if ($opcion == 1) {
									echo "<li onClick=\"location.href='cont-comparacxp.php'\" class='mgbt3'>Comparar Valor CXP contabilidad - CXP Tesoreria - (RETENCIONES) </li>";
								} else {
									echo "<li onClick=\"location.href='cont-comparaegresocxp.php'\" class='mgbt3'>Comparar Valor Egreso contabilidad - Egreso Tesoreria - (RETENCIONES) </li>";
								}
								?>
								<!-- <li onClick="location.href='cont-comparacxp.php'" class='mgbt3'>Comparar Valor CXP contabilidad - CXP Tesoreria - (RETENCIONES)</li> -->
								<!-- <li onClick="location.href='cont-comparasalidasdirectacontabilidad.php'" class='mgbt3'>Comparar salida directa de almacen - contabilidad </li> -->
								<!-- <li onClick="location.href='cont-comparaentradacontabilidad.php'" class='mgbt3'>Comparar entrada de almacen - contabilidad </li> -->
								<!-- <li onClick="location.href='cont-comparaordenentrada.php'" class='mgbt3'>Comparar Orden de activaci&oacute;n - contabilidad </li> -->
								<li onClick="location.href='cont-comparacion-otrosRecaudos-contabilidad.php'" class='mgbt3'>Comparar Otros recaudos - contabilidad </li>
								<li onClick="location.href='cont-comparacion-liquidacionIngresosInternos.php'" class='mgbt3'>Comparar Liquidaci&oacute;n Ingresos internos - contabilidad </li>
								<li onClick="location.href='cont-comparacion-liquidacionRecaudoTransferencia.php'" class='mgbt3'>Comparar Liquidaci&oacute;n Recaudo transferencia - contabilidad </li>
								<li onClick="location.href='contabilidad/herramientas/estado-comprobantes/reporte-predial-recibo-caja/reporte'" style="cursor:pointer;">Liquidaciones predial pagas sin recibo de caja.</li>
							</ol>
						</td>
					</tr>
				</table>
			</div>
		</div>
	</section>
</body>

</html>