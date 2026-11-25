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
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Parametrización</title>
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
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'para']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'para']); ?>

	<section id="myapp" v-cloak>
		<input type="hidden" value="1" ref="pageType">
		<div class="loading-container" v-show="isLoading">
			<p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
		</div>
		<nav>
			<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
				<div class="d-flex">
				<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="window.location.reload()">
					<span>Nuevo</span>
					<svg viewBox="0 -960 960 960">
						<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z" />
					</svg>
				</button>
				<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="save()">
					<span>Guardar</span>
					<svg viewBox="0 -960 960 960">
						<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z" />
					</svg>
				</button>
				<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="location.href='acti-buscatipo'">
					<span>Buscar</span>
					<svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960">
						<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z" />
					</svg>
				</button>
				<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('para-principal.php','',''); mypop.focus();">
					<span>Nueva ventana</span>
					<svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960">
						<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
					</svg>
				</button>
			</div>
				<?php getTemplateLegacy('legacyMenuSearch'); ?>
			</div>
		</nav>
		<article>
			<div class="bg-white">
				<div>
					<h2 class="titulos m-0">Crear clasificación</h2>
					<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>

					<div>
						<div class="form-control w-15">
							<label class="form-label m-0" for="">Tipo creación</label>
							<select v-model="tipoCreacion">
								<option value="1">Clase</option>
								<option value="2">Grupo</option>
								<option value="3" selected>Tipo</option>
							</select>
						</div>
					</div>

					<div class="d-flex">
						<div class="form-control" v-show="tipoCreacion != 1">
							<label class="form-label m-0" for="">Clase<span class="text-danger fw-bolder">*</span>:</label>
							<select v-model="data.claseId">
								<option value="0" selected>Seleccione</option>
								<option v-for="(clase,index) in clases" :key="index" :value="clase.codigo">{{clase.codigo}} - {{clase.nombre}}</option>
							</select>
						</div>

						<div class="form-control" v-show="tipoCreacion == 3">
							<label class="form-label m-0" for="">Grupo<span class="text-danger fw-bolder">*</span>:</label>
							<select v-model="data.grupoId">
								<option value="0" selected>Seleccione</option>
								<option v-for="(grupo,index) in grupos" v-if="data.claseId == grupo.niveluno" :key="index" :value="grupo.codigo">{{grupo.codigo}} - {{grupo.nombre}}</option>
							</select>
						</div>
					</div>

					<div class="d-flex">
						<div class="form-control w-25">
							<label class="form-label m-0" for="">Cod<span class="text-danger fw-bolder">*</span>:</label>
							<input type="text" v-model="data.tipoId" maxlength="3" class="text-center">
						</div>

						<div class="form-control">
							<label class="form-label m-0" for="">Nombre<span class="text-danger fw-bolder">*</span>:</label>
							<input type="text" v-model="data.nameTipo">
						</div>

						<div class="form-control w-50" v-show="tipoCreacion == 3">
							<label class="form-label m-0" for="">Meses depreciación<span class="text-danger fw-bolder">*</span>:</label>
							<input type="number" v-model="data.meses" class="text-center">
						</div>

						<div class="form-control w-50" v-show="tipoCreacion == 3">
							<label class="form-label m-0" for="">% Salvamento<span class="text-danger fw-bolder">*</span>:</label>
							<input type="number" v-model="data.salvamento" class="text-center">
						</div>
					</div>
				</div>
			</div>
		</article>
	</section>

	<script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
	<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script type="module" src="activos_fijos/clasificacion/js/clasificacion_functions.js"></script>

	</div>
	</div>
</body>

</html>