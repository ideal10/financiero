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
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Planeacion estrategica</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
	<script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>

	<style>
		[v-cloak] {
			display: none;
		}
	</style>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'plan']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'plan']); ?>

	<form name="form2" method="post" action="">
		<section id="myapp" v-cloak>
			<nav>
					<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
						<div class="d-flex">
						<button type="button" v-on:click="location.href='plan-solicitudCertificadoPAA'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Nuevo</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
							</svg>
						</button>
						<button type="button" @click="guardar" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Guardar</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
							</svg>
						</button>
						<button type="button" v-on:click="location.href='plan-buscaCertificadoPAA'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Buscar</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
							</svg>
						</button>
						<button type="button" onClick="mypop=window.open('plan-principal','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
				<div>
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="6">.: Datos de plan de adquisición</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:10%;">.: Fecha solicitud:</td>
							<td style="width: 11%;">
								<input type="text" name="fechaSolicitud" value="<?php echo $_POST['fechaSolicitud'] ?>" onKeyUp="return tabular(event,this)" id="fechaSolicitud" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaSolicitud');" class="colordobleclik" autocomplete="off" onChange="" readonly>
							</td>

							<td class="textonew01" style="width:10%;">.: Código PAA:</td>
							<td style="width: 11%;">
								<input type="text" v-model="codPaa" @dblclick="despliegaModalPlan" class="colordobleclik">
							</td>

							<td class="textonew01" style="width:10%;">.: Descripción:</td>
							<td>
								<textarea v-model="descripcionPaa" style="width:100%" readonly></textarea>
							</td>
						<tr>

						<tr>
							<td class="textonew01" style="width:10%;">.: Observaciones:</td>
							<td colspan="5">
								<textarea v-model="observacion" style="width:100%"></textarea>
							</td>
						</tr>
					</table>

					<div class='subpantalla' style='height:50vh; width:100%; margin-top:0px;  overflow-x:hidden'>
						<table class='inicio'>
							<thead>
								<tr>
									<th class="titulosnew00" style="width: 20%;"> <input type="checkbox" v-model="select_all" @click="seleccionaTodos"> Solicitar todos</th>
									<th class="titulosnew00" style="width: 20%;">Código Producto</th>
									<th class="titulosnew00">Nombre</th>
								</tr>
							</thead>
							<tbody>
								<tr v-for="(produc,index) in productos" :key="produc.id" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
									<td style="width:5%; text-align:center;">
										<input type="checkbox" :value="produc.id" v-model="selected">
									</td>
									<td style="width:5%; text-align:center;"> {{ produc.id }} </td>
									<td style="text-align:center;"> {{ produc.nombre }} </td>
								</tr>
							</tbody>
						</table>
					</div>
				</div>

				<div v-show="showpaa">
					<transition name="modal">
						<div class="modal-mask">
							<div class="modal-wrapper">
								<div class="modal-container2">
									<table class="inicio ancho">
										<tr>
											<td class="titulos" colspan="2">Planes de adquisición anual</td>
											<td class="cerrar" style="width:7%" @click="showpaa = false">Cerrar</td>
										</tr>
										<tr>
											<td>
												<input type="text" v-model="searchPlan" v-on:keyup="filtroPaa" placeholder="Buscar por código o descripcion" style="width: 100%;">
											</td>
										</tr>
									</table>
									<table class='tablamv'>
										<thead>
											<tr style="text-align:center;">
												<th class="titulosnew00" style="width: 5%;">Código</th>
												<th class="titulosnew00">Descripción</th>
												<th class="titulosnew00" style="width: 25%;">Códigos UNSPSCS</th>
												<th class="titulosnew00" style="width: 25%;">Clasificadores</th>
												<th style="width: 1%;"></th>
											</tr>
										</thead>
										<tbody>
											<tr v-for="(plan,index) in planes" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" v-on:click="selecPaa(plan)">
												<td style="width:5%; text-align:center;"> {{ plan[0] }} </td>
												<td style="text-align:left;"> {{ plan[1] }} </td>
												<td style="width:25%; text-align:center;"> {{ plan[2] }} </td>
												<td style="width:25%; text-align:center;"> {{ plan[3] }} </td>
											</tr>
										</tbody>
									</table>
								</div>
							</div>
						</div>
					</transition>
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
	<script type="module" src="planeacion/solicitudCertificadoPAA/crear/plan-solicitudCertificadoPAA.js"></script>

	</div>
	</div>
</body>

</html>