<?php
require 'comun.inc';
require 'funciones.inc';
session_start();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header('Cache-control: private'); // Arregla IE 6
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
date_default_timezone_set('America/Bogota');
titlepag();
if (!checkPermisoLegacy("r", "serv-asigna-novedades.php")) {
    header("location: index2");
    die();
}
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=utf8" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: IDEAL 10 - Servicios P&uacute;blicos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script src="vue/vue.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>

	<!-- sweetalert2 -->
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">

	<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" integrity="sha384-9aIt2nRpC12Uk9gS9baDl411NQApFmC26EwAOH8WgZl5MYYxFfc+NcPb1dKGj7Sk" crossorigin="anonymous">

	<link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
	<script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>

	<style>
		.modal-mask {
			position: fixed;
			z-index: 9998;
			top: 0;
			left: 0;
			width: 100%;
			height: 100%;
			background-color: rgba(0, 0, 0, .5);
			display: table;
			transition: opacity .3s ease;
		}

		.modal-wrapper {
			display: table-cell;
			vertical-align: middle;
		}

		.modal-body {
			max-height: 500px;
			overflow-y: scroll;
		}

		.modal-intermetio {
			margin: 0 15px;
			font-family: helvética !important;
			font-size: 26px !important;
			padding: 10px 0;
		}

		.modal-intermedio-agregar {
			text-align: right;
			padding: 4px;
			margin-top: 6px;
			margin-right: 20px
		}

		.modal-body_1 {
			padding-top: 15px;
			height: 40px;
		}

		.loader-table {
			/* background-color: #dff9fb;
				opacity: .5; */
			display: flex;
			align-items: center;
			justify-content: center;
			height: 75%;
		}

		.spinner {
			border: 4px solid rgba(0, 0, 0, 0.2);
			border-left-color: #39C;
			border-radius: 50%;
			width: 50px;
			height: 50px;
			animation: spin .9s linear infinite;
		}

		@keyframes spin {
			to {
				transform: rotate(360deg);
			}
		}

		.modal-container1 {
			width: 50%;
			margin: 0px auto;
			padding: 20px 30px;
			text-align: left;
			background: linear-gradient(#99bbcc, #B6CEDA);
			border-radius: 10px;
			box-shadow: 0 2px 8px rgba(0, 0, 0, .33);
			transition: all .3s ease;
		}

		[v-cloak] {
			display: none;
		}

		label {
			font-size: 13px;
		}

		input {
			height: calc(1em + 0.6rem + 0.5px) !important;
			font-size: 14px !important;
			margin-top: 4px !important;
		}
	</style>
</head>

<body>
	<div class="subpantalla" style="height:640px; width:99.6%; overflow:hidden;">
		<div id="myapp" style="height:inherit;" v-cloak>
			<div>
				<table>
					<tr>
						<script>
							barra_imagenes("serv");
						</script>
						<?php cuadro_titulos(); ?>
					</tr>

					<tr>
						<?php menu_desplegable("serv"); ?>
					</tr>

				</table>
					<div class="bg-white group-btn p-1">
						<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Nuevo</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
							</svg>
						</button>
						<button type="button" v-on:click="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
						<button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Agenda</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
							</svg>
						</button>
						<button type="button" onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Nueva ventana</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
							</svg>
						</button>
						<button type="button" onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Duplicar pantalla</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
							</svg>
						</button>
					</div>
			</div>

			<table class="inicio grande">
				<tr>
					<td class="titulos" colspan="9">.: Ingresar Novedades</td>
					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>

				<tr>
					<td class="tamano01" style="width: 10%;">Corte:</td>

					<td style="width: 10%;">
						<input type="text" name='corte' id='corte' v-model='corte' style="width: 100%; height: 30px; text-align:center;" readonly>
					</td>

					<td class="tamano01" style="width: 3cm;">Ruta:</td>

					<td>
						<select v-model="ruta" class="centrarSelect" style="width: 100%;">
							<option class="aumentarTamaño" value="0">Todas</option>
							<option class="aumentarTamaño" v-for="ruta in rutas" v-bind:value="ruta[0]">
								{{ ruta[0] }} - {{ ruta[1] }}
							</option>
						</select>
					</td>

					<td style=" height: 30px;"><em class="botonflecha" v-on:click="buscaUsuarios()">Mostrar Listado</em></td>
				</tr>
			</table>

			<div id="cargando" v-if="loading" class="loading">
				<span>Cargando...</span>
			</div>

			<div class="subpantalla" style="height: 65%;">
				<table>
					<thead>
						<tr>
							<td class="titulos" colspan="10" height="25">Usuarios</td>
						</tr>

						<tr class="titulos2">
							<td style="text-align: center; width: 4%">Codigo de usuario</td>
							<td style="text-align: center; width: 4%">Nombre Suscriptor</td>
							<td style="text-align: center; width: 4%">Dirección</td>
							<td style="text-align: center; width: 4%">Novedad Anterior</td>
							<td style="text-align: center; width: 4%">Novedad Actual</td>
						</tr>
					</thead>


					<tbody>
						<?php
						$co = 'zebra1';
						$co2 = 'zebra2';
						$x = 0;
						?>
						<tr v-for="(usuario,index) in datosUsuarios" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; text-align:center;'>
							<td style="font: 110% sans-serif; padding-left:10px">{{ usuario[0] }}</td>
							<td style="font: 110% sans-serif; padding-left:10px">{{ usuario[1] }}</td>
							<td style="font: 110% sans-serif; padding-left:10px">{{ usuario[2] }}</td>
							<td style="font: 110% sans-serif; padding-left:10px">{{ usuario[6] }}</td>
							<td style="font: 120% sans-serif; padding-left:10px;">
								<input type="text" id="novedad" v-model="novedad[index]" class="form-control colordobleclik" style="text-align: center; width: 100%;" v-on:dblclick="ventanaCuenta(index);" readonly>
								<input type="hidden" id="codigoNovedad" v-model="codigoNovedad[index]">
							</td>
							<?php
							$aux = $co;
							$co = $co2;
							$co2 = $aux;
							?>
						</tr>
					</tbody>
				</table>
			</div>

			<div v-show="showModal_novedades">
				<transition name="modal">
					<div class="modal-mask">
						<div class="modal-wrapper">
							<div class="modal-dialog modal-lg" style="max-width: 100% !important;" role="document">
								<div class="modal-content" style="width: 100% !important;" scrollable>
									<div class="modal-header">
										<h5 class="modal-title">Novedades de lectura</h5>
										<button type="button" class="close" data-dismiss="modal" aria-label="Close">
											<span aria-hidden="true" @click="showModal_novedades = false">&times;</span>
										</button>
									</div>
									<div class="modal-body">
										<div style="margin: 2px 0 0 0;">
											<div class="row" style="margin: 4px; border-radius:4px; background-color: #F6F6F6; ">
												<div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
													<label for="">Código de novedad:</label>
												</div>

												<div class="col-md-6 col-md-offset-6" style="padding: 4px">
													<input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo de la cuenta" style="font: sans-serif; ">
												</div>
											</div>
											<table>
												<thead>
													<tr class='titulos'>
														<td width="20%" style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">Codigo Novedad</td>
														<td style="font: 120% sans-serif; ">Descripcion</td>
														<td width="20%" style="font: 120% sans-serif; ">Afecta Facturacion</td>

													</tr>
												</thead>
											</table>
										</div>
										<div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
											<table class='inicio inicio--no-shadow'>
												<tbody>
													<?php
													$co = 'zebra1';
													$co2 = 'zebra2';
													?>
													<tr v-for="novedad in listadoNovedades" v-on:click="seleccionarNovedad(novedad)" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
														<td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ novedad[0] }}</td>
														<td style="font: 120% sans-serif; padding-left:10px">{{ novedad[1] }}</td>
														<td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ novedad[2] }}</td>
														<?php
														$aux = $co;
														$co = $co2;
														$co2 = $aux;
														?>
													</tr>
												</tbody>
											</table>
										</div>
									</div>
									<div class="modal-footer">
										<button type="button" class="btn btn-secondary" @click="showModal_novedades = false">Cerrar</button>
									</div>
								</div>
							</div>
						</div>
					</div>
				</transition>
			</div>

		</div>
	</div>


	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script src="vue/servicios_publicos/serv-asigna-novedades.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
</body>

</html>