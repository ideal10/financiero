<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
ini_set('max_execution_time', 99999999);
titlepag();
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Servicios publicos</title>
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
	<script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
	<style>
		input[type=number]::-webkit-inner-spin-button,
		input[type=number]::-webkit-outer-spin-button {
			-webkit-appearance: none;
			margin: 0;
		}

		input[type=number] {
			text-align: right;
			box-sizing: border-box;
			font: 120% sans-serif;
			width: 100% !important;
		}

		[v-cloak] {
			display: none;
		}
	</style>
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>
	<form name="form2" method="post" action="">
		<section id="myapp" v-cloak>
			<nav>
					<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
						<div class="d-flex">
						<button type="button" onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
						<td class="titulos" colspan="6">Reflejar masivo recaudo completo</td>
						<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
					</tr>

					<tr>
						<td class="tamano01" style="width: 10%;">Fecha inicio: </td>
						<td style="width: 15%;">
							<input type="fechaIni" name="fechaIni" id="fechaIni" onchange="" value="<?php echo @$_POST['fechaIni'] ?>" maxlength="10" onKeyUp="return tabular(event,this)" id="fechaIni" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;width:100%;" onClick="displayCalendarFor('fechaIni');" class="colordobleclik" readonly />
						</td>

						<td class="tamano01" style="width: 10%;">Fecha final: </td>
						<td style="width: 15%;">
							<input type="text" name="fechaFin" id="fechaFin" onchange="" value="<?php echo @$_POST['fechaFin'] ?>" maxlength="10" onKeyUp="return tabular(event,this)" id="fechaFin" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;width:100%;" onClick="displayCalendarFor('fechaFin');" class="colordobleclik" readonly />
						</td>

						<td colspan="2" style="padding-bottom:0px">
							<em class="botonflechaverde" v-on:Click="buscarDatos">Mostrar recaudos</em>
						</td>
					</tr>
				</table>

				<div class='subpantalla' style='height:66vh; width:99.2%; margin-top:0px; overflow:hidden'>
					<table class='tablamv'>
						<thead>
							<tr style="text-align:Center;">
								<th class="titulosnew00" style="width:10%;">Código recaudo</th>
								<th class="titulosnew00" style="width:10%;">Código de usuario</th>
								<th class="titulosnew00">Suscriptor</th>
								<th class="titulosnew00" style="width:10%;">Número de factura</th>
								<th class="titulosnew00" style="width:10%;">Fecha de recaudo</th>
								<th class="titulosnew00" style="width:10%;">Medio de pago</th>
								<th class="titulosnew00" style="width:10%;">Cuenta contable</th>
								<th class="titulosnew00" style="width:1%;"></th>
							</tr>
						</thead>

						<tbody>
							<tr v-for="(recaudo,index) in recaudos" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
								<td style="padding-left:10px; text-align:center; width: 10%;">{{ recaudo[0] }}</td>
								<td style="padding-left:10px; text-align:center; width: 10%;">{{ recaudo[1] }}</td>
								<td style="padding-left:10px;">{{ recaudo[2] }}</td>
								<td style="padding-left:10px; text-align:center; width: 10%;">{{ recaudo[3] }}</td>
								<td style="padding-left:10px; text-align:center; width: 10%;">{{ recaudo[4] }}</td>
								<td style="padding-left:10px; text-align:center; width: 10%;">{{ recaudo[5] }}</td>
								<td style="padding-left:10px; text-align:center; width: 10%;">{{ recaudo[6] }}</td>
							</tr>
						</tbody>
					</table>
				</div>

				<div id="cargando" v-if="loading" class="loading">
					<span>Cargando...</span>
				</div>

			</article>
		</section>
	</form>

	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script src="servicios_publicos/refacturacion/cont-reflejarPagoMasivos.js"></script>

	</div>
	</div>
</body>

</html>