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
if (!checkPermisoLegacy("r", "acti-fichaTecnicaActivo.php")) {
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
	<title>:: IDEAL 10 - Activos Fijos</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
	<script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
	<script>

	</script>
	<style>
		input[type=file]::file-selector-button {
			margin-right: 20px;
			border: none;
			background: #084cdf;
			/* padding: 5px 5px; */
			border-radius: 10px;
			color: #fff;
			cursor: pointer;
			transition: background .2s ease-in-out;
		}

		input[type=file]::file-selector-button:hover {
			background: #0d45a5;
		}

		input.text,
		select.text,
		textarea.text {
			background: silver;
			border: 1px solid #393939;
			border-radius: 5px 5px 5px 5px;
			color: #393939;
			font-size: 12px;
			padding: 5px;
		}

		[v-cloak] {
			display: none;
		}

		.centrarSelect {

			height: 30px !important;
			text-align-last: center !important;
		}

		.aumentarTamaño {

			font-size: 15px;
		}

		.tamano01 {
			text-align: center !important;
		}
	</style>
</head>

<body>
	<header>
		<table>
			<tr>
				<script>
					barra_imagenes("acti");
				</script><?php cuadro_titulos(); ?>
			</tr>
		</table>
	</header>

	<form name="form2" method="post" action="" enctype="multipart/form-data">
		<section id="myapp" v-cloak>
			<nav>
				<table>
					<tr><?php menu_desplegable("acti"); ?></tr>
				</table>
					<div class="bg-white group-btn p-1">
						<button type="button" v-on:click="location.href=''" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Nuevo</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
							</svg>
						</button>
						<button type="button" v-on:click="" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Guardar</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
							</svg>
						</button>
						<button type="button" v-on:click="location.href=''" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Buscar</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
							</svg>
						</button>
						<button type="button" onClick="mypop=window.open('acti-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Nueva ventana</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
							</svg>
						</button>
					</div>
			</nav>

			<article>
				<div>
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="8">.: Ficha de activo fijo</td>
							<td class="cerrar" style='width:7%'><a onClick="location.href='acti-principal.php'">Cerrar</a></td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Placa:</td>
							<td>
								<input type="text" v-model="placa" @change="traeDatosFormulario" style="text-align:center;">
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Nombre:</td>
							<td colspan="3">
								<input type="text" v-model="nombre" style="width: 98%" readonly>
							</td>

							<td rowspan="10" colspan="2" style="text-align: right;"><img v-bind:src="img" alt="Foto" width="250" height="250"> </td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Fecha de compra:</td>
							<td>
								<input type="text" v-model="fechaCompra" style="text-align:center;" readonly>
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Fecha de activación:</td>
							<td>
								<input type="text" v-model="fechaActivacion" style="text-align:center;" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Fecha registro:</td>
							<td>
								<input type="text" v-model="fechaRegistro" style="text-align:center;" readonly>
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Valor activo:</td>
							<td>
								<input type="text" v-model="formatonumero(valorActivo)" style="text-align:center;" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Valor depreciado:</td>
							<td>
								<input type="text" v-model="formatonumero(valorDepreciado)" style="text-align:center;" readonly>
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Valor Corrección:</td>
							<td>
								<input type="text" v-model="formatonumero(valorCorreccion)" style="text-align:center;" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Referencia:</td>
							<td>
								<input type="text" v-model="referencia" readonly>
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Modelo:</td>
							<td>
								<input type="text" v-model="modelo" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Serie:</td>
							<td>
								<input type="text" v-model="serial" readonly>
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Estado:</td>
							<td>
								<input type="text" v-model="estadoActivo" style="width: 100%" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Clase:</td>
							<td colspan="3">
								<input type="text" v-model="clase" style="width: 100%" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Grupo:</td>
							<td colspan="3">
								<input type="text" v-model="grupo" style="width: 100%" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Tipo:</td>
							<td colspan="3">
								<input type="text" v-model="tipo" style="width: 100%" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Prototipo:</td>
							<td>
								<input type="text" v-model="prototipo" style="width: 100%" readonly>
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Area:</td>
							<td>
								<input type="text" v-model="area" style="width: 100%" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Ubicación:</td>
							<td>
								<input type="text" v-model="ubicacion" style="width: 100%" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Centro de costos:</td>
							<td>
								<input type="text" v-model="cc" style="width: 100%" readonly>
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Disposición de activo:</td>
							<td>
								<input type="text" v-model="disposicion" style="width: 100%" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Responsable:</td>
							<td colspan="3">
								<input type="text" v-model="responsable" style="width: 100%" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01">.: Foto:</td>
							<td>
								<input type="file" id="foto" @change="obtenerImagen">
							</td>
						</tr>
					</table>
				</div>

				<div id="cargando" v-if="loading" class="loading">
					<span>Cargando...</span>
				</div>
			</article>
		</section>
	</form>

	<script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
	<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script src="activos_fijos/fichaTecnica/acti-fichaTecnicaActivo.js?"></script>

</body>

</html>