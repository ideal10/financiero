<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "teso-informestesoreria")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>:: Spid - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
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
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="">
		<div style="overflow-y: scroll; height: 78%">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="2">.: Informes de tesoreria </td>
					<td class="cerrar" style="width:7%;"><a href="teso-principal.php">&nbsp;Cerrar</a></td>
				</tr>
				<tr>
					<td>
						<ol id="lista2">
							<table>
								<tr>
									<td>
										<li onClick="location.href='teso-saldobancos.php'" style="cursor:pointer;">Saldos bancos</li>
										<li onClick="location.href='teso-reporingresos.php'" style="cursor:pointer;">Reporte de ingresos</li>
										<li onClick="location.href='teso-reporegresos.php'" style="cursor:pointer;">Comprobante de egresos</li>
										<li onClick="location.href='teso-reporegresosnomina.php'" style="cursor:pointer;">Egreso n&oacute;mina</li>
										<li onClick="location.href='teso-reporcontribuyente.php'" style="cursor:pointer;">Reporte pago terceros</li>
										<li onClick="location.href='teso-reportenotasbancarias.php'" style="cursor:pointer;">Reporte Notas Bancarias</li>
										<li onClick="location.href='teso-reportecodigoingreso.php'" style="cursor:pointer;">Reporte de Codigos Ingresos</li>
										<li onClick="location.href='teso-reporteliquidacionpredial.php'" style="cursor:pointer;">Reporte liquidacion predial</li>
										<li onClick="location.href='teso-reporteliquidacionpredial1.php'" style="cursor:pointer;">Reporte liquidacion predial 1.0 </li>
										<li onClick="location.href='teso-reportecxp.php'" style="cursor:pointer;">Reporte Cuentas Por Pagar</li>
										<li onClick="location.href='teso-reporteidentificados.php'" style="cursor:pointer;">Reporte de recaudos por Clasificar</li>
										<li onClick="location.href='teso-reportebancos.php'" style="cursor:pointer;">Reporte de recaudo por Bancos</li>
										<li onClick="location.href='teso-comparapresu-conta.php'" style="cursor:pointer;">Reporte para comparar el ingreso ambiental presupuesto - contabilidad</li>
										<li onClick="location.href='teso-comparaconta-presu.php'" style="cursor:pointer;">Reporte para comparar el ingreso ambiental contabilidad - presupuesto</li>
										<li onClick="location.href='teso-saldosrp.php'" style="cursor:pointer;">Saldo rp</li>
										<li onClick="location.href='teso-cxpreporte.php'" style="cursor:pointer;">Saldos Cxp</li>
										<li onClick="location.href='teso-reporteprescripcion.php'" style="cursor:pointer;">Reporte de prescripcion predial</li>
										<li onClick="location.href='teso-cuentas_xp_nomina.php'" style="cursor:pointer;">Saldos Nomina</li>
                                        <li onClick="location.href='teso-reportecxp.php'" style="cursor:pointer;">Reporte Cuentas Por Pagar</li>
									</td>
									<td style="vertical-align:top">
										<!-- <li onClick="location.href='<?=URL_LEGACY?>/tesoreria/informes/egresos'" style="cursor:pointer;">Reporte de egresos</li> -->
										<li onClick="location.href='teso-reporte-comision'" style="cursor:pointer;">Reporte comisiones</li>
										
									</td>
								</tr>
							</table>
						</ol>
					</td>
				</tr>
			</table>
		</div>
	</form>
</body>

</html>