<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
session_start();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
titlepag();
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Contabilidad</title>
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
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
	<header>
		<table>
			<tr>
				<script>
					barra_imagenes("cont");
				</script><?php cuadro_titulos(); ?>
			</tr>
		</table>
	</header>
	<section id="myapp" v-cloak>
		<nav>
			<table>
				<tr><?php menu_desplegable("cont"); ?></tr>
			</table>
				<div class="bg-white group-btn p-1">
					<button type="button" onClick="location.href='cont-cierrecostos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
					<button type="button" onClick="mypop=window.open('cont-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
						<span>Nueva ventana</span>
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
							<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
						</svg>
					</button>
				</div>
		</nav>
		<article>
			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="8">Cierre de costos</td>
					<td class="cerrar" style="width:7%" onClick="location.href='cont-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="tamano01" style="width:2.5cm;">Fecha Inicial:</td>
					<td style="width:10%;"><input type="text" name="fecha" value="<?php echo $_POST['fecha'] ?>" onKeyUp="return tabular(event,this)" id="fc_1198971545" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" autocomplete="off" onChange="" readonly></td>
					<td class="tamano01" style="width:2.5cm;">Fecha Final:</td>
					<td style="width:10%;"><input type="text" name="fecha2" value="<?php echo $_POST['fecha2'] ?>" onKeyUp="return tabular(event,this)" id="fc_1198971546" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971546');" class="colordobleclik" autocomplete="off" onChange="" readonly></td>
					<td colspan="2" style="padding-bottom:0px"><em class="botonflechaverde" v-on:Click="buscarCentroCostos();">Buscar</em></td>
					<td></td>
				</tr>
			</table>
			<div class='subpantalla' style='height:66vh; width:99.2%; margin-top:0px; overflow:hidden'>
				<table class='tablamv'>
					<thead>
						<tr style="text-align:Center;">
							<th class="titulosnew00" style="width:6%;">Consecutivo</th>
							<th class="titulosnew00" style="width:10%;">Fecha</th>
							<th class="titulosnew00">Descripción</th>
							<th class="titulosnew00" style="width:6%;">Estado</th>
							<th class="titulosnew01" style="width:6%;">Deshacer</th>
						</tr>
					</thead>
					<tbody>
						<tr v-show="!existeInformacion">
							<td colspan="7">
								<div style="text-align: center; color:turquoise; font-size:large" class="h4 text-primary text-center">
									Utilice los filtros para buscar informaci&oacute;n.
								</div>
							</td>
						</tr>
						<tr v-for="(detalle, index) in detalles" v-bind:class="index % 2 ? 'contenidonew00' : 'contenidonew01'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
							<td style="width:6%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ detalle[0] }}</td>
							<td style="width:10%;font: 120% sans-serif; padding-left:5px; text-align:center;">{{ detalle[1] }}</td>
							<td style="font: 120% sans-serif; padding-left:5px;">{{ detalle[2] }}</td>
							<td style="width:6%; font: 120% sans-serif; padding-left:5px;text-align:center;">{{ comprobarEstado(detalle[3]) }}</td>
							<td style="width:6%; font: 120% sans-serif; padding-left:5px;text-align:center;">
								<img v-show="index == 0" src='imagenes/flechades.png' title='Deshacer' v-on:Click='deshacer(detalle[0],detalle[1]);' style='width:20px' />
							</td>
						</tr>
					</tbody>
				</table>
			</div>
			<div id="cargando" v-if="loading" class="loading">
				<span>Cargando...</span>
			</div>
		</article>
	</section>

	<script type="module" src="./contabilidad_vue/centroCosto/buscar/cont-buscaCierreCostos.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
</body>

</html>