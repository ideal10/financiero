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
if (!checkPermisoLegacy("u", "acti-gestiondelosactivos.php")) {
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
		function pdf() {
			document.form2.action = "acti-certificadoResponsablePDF.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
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
			/* width: 100% !important; */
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

	<form name="form2" method="post" action="">
		<section id="myapp" v-cloak>
			<nav>
				<table>
					<tr><?php menu_desplegable("acti"); ?></tr>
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
						<button type="button" onclick="location.href='acti-gestiondelosactivos'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
							<span>Atrás</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
							</svg>
						</button>
					</div>
			</nav>

			<article>
				<div>
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="12">.: Certificado de activos</td>
							<td class="cerrar" style="width:4%" onClick="location.href='acti-principal.php'">Cerrar</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Número de Activo:</td>
							<td style="width: 11%;">
								<input type="text" name="numeroActivo" v-model="numeroActivo" @dblclick="despliegoModalActivos" style="text-align: center;" class="colordobleclik" readonly>
							</td>
							<td>
								<input type="text" name="nomActivo" v-model="nomActivo" style="width: 100%;" readonly>
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Fecha:</td>
							<td>
								<input type="text" name="fechaRegistro" value="<?php echo $_POST['fechaRegistro'] ?>" onKeyUp="return tabular(event,this)" id="fechaRegistro" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaRegistro');" class="colordobleclik" autocomplete="off" onChange="" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Actual responsable:</td>
							<td style="width: 11%;">
								<input type="text" name="actualResponsable" v-model="actualResponsable" style="text-align: center;" readonly>
							</td>
							<td>
								<input type="text" name="actualNomResponsable" v-model="actualNomResponsable" style="width: 100%;" readonly>
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Nuevo responsable:</td>
							<td style="width: 11%;">
								<input type="text" name="responsable" v-model="responsable" style="text-align: center;" @dblclick="despliegoTerceros" class="colordobleclik" readonly>
							</td>
							<td>
								<input type="text" name="nomResponsable" v-model="nomResponsable" style="width: 100%;" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Motivo de cambio:</td>
							<td colspan="2">
								<textarea name="motivo" v-model="motivo" style="width:100%"></textarea>
							</td>
							<td></td>

							<td style=" height: 30px;"><em class="botonflecha" v-on:click="generaYguarda">Generar PDF</em></td>
						</tr>
					</table>

					<div class='subpantalla' style='height:50vh; width:99.2%; margin-top:0px; resize: vertical;'>
						<table class=''>
							<thead>
								<tr style="text-align:Center;">
									<th class="titulosnew02" colspan="10">Historial de responsables</th>
								</tr>
								<tr>
									<th class="titulosnew00" style="width:30%;">Responsable</th>
									<th class="titulosnew00" style="width:10%;">Fecha</th>
									<th class="titulosnew00">Motivo</th>
								</tr>
							</thead>
							<tbody>
								<tr v-for="(historial,index) in historialResponsables" v-bind:class="(index % 2 ? 'saludo1a' : 'saludo2')" style="font: 100% sans-serif;">
									<td style="width:30%; text-align:center;">{{ historial[0] }}</td>
									<td style="width:10%; text-align:center;">{{ historial[1] }}</td>
									<td style="text-align:center;">{{ historial[2] }}</td>
								</tr>
							</tbody>
						</table>
					</div>
				</div>

				<div id="cargando" v-if="loading" class="loading">
					<span>Cargando...</span>
				</div>

				<div v-show="showModalResponsables">
					<transition name="modal">
						<div class="modal-mask">
							<div class="modal-wrapper">
								<div class="modal-container">
									<table class="inicio ancho">
										<tr>
											<td class="titulos" colspan="2">Listado terceros</td>
											<td class="cerrar" style="width:7%" @click="showModalResponsables = false">Cerrar</td>
										</tr>

										<tr>
											<td class="textonew01" style="text-align:center;">Cedula:</td>
											<td>
												<input type="text" v-model="searchCedula" v-on:keyup="filtroResponsable" placeholder="Buscar por número de cedula" style="width: 100%;">
											</td>
										</tr>
									</table>
									<table class='tablamv'>
										<thead>
											<tr style="text-align:center;">
												<th class="titulosnew00" style="width: 20%;">Documento</th>
												<th class="titulosnew00">Nombre o razón social</th>
												<th style="width: 1%;"></th>
											</tr>
										</thead>
										<tbody>
											<tr v-for="(tercero,index) in terceros" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" v-on:click="seleccionaResponsable(tercero[0], tercero[1])">
												<td style="width:20%; text-align:center;"> {{ tercero[0] }} </td>
												<td style="text-align:left;"> {{ tercero[1] }} </td>
											</tr>
										</tbody>
									</table>
								</div>
							</div>
						</div>
					</transition>
				</div>

				<div v-show="showModalActivos">
					<transition name="modal">
						<div class="modal-mask">
							<div class="modal-wrapper">
								<div class="modal-container">
									<table class="inicio ancho">
										<tr>
											<td class="titulos" colspan="2">Listado de activos</td>
											<td class="cerrar" style="width:7%" @click="showModalActivos = false">Cerrar</td>
										</tr>

										<tr>
											<td class="textonew01" style="text-align:center;">Activo:</td>
											<td>
												<input type="text" v-model="searchActivo" v-on:keyup="filtroActivo" placeholder="Buscar por placa o nombre" style="width: 100%;">
											</td>
										</tr>
									</table>
									<table class='tablamv'>
										<thead>
											<tr style="text-align:center;">
												<th class="titulosnew00" style="width: 20%;">Número de activo</th>
												<th class="titulosnew00">Nombre</th>
												<th style="width: 1%;"></th>
											</tr>
										</thead>
										<tbody>
											<tr v-for="(activo,index) in activos" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" v-on:click="seleccionaActivo(activo)">
												<td style="width:20%; text-align:center;"> {{ activo[0] }} </td>
												<td style="text-align:left;"> {{ activo[1] }} </td>
											</tr>
										</tbody>
									</table>
								</div>
							</div>
						</div>
					</transition>
				</div>

			</article>
		</section>
	</form>

	<script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
	<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script type="module" src="activos_fijos/cambioResponsable/acti-trasladoResponsable.js"></script>

</body>

</html>