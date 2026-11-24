<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION)) {
	header("location: index.php");
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "serv-habilitarPagosVencidos.php")) {
    header("location: index2");
    die();
}
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Servicios publicos</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
	<script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

	<form name="form2" method="post" action="">
		<section id="myapp" v-cloak>

			<div id="cargando" v-show="loading" class="loading" style="z-index: 10000;">
				<span>Cargando...</span>
			</div>

			<nav>
					<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
						<div class="d-flex">
						<button type="button" onClick="mypop=window.open('serv-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Nueva ventana</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
							</svg>
						</button>
					</div>
						<?php getTemplateLegacy('legacyMenuSearch'); ?>
					</div>
			</nav>

			<article>
				<table class="inicio ancho">
					<tr>
						<td class="titulos" colspan="6">Habilitar factura vencida</td>
					</tr>

					<tr>
						<td class="textonew01" style="width: 10%;">Número de factura vencida:</td>
						<td style="width: 15%;">
							<input type="number" v-model="facturaVencida" style="width: 100%;" autocomplete="off">
						</td>
						<td colspan="2" style="padding-bottom:0px">
							<button type="button" class="btn btn-primary" @click="habilitarFactura">Habilitar</button>
						</td>
					</tr>
				</table>

				<table class="inicio ancho">
					<tr>
						<td class="titulos" colspan="6">Eliminar deuda e intereses</td>
					</tr>

					<tr>
						<td class="textonew01" style="width: 10%;">Número de factura con deuda:</td>
						<td style="width: 15%;">
							<input type="number" v-model="facturaDeuda" style="width: 100%;" autocomplete="off">
						</td>
						<td colspan="2" style="padding-bottom:0px">
							<button type="button" @click="eliminarDeuda" class="btn btn-primary">Quitar deuda</button>
						</td>
					</tr>
				</table>

				<table class="inicio ancho">
					<tr>
						<td class="titulos" colspan="6">Recalcular deuda e intereses</td>
					</tr>

					<tr>
						<td class="textonew01" style="width: 10%;">Número de factura con deuda:</td>
						<td style="width: 15%;">
							<input type="number" v-model="facturaRecalcular" style="width: 100%;" autocomplete="off">
						</td>
						<td colspan="2" style="padding-bottom:0px">
							<button type="button" @click="recalcularDeuda()" class="btn btn-primary">Recalcular deuda</button>
						</td>
					</tr>
				</table>
				

				<table class="inicio ancho">
					<tr>
						<td class="titulos" colspan="6">Cambiar estado de factura de pendiente de pago a vencida</td>
					</tr>

					<tr>
						<td class="textonew01" style="width: 10%;">Número de factura activa:</td>
						<td style="width: 15%;">
							<input type="number" v-model="facturaPendiente" style="width: 100%;" autocomplete="off">
						</td>
						<td colspan="2" style="padding-bottom:0px">
							<button type="button" @click="vencerFactura()" class="btn btn-primary">Vencer factura</button>
						</td>
					</tr>
				</table>

				<table class="inicio ancho">
					<tr>
						<td class="titulos" colspan="6">Anular factura sin deuda</td>
					</tr>

					<tr>
						<td class="textonew01" style="width: 10%;">Número de factura:</td>
						<td style="width: 15%;">
							<input type="number" v-model="facturaAnular" style="width: 100%;" autocomplete="off">
						</td>
						<td colspan="2" style="padding-bottom:0px">
							<button type="button" @click="anularFactura()" class="btn btn-primary">Anular factura</button>
						</td>
					</tr>
				</table>
			</article>
		</section>
	</form>

	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script type="module" src="servicios_publicos/pagosVencidos/serv-habilitarPagosVencidos.js"></script>

	</div>
	</div>
</body>

</html>