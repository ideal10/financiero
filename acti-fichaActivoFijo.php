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
if (!checkPermisoLegacy("r", "acti-reporteActivosFijos.php")) {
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
			document.form2.action = "ficha_activos_fijos_pdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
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
						<button type="button" v-on:click="guardar" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
						<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
							<span>Exportar PDF</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
								<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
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
								<input type="text" v-model="placa" name="placa" style="text-align:center;" readonly>
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Nombre:</td>
							<td colspan="3">
								<input type="text" v-model="nombre" name="nombre" style="width: 98%">
							</td>

							<td rowspan="10" colspan="2" style="text-align: right;"><img v-bind:src="img" alt="Foto" width="250" height="250" name="nombrefoto"> </td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Fecha de compra:</td>
							<td>
								<input type="text" name="fechaCompra" value="<?php echo $_POST['fechaCompra'] ?>" onKeyUp="return tabular(event,this)" id="fechaCompra" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaCompra');" class="colordobleclik" autocomplete="off" onchange="" readonly>
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Fecha de activación:</td>
							<td>
								<input type="text" name="fechaActivacion" value="<?php echo $_POST['fechaActivacion'] ?>" onKeyUp="return tabular(event,this)" id="fechaActivacion" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaActivacion');" class="colordobleclik" autocomplete="off" onChange="" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Fecha registro:</td>
							<td>
								<input type="text" v-model="fechaRegistro" name="fechaRegistro" style="text-align:center;" readonly>
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Valor activo:</td>
							<td>
								<input type="text" v-model="formatonumero(valorActivo)" name="valorActivo" style="text-align:center;" @dblclick="actualizaFechaCompra" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Valor depreciado:</td>
							<td>
								<input type="text" v-model="formatonumero(valorDepreciado)" name="valorDepreciado" style="text-align:center;" readonly>
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Valor Corrección:</td>
							<td>
								<input type="text" v-model="formatonumero(valorCorreccion)" name="valorCorreccion" style="text-align:center;" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Referencia:</td>
							<td>
								<input type="text" v-model="referencia" name="referencia">
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Modelo:</td>
							<td>
								<input type="text" v-model="modelo" name="modelo">
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Serial:</td>
							<td>
								<input type="text" v-model="serial" name="serial">
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Estado:</td>
							<td>
								<input type="text" v-model="estadoActivo" name="estadoActivo" style="width: 100%" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Clase:</td>
							<td colspan="3">
								<input type="text" v-model="clase" name="clase" style="width: 100%" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Grupo:</td>
							<td colspan="3">
								<input type="text" v-model="grupo" name="grupo" style="width: 100%" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Tipo:</td>
							<td colspan="3">
								<input type="text" v-model="tipo" name="tipo" style="width: 100%" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Prototipo:</td>
							<td>
								<select v-model="prototipo" name="prototipo" id="prototipo" style="width: 90%; font-size: 10px; margin-top:4px">
									<option value="">Seleccionar prototipo</option>
									<option v-for="proto in prototipos" v-bind:value="proto[0]">
										{{ proto[0] }} - {{ proto[1] }}
									</option>
								</select>
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Dependencia:</td>
							<td>
								<select v-model="area" name="area" id="area" style="width: 90%; font-size: 10px; margin-top:4px">
									<option value="">Seleccionar dependencia</option>
									<option v-for="depen in dependencias" v-bind:value="depen[0]">
										{{ depen[0] }} - {{ depen[1] }}
									</option>
								</select>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Ubicación:</td>
							<td style="width: 11%;">
								<select v-model="ubicacion" name="ubicacion" id="ubicacion" style="width: 99%; font-size: 10px; margin-top:4px">
									<option value="">Seleccionar ubicación</option>
									<option v-for="ubi in ubicaciones" v-bind:value="ubi[0]">
										{{ ubi[0] }} - {{ ubi[1] }}
									</option>
								</select>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Centro de costos:</td>
							<td>
								<input type="text" v-model="cc" name="cc" style="width: 100%" readonly>
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Disposición de activo:</td>
							<td>
								<input type="text" v-model="disposicion" name="disposicion" style="width: 100%" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Responsable:</td>
							<td colspan="3">
								<input type="text" v-model="responsable" name="responsable" @dblclick="despliegaModalResponsable" style="width: 100%" class="colordobleclik" readonly>
							</td>
						</tr>

						<tr>
							<td class="textonew01">.: Foto:</td>
							<td>
								<input type="file" id="foto" @change="obtenerImagen">
							</td>

							<td class="textonew01">.: Ficha tecnica:</td>
							<td>
								<input type="file" id="ficha" @change="obtenerFicha">
							</td>
						</tr>
					</table>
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
												<input type="text" v-model="searchCedula" v-on:keyup="filtroCedulaResponsable" placeholder="Buscar por número de cedula" style="width: 100%;">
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
			</article>
		</section>
	</form>

	<script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
	<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script type="module" src="activos_fijos/reporte_activos/acti-fichaActivoFijo.js?"></script>

</body>

</html>