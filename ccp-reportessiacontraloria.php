<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Presupuesto</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js?<?php echo date('d_m_Y_h_i_s'); ?>'></script>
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
				<td class="titulos" colspan="2">.: Reportes SIA contraloria. </td>
				<td class="cerrar" style="width:7%;"><a href="ccp-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<td style="background-repeat:no-repeat; background-position:center;">
				<ol id="lista2">
					<li onClick="location.href='/informes/contabilidad/informes-contraloria/f03-cuentas-bancarias'" style="cursor:pointer;">F03_AGR - CUENTAS BANCARIAS</li>
					<!-- <li onClick="location.href='ccp-f04cuentasbancarias.php'" style="cursor:pointer;">F04_AGR - CUENTAS BANCARIAS</li> -->
					<!-- <li onClick="location.href='ccp-auxiliarGastos.php'" style="cursor:pointer;">Ejecuci&oacute;n presupuestal CCPET - Auxiliar por Cuentas Gastos</li> -->
					<!-- <li onClick="location.href='ccp-ejecuPresuGastos.php'" style="cursor:pointer;">Ejecución presupuestal CCPET - Auxiliar por Cuentas Gastos Nuevo</li>
							<li onClick="location.href='ccp-ejecucioningresos.php'" style="cursor:pointer;">Ejecuci&oacute;n presupuesto ingresos</li>
							<li onClick="location.href='ccp-ejecuPresuIngresos.php'" style="cursor:pointer;">Ejecuci&oacute;n presupuesto ingresos con auxiliares</li> -->
					<!-- <li onClick="location.href='ccp-ejecuciongastos.php'" style="cursor:pointer;">Ejecuci&oacute;n presupuesto gastos a nivel cuentas</li>
							<li onClick="location.href='ccp-estadoregistro.php'" style="cursor:pointer;">Estado de registros</li>
							<li onClick="location.href='ccp-reportesaldopresupuestal.php'" style="cursor:pointer;">Reportes saldo presupuestal</li> -->
					<!--   
							<li onClick="location.href='presupuesto/reportes/otros/saldos-rp'" style="cursor:pointer;">Reportes saldos Registros Presupuestales</li>  
							<li onClick="location.href='ccp-saldoscuentasejecucion.php'" style="cursor:pointer;">Valor de rp's por rubros presupuestales</li>  
							<li onClick="location.href='ccp-formatof05.php'" style="cursor:pointer;">Formato F05</li>   -->
				</ol>
			</td>
			</tr>
		</table>
	</form>
	</div>
	</div>
</body>

</html>