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
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<style>
		[v-cloak] {
			display: none;
		}
	</style>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'para']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'para']); ?>
	<section id="myapp" v-cloak>
		<input type="hidden" value="2" ref="pageType">
		<input type="hidden" value="CP" ref="tipo">
		<input type="hidden" value="2" ref="modulo">
		<div class="loading-container" v-show="isLoading">
			<p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
		</div>
		<div class="main-container">
			<nav>
				<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
					<div class="d-flex">
					<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="location.href='cont-creaFuncionamientoComercializacion.php'">
						<span>Nuevo</span>
						<svg viewBox="0 -960 960 960">
							<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z" />
						</svg>
					</button>
					<button type="button" @click="save()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
						<span>Guardar</span>
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
							<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
						</svg>
					</button>
					<button type="button" @click='window.location.reload()' class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
						<span>Buscar</span>
						<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
							<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
						</svg>
					</button>
					<button type="button" @click="mypop=window.open('para-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
						<span>Nueva ventana</span>
						<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
							<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
						</svg>
					</button>
					<button type="button" @click="window.location.href='cont-menuComercio.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
				<h2 class="titulos m-0">Gastos de comercialización - Funcionamiento Permanente</h2>
				<div class="d-flex">
					<div class="form-control">
						<label class="form-label">Buscar:</label>
						<input type="search" v-model="txtSearch" @keyup="filter('inputSearch')" placeholder="Busca por código o nombre">
					</div>
				</div>

				<div class="table-responsive">
					<table class="table table-hover fw-normal">
						<thead>
							<tr>
								<th class="text-left w-15">Cóodigo</th>
								<th>Nombre</th>
							</tr>
						</thead>
						<tbody>
							<tr v-for="(data, index) in arrData" :key="index" @dblclick="location.href='cont-editaFuncionamientoComercializacion.php?cod='+data.codigo">
								<td class="text-center">{{ data.codigo }}</td>
								<td>{{ data.nombre }}</td>
							</tr>
						</tbody>
					</table>
				</div>
			</article>
		</div>
	</section>
	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script type="module" src="contabilidad_vue/parametros_contables/js/functions_presupuesto.js?" <?= date('d_m_Y_h_i_s'); ?>></script>
	</div>
	</div>
</body>

</html>