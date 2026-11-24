<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("u", "teso-mediosdepagonew.php")) {
	header("location: index2");
	die();
}
titlepag();
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Parametrización</title>
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'para']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'para']); ?>

	<span id="todastablas2"></span>
	<section id="myapp" v-cloak>
		<nav>
				<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
					<div class="d-flex">
					<button type="button" v-on:Click="location.href='teso-mediosdepagonew.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
						<span>Nuevo</span>
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
							<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
						</svg>
					</button>
					<button type="button" v-on:click="validareditar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
						<span>Guardar</span>
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
							<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
						</svg>
					</button>
					<button type="button" v-on:Click="location.href='teso-mediosdepagonewbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
						<span>Buscar</span>
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
							<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
						</svg>
					</button>
					<button type="button" v-on:Click="mypop=window.open('para-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
						<span>Nueva ventana</span>
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
							<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
						</svg>
					</button>
					<button type="button" v-on:Click="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
						<span>Duplicar pantalla</span>
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
							<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
						</svg>
					</button>
				</div>
					<?php getTemplateLegacy('legacyMenuSearch'); ?>
				</div>
		</nav>
		<article>
			<div class="tabsmeci" style="height:74.5vh; width:99.6%">
				<div class="tab">
					<input type="radio" id="tab-1" name="tabgroup1" v-model="tabgroup1" value="1" disabled>
					<label for="tab-1">Tesoreria</label>
					<div class="content" style="overflow:hidden;">
						<table class="inicio ancho">
							<tr>
								<td class="titulos" colspan="4">Crear Medio de Pago </td>
								<td class="cerrar" style="width:7%" v-on:Click="location.href='para-principal.php'">Cerrar</td>
							</tr>
							<tr>
								<td style="width:2.5cm;" class="tamano01">C&oacute;digo:</td>
								<td style="width:10%;"><input type="text" v-model="vcodigo" readonly></td>
								<td style="width:2.5cm;" class="tamano01">Nombre:</td>
								<td><input type="text" v-model="vnombre" style="width:100%;"></td>
							</tr>
						</table>
						<table class="inicio ancho">
							<tr>
								<td colspan="5" class="titulos">Detalle Medio de Pago</td>
							</tr>
							<tr>
								<td style="width:3cm;" class="tamano01">Cuenta Contable: </td>
								<td style="width:15%;" valign="middle">
									<input type="text" v-model="vcuenta" style="width:100%" onKeyPress="return solonumeros(event)" title='Listado Cuentas Contables' class="colordobleclik" autocomplete="off" v-on:dblclick='toggleModalCuentas' v-on:change="verificacuenta()">
								</td>
								<td>
									<input type="text" v-model="vncuenta" style="width:100%;" readonly>
								</td>
								<td style="width:7%"></td>
							</tr>
							<tr>
								<td class="tamano01">Tercero:</td>
								<td>
									<input type="text" v-model="vtercero" style="width:100%;" title='Listado Terceros' onKeyPress="javascript:return solonumeros(event)" class="colordobleclik" autocomplete="off" v-on:dblclick='toggleModalTerceros'>
								</td>
								<td>
									<input type="text" v-model="vntercero" style="width:100%;" readonly>
								</td>
								<td style="width:7%"></td>
							</tr>
						</table>
						<input type="hidden" id="oculto" name="oculto" value="1">
					</div>
				</div>
				<div class="tab">
					<input type="radio" id="tab-2" name="tabgroup1" v-model="tabgroup1" value="2" disabled>
					<label for="tab-2">Nomina</label>
					<div class="content" style="overflow:hidden;">
						<table class="inicio ancho">
							<tr>
								<td class="titulos" colspan="4">Crear Medio de Pago </td>
								<td class="cerrar" style="width:7%" v-on:Click="location.href='teso-principal.php'">Cerrar</td>
							</tr>
							<tr>
								<td style="width:2.5cm;" class="tamano01">C&oacute;digo:</td>
								<td style="width:10%;"><input type="text" v-model="vcodigon" readonly></td>
								<td style="width:2.5cm;" class="tamano01">Nombre:</td>
								<td><input type="text" v-model="vnombren" style="width:100%;"></td>
							</tr>
						</table>
						<table class="inicio ancho">
							<tr>
								<td colspan="5" class="titulos">Detalle Medio de Pago</td>
							</tr>
							<tr>
								<td style="width:3cm;" class="tamano01">Cuenta Contable: </td>
								<td style="width:15%;" valign="middle">
									<input type="text" v-model="vcuentan" style="width:100%" onKeyPress="return solonumeros(event)" title='Listado Cuentas Contables' class="colordobleclik" autocomplete="off" v-on:dblclick='toggleModalCuentas' v-on:change="verificacuenta()">
								</td>
								<td>
									<input type="text" v-model="vncuentan" style="width:100%;" readonly>
								</td>
								<td style="width:7%"></td>
							</tr>
						</table>
					</div>
				</div>
			</div>
			<div v-show="showModalCuentas">
				<transition name="modal">
					<div class="modal-mask">
						<div class="modal-wrapper">
							<div class="modal-container2">
								<table class="inicio ancho">
									<tr>
										<td class="titulos" colspan="2">SELECCIONAR CUENTA</td>
										<td class="cerrar" style="width:7%" @click="showModalCuentas = false">Cerrar</td>
									</tr>
									<tr>
										<td class="tamano01" style="width:3cm">Cuenta:</td>
										<td><input type="text" class="form-control" placeholder="Buscar por numero de cuenta" v-on:keyup="buscarCuentas" v-model="searchCuenta.keywordCuenta" style="width:100%" /></td>
									</tr>
								</table>
								<table class='tablamv'>
									<thead>
										<tr style="text-align:Center;">
											<th class="titulosnew02">Resultados Busqueda</th>
										</tr>
										<tr style="text-align:Center;">
											<th class="titulosnew00" style="width:6%;">Item</th>
											<th class="titulosnew00" style="width:15%;">Cuenta</th>
											<th class="titulosnew00">Descripción</th>
											<th class="titulosnew00" style="width:15%;">Tipo</th>
											<th class="titulosnew00" style="width:6%;">Estado</th>
										</tr>
									</thead>
									<tbody>
										<tr v-for="(infocuenta,index) in infocuentas" v-on:click="infocuenta[5].toUpperCase() == 'AUXILIAR' ? ingresarCuenta(infocuenta[0],infocuenta[1]) : ''" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
											<td style="font: 120% sans-serif; padding-left:10px; width:6%;">{{ index + 1 }}</td>
											<td style="font: 120% sans-serif; padding-left:10px; width:15%;">{{ infocuenta[0] }}</td>
											<td style="font: 120% sans-serif; padding-left:10px;">{{ infocuenta[1] }}</td>
											<td style="font: 120% sans-serif; padding-left:10px; width:15%; text-align:Center;">{{ infocuenta[5] }}</td>
											<td style="font: 120% sans-serif; padding-left:10px; width:6%; text-align:Center;">{{ infocuenta[6] }}</td>
										</tr>
									</tbody>
								</table>
							</div>
						</div>
					</div>
				</transition>
			</div>
			<div v-show="showModalTerceros">
				<transition name="modal">
					<div class="modal-mask">
						<div class="modal-wrapper">
							<div class="modal-container2">
								<table class="inicio ancho">
									<tr>
										<td class="titulos" colspan="2">SELECCIONAR TERCERO</td>
										<td class="cerrar" style="width:7%" @click="showModalTerceros = false">Cerrar</td>
									</tr>
									<tr>
										<td class="tamano01" style="width:3cm">Documento:</td>
										<td><input type="text" class="form-control" placeholder="Buscar por nombre o documento" v-on:keyup="buscarTerceros" v-model="searchTercero.keywordTercero" style="width:100%" /></td>
									</tr>
								</table>
								<table class='tablamv'>
									<thead>
										<tr style="text-align:Center;">
											<th class="titulosnew02">Resultados Busqueda</th>
										</tr>
										<tr style="text-align:Center;">
											<th class="titulosnew00" style="width:6%;">Item</th>
											<th class="titulosnew00">Razon Social</th>
											<th class="titulosnew00" style="width:15%;">Primer Apellido</th>
											<th class="titulosnew00" style="width:15%;">Segundo Apellido</th>
											<th class="titulosnew00" style="width:15%;">Primer Nombre</th>
											<th class="titulosnew00" style="width:15%;">Segundo Nombre</th>
											<th class="titulosnew00" style="width:15%; ">Documento</th>
										</tr>
									</thead>
									<tbody>
										<tr v-for="(infotercero,index) in infoterceros" v-on:click="ingresarTercero(infotercero[0], infotercero[1], infotercero[2], infotercero[3], infotercero[4], infotercero[5])" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
											<td style="font: 120% sans-serif; padding-left:10px; width:6%;">{{ index + 1 }}</td>
											<td style="font: 120% sans-serif; padding-left:10px;">{{ infotercero[0] }}</td>
											<td style="font: 120% sans-serif; padding-left:10px; width:15%;">{{ infotercero[1] }}</td>
											<td style="font: 120% sans-serif; padding-left:10px; width:15%;">{{ infotercero[2] }}</td>
											<td style="font: 120% sans-serif; padding-left:10px; width:15%;">{{ infotercero[3] }}</td>
											<td style="font: 120% sans-serif; padding-left:10px; width:15%;">{{ infotercero[4] }}</td>
											<td style="font: 120% sans-serif; padding-left:10px; width:15%; text-align:right;">{{ infotercero[5] }}</td>
										</tr>
									</tbody>
								</table>
							</div>
						</div>
					</div>
				</transition>
			</div>
			<div id="cargando" v-if="loading" class="loading" style="z-index: 9999;">
				<span>Cargando...</span>
			</div>
		</article>
		<input type="hidden" v-model="idmedio" :value="idmedio=<?php echo $_GET['idr']; ?>" />
		<input type="hidden" v-model="idtipo" :value="idtipo=<?php echo $_GET['tipo']; ?>" />
	</section>
	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script src="vue/tesoreria/teso-mediosdepagonew.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	</div>
	</div>
</body>

</html>