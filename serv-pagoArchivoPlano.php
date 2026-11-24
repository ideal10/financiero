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
if (!checkPermisoLegacy("w", "serv-pagoArchivoPlano.php")) {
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
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

	<form name="form2" method="post" action="">
		<section id="myapp" v-cloak>
			<nav>
					<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
						<div class="d-flex">
						<button type="button" v-on:click="location.href=''" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
						<button type="button" v-on:click="location.href=''" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Buscar</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
							</svg>
						</button>
						<button type="button" onClick="mypop=window.open('serv-principal','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
							<td class="titulos" colspan="8">.: Recaudo por archivo plano</td>
							<td class="cerrar" style="width:4%" onClick="location.href='acti-principal.php'">Cerrar</td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Archivo plano:</td>
							<td><input type="file" ref="doc" accept=".txt" @change="readFile()" /></td>
							<td><input type="button" @click="mostrar" value="Cargar informacion"></td>
						</tr>

						<tr>
							<td class="textonew01" style="width:3.5cm;">.: Fecha de pago:</td>
							<td><input type="text" v-model="fechaRecaudo" style="text-align: center;" readonly></td>

							<td class="textonew01" style="width:3.5cm;">.: Fecha de archivo:</td>
							<td><input type="text" v-model="fechaArchivo" style="text-align: center;" readonly></td>

							<td class="textonew01" style="width:3.5cm;">.: Cuenta de banco:</td>
							<td><input type="text" v-model="numeroBanco" readonly></td>
						</tr>
					</table>

					<div class='subpantalla' style='height:40vh; width:100%; margin-top:0px;  overflow-x:hidden'>
						<table class='inicio'>
							<tbody>
								<tr>
									<th class="titulosnew00" style="width: 10%;">consecutivo</th>
									<th class="titulosnew00" style="width: 10%;">numero factura</th>
									<th class="titulosnew00" style="width: 10%;">codigo de usuario</th>
									<th class="titulosnew00">nombre</th>
									<th class="titulosnew00" style="width: 10%;">valor de pago</th>
									<th class="titulosnew00" style="width: 10%;">estado de pago</th>
								</tr>

								<tr v-for="(dato,index) in datos" v-bind:class="(index % 2 ? 'saludo1a' : 'saludo2')">
									<td style="text-align: center;">{{ dato[0] }}</td>
									<td style="text-align: center;">{{ dato[1] }}</td>
									<td style="text-align: center;">{{ dato[4] }}</td>
									<td>{{ dato[5] }}</td>
									<td style="text-align: center;">{{ formatonumero(dato[6]) }}</td>
									<td style="text-align: center;">
										<span v-if="dato[7] == 'S'" style="padding:4px; border-radius:5px; background:#FFFF00;color:#000;font-weight:bold">Pendiente de pago</span>
										<span v-if="dato[7] == 'A'" style="padding:4px; border-radius:5px; background:#0000ff;color:#fff;font-weight:bold">Acuerdo de pago</span>
										<span v-if="dato[7] == 'P'" style="padding:4px; border-radius:5px; background:#008000;color:#fff;font-weight:bold">Pago realizado</span>
										<span v-if="dato[7] == 'V'" style="padding:4px; border-radius:5px; background:#FF0000;color:#fff;font-weight:bold">Vencida</span>
									</td>
								</tr>
							</tbody>
						</table>
					</div>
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
	<script type="module" src="servicios_publicos/recaudoArchivoPlano/serv-pagoArchivoPlano.js"></script>

	</div>
	</div>
</body>

</html>