<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require 'comun.inc';
require 'funciones.inc';
require 'validaciones.inc';
require 'conversor.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("w", "teso-reservas-ccpet")) {
	header("location: index2");
	die();
}
?>

<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: IDEAL 10 - Tesorer&iacute;a </title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link rel="stylesheet" href="bootstrap/css/bootstrap.css">
	<link rel="stylesheet" href="bootstrap/css/estilos.css">
	<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" integrity="sha384-9aIt2nRpC12Uk9gS9baDl411NQApFmC26EwAOH8WgZl5MYYxFfc+NcPb1dKGj7Sk" crossorigin="anonymous">
	<link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
	<script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>
	<script src="vue/vue.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s'); ?>"> </script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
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

		.modal-container {
			width: 60%;
			margin: 0px auto;
			padding: 20px 30px;
			text-align: left;
			background: linear-gradient(#99bbcc, #B6CEDA);
			border-radius: 2px;
			box-shadow: 0 2px 8px rgba(0, 0, 0, .33);
			transition: all .3s ease;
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

		.modal-container2 {
			width: 80%;
			margin: 0px auto;
			padding: 20px 30px;
			text-align: left;
			background: linear-gradient(#99bbcc, #B6CEDA);
			border-radius: 2px;
			box-shadow: 0 2px 8px rgba(0, 0, 0, .33);
			transition: all .3s ease;
		}

		.modal-container3 {
			width: 90%;
			margin: 0px auto;
			padding: 20px 30px;
			text-align: left;
			background: linear-gradient(#99bbcc, #B6CEDA);
			border-radius: 2px;
			box-shadow: 0 2px 8px rgba(0, 0, 0, .33);
			transition: all .3s ease;
		}

		footer {
			text-align: right;
		}
	</style>
	<style>
		.background_active_color {
			background: #16a085;
		}

		.background_active_clasificador {
			font-family: calibri !important;
			font-weight: bold !important;
			font-size: 14px !important;
		}

		.background_active {
			/* font: 115% sans-serif !important; */
			/*font-weight: 700 !important;*/
			/*font-family: "Constantia", serif !important;*/
			font-family: calibri !important;
			font-weight: bold !important;
			font-size: 20px !important;
		}

		.background_active_1 {
			/* font: 115% sans-serif !important; */
			/*font-weight: 700 !important;*/
			/*font-family: "Constantia", serif !important;*/
			font-family: helvética !important;
			font-size: 20px !important;
		}

		.inicio--no-shadow {
			box-shadow: none;
		}

		.btn-delete {
			background: red;
			color: white;
			border-radius: 5px;
			border: none;
			font-size: 13px;
		}

		.btn-delete:hover,
		.btn-delete:focus {
			background: white;
			color: red;
		}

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
			max-height: 250px;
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
	</style>
	<?php titlepag(); ?>
</head>

<body>
	<div id="myapp">
		<table>
			<tr>
				<script>
					barra_imagenes("teso");
				</script><?php cuadro_titulos(); ?>
			</tr>
			<tr><?php menu_desplegable("teso"); ?></tr>

		</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onClick="location.href='teso-reservas-ccpet.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" v-on:click="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='teso-buscaReservas-ccpet.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('teso-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
		<form name="form" method="post" action="">
			<table>
				<div class="inicio">
					<div style="display:flex">
						<div class="titulos" style="height:30px;width:100%">Crear reservas:</div>
						<div class="cerrar" style="height:30px"><a style="height:100%" onClick="location.href='teso-principal.php'">Cerrar</a></div>
					</div>
					<div style="display:flex">
						<div style="display:flex">
							<div class="tamano01" style="height:30px">Consecutivo:</div>
							<input type="text" id="numero" name="numero" v-model="numero" style="height:30px;text-align:center" readonly>
						</div>
						<div style="display:flex">
							<div class="tamano01" style="height:30px">Fecha:</div>
							<div style="display:flex;">
								<input type="text" name="fecha" value="<?php echo @$_POST['fecha'] ?>" id="fecha" onchange="" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" style="height:30px;text-align:center;">
								<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fecha');" title="Calendario" class="icobut" />
							</div>
						</div>
						<div style="display:flex">
							<div class="tamano01" style="height:30px">Vigencia:</div>
							<select v-model="vigencia" style="height: 30px;width:100%;">
								<option disabled value="">Seleccione Vigencia</option>
								<option v-for="year in years" :value="year[0]">{{ year[0] }}</option>
							</select>
						</div>
					</div>
					<div style="display:flex">
						<div class="tamano01" style="height:30px">Concepto:</div>
						<input type="text" v-model="concepto" style="height:30px;width:100%" ref="concepto" />
					</div>
					<div style="display:flex">
						<div class="tamano01" style="height:30px">Tipos de acuerdo:</div>
						<div style="display:flex">
							<select v-model="acuerdo" style="height: 30px; width:100%">
								<option disabled value="">Seleccione tipo de acuerdo</option>
								<option v-for="acuerdo in acuerdos" :value="acuerdo[0]">{{ acuerdo[0] }} - {{ acuerdo[2] }} -{{ acuerdo[1] }}</option>
							</select>
							<em class="botonflecha" v-on:click="muestraIngresos()">Agregar</em>
						</div>
					</div>
				</div>
			</table>
			<div class='subpantalla' style='height:59%; width:99.5%; margin-top:10px; overflow-x:hidden'>
				<table class='inicio inicio--no-shadow'>
					<tbody>
						<tr class="titulos">
							<td>Rubro</td>
							<td>Fuente</td>
							<td>Vigencia del Gasto</td>
							<td>Medio de pago</td>
							<td>Valor Ingresos</td>
						</tr>
						<tr v-for="(ingreso, index) in mostrarIngresos" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
							<td style="font: 140% sans-serif; padding-left:10px">{{ ingreso[0] }}</td>
							<td style="font: 140% sans-serif; padding-left:10px">{{ ingreso[1] }}</td>
							<td style="font: 140% sans-serif; padding-left:10px">{{ ingreso[2] }}</td>
							<td style="font: 140% sans-serif; padding-left:10px">{{ ingreso[3] }}</td>
							<td v-on:dblclick="toggleModal(index)" style="text-align:center; background-color: FBE71B;font: 140% sans-serif; padding-left:10px;">{{ ingreso[4] }}</td>
						</tr>
					</tbody>
				</table>
			</div>
		</form>


		<div v-show="showModal_Solo_Presupuesto">
			<transition name="modal">
				<div class="modal-mask">
					<div class="modal-wrapper">
						<div class="modal-dialog modal-lg" role="document">
							<div class="modal-content" style="width: 700px !important;" scrollable>
								<div class="modal-header">
									<div class="col-10">
										<h5 class="modal-title" style="text-align: center;">Digite valor:</h5>
									</div>
									<button type="button" class="close" data-dismiss="modal" aria-label="Close">
										<span aria-hidden="true" @click="showModal_Solo_Presupuesto = false">&times;</span>
									</button>
								</div>
								<div class="modal-body">
									<div class="modal-intermedio-agregar">
										<div class="row" style="margin-left: 15px;">
											<form class="form-inline">
												<div class="form-group">
													<label style="font-family:courier,arial,helvética;" for="valorSolo">Valor:</label>
													<input type="number" v-model="valorSolo" class="form-control mx-sm-3" style="text-align: center;">

												</div>
											</form>
										</div>
									</div>
								</div>
								<div class="modal-footer">
									<button type="button" class="btn btn-primary" v-on:click="cambiarValor">Guardar y Continuar</button>
									<button type="button" class="btn btn-secondary" @click="showModal_Solo_Presupuesto = false">Cerrar</button>
								</div>
							</div>
						</div>
					</div>
				</div>
			</transition>
		</div>
	</div>


	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script src="vue/teso-reservas-ccpet.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
</body>

</html>