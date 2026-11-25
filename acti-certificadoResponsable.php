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
if (!checkPermisoLegacy("w", "acti-menuCertificados.php")) {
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
	<title>IDEAL 10 SAS - Activos fijos</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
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
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'acti']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'acti']); ?>

	<form name="form2" method="post" action="">
		<section id="myapp" v-cloak>
			<nav>
					<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
						<div class="d-flex">
						<button type="button" onClick="mypop=window.open('acti-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Nueva ventana</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
							</svg>
						</button>
						<button type="button" @click='pdf()' class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
							<span>Exportar PDF</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
								<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
							</svg>
						</button>
						<button type="button" onclick="location.href='acti-menuCertificados'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
							<span>Atrás</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
							</svg>
						</button>
					</div>
						<?php getTemplateLegacy('legacyMenuSearch'); ?>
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
							<td class="textonew01" style="width:3.5cm;">.: Responsable:</td>
							<td style="width: 11%;">
								<input type="text" name="responsable" v-model="responsable" style="text-align: center;" @dblclick="despliegoTerceros" class="colordobleclik" readonly>
							</td>
							<td>
								<input type="text" name="nomResponsable" v-model="nomResponsable" style="width: 100%;" readonly>
							</td>

							<td class="textonew01" style="width:3.5cm;">.: Dependencia:</td>
							<td style="width: 11%;">
								<select v-model="dependencia" style="width: 90%; font-size: 10px; margin-top:4px">
									<option value="">Seleccionar dependencia</option>
									<option v-for="depen in dependencias" v-bind:value="depen[0]">
										{{ depen[0] }} - {{ depen[1] }}
									</option>
								</select>
							</td>

							<td>
								<button type="button" @click="buscarActivos" class="botonflechaverde">Buscar activos</button>
							</td>
						</tr>
					</table>

					<div class='subpantalla' style='height:64vh; width:99.2%; margin-top:0px; resize: vertical;'>
						<table class=''>
							<thead>
								<tr>
									<th class="titulosnew00" style="width:10%;">Placa</th>
									<th class="titulosnew00">Nombre</th>
									<th class="titulosnew00" style="width:10%;">Fecha compra</th>
									<th class="titulosnew00" style="width:10%;">Estado de activo</th>
									<th class="titulosnew00" style="width:15%;">Ubicación</th>
									<th class="titulosnew00" style="width:15%;">Dependencia</th>
								</tr>
							</thead>
							<tbody>
								<tr v-for="(activo,index) in listadoActivos" v-bind:class="(index % 2 ? 'saludo1a' : 'saludo2')" style="font: 100% sans-serif;">
									<td style="width:10%; text-align:center;">{{ activo[0] }}</td>
									<td style="text-align:center;">{{ activo[1] }}</td>
									<td style="width:10%; text-align:center;">{{ activo[2] }}</td>
									<td style="width:10%; text-align:center;">{{ activo[3] }}</td>
									<td style="width:15%; text-align:center;">{{ activo[4] }}</td>
									<td style="width:15%; text-align:center;">{{ activo[5] }}</td>

									<input type='hidden' name='placa[]' v-model="activo[0]">
									<input type='hidden' name='nombre[]' v-model="activo[1]">
									<input type='hidden' name='fecha[]' v-model="activo[2]">
									<input type='hidden' name='estado[]' v-model="activo[3]">
									<input type='hidden' name='ubicacion[]' v-model="activo[4]">
									<input type='hidden' name='dependencia[]' v-model="activo[5]">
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
			</article>
		</section>
	</form>

	<script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
	<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script type="module" src="activos_fijos/certificadoResponsable/acti-certificadoResponsable.js?<?= date('d_m_Y_h_i_s'); ?>"></script>

	</div>
	</div>
</body>

</html>