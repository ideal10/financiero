<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<link href="node_modules/font-awesome/css/font-awesome.min.css" rel="stylesheet">
	<script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>
	<link href="css/style.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" />

	<?php titlepag(); ?>

	<style>
		.background_active {
			color: white;
			background: #16a085;
		}

		.inicio--no-shadow {
			box-shadow: none;
		}

		.titulos2 {
			background: none;
		}

		.head-results {
			display: grid;
			justify-items: center;
			align-items: center;
			height: 40px;
			margin-bottom: 10px;
			/* border-radius: 5px; */
			background: #3a3a3a;
		}

		.head-results p {
			color: white;
			font-size: 17px;
			margin-bottom: 0;
			text-transform: uppercase;
			font-weight: 500;
		}

		.titulos_search {
			background: #3a3a3a;
			color: white;
		}

		.sin_resultados {
			display: grid;
			justify-content: center;
			align-items: center;
			height: auto;
			border-radius: 0px;
			margin: 0px 0px 0px 15px;
			padding: 0;
		}

		.zebra1 {
			cursor: pointer;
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
			max-height: 450px;
			overflow-y: scroll;
		}

		.modal-body_1 {
			padding-top: 15px;
			height: 50px;
		}

		[v-cloak] {
			display: none;
		}
	</style>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>


	<span id="todastablas2"></span>
	<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
		<div class="d-flex">
		<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onclick="mypop=window.open('ccp-principal.php','',''); mypop.focus();">
			<span>Nueva ventana</span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
			</svg>
		</button>
		<button type="button" class="btn btn-success d-flex justify-between align-items-center" onclick="window.location.href='ccp-programarclasificadorpresupuestal.php'">
			<span>Atrás</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z" />
			</svg>
		</button>
	</div>
		<?php getTemplateLegacy('legacyMenuSearch'); ?>
	</div>
	<div class="subpantalla" style="height:80.5%; width:99.6%; overflow-x:hidden;">
		<div id="myapp" v-cloak>
			<span id="start_page"> </span>
			<div style="margin: 4px 50px 0 50px;">
				<table>
					<thead>
						<tr>
							<td class='titulos' style="font: 160% sans-serif; border-radius: 5px 0px 0px;">Codigo</td>
							<td class='titulos' style="font: 160% sans-serif;">Nombre</td>
							<td class='titulos' style="font: 160% sans-serif; border-radius: 0px 5px 0px 0px;">Tipo</td>
						</tr>
					</thead>
				</table>
			</div>
			<div style="margin: 0px 50px 20px; border-radius: 0 0 0 15px; height: 25%; overflow: scroll; overflow-x: hidden; background: white; ">
				<table class='inicio inicio--no-shadow'>
					<tbody>
						<?php
						$co = 'zebra1';
						$co2 = 'zebra2';
						?>
						<tr v-for="nivel in nivel_2" v-on:click="siguienteNivel3(nivel)" v-bind:class="nivel[1] === padreNivel_3 ? 'background_active' : ''" class='<?php echo $co; ?>' style='height: 32.5px !important; text-rendering: optimizeLegibility; cursor: pointer important; style=\"cursor: hand\"'>
							<td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[1] }}</td>
							<td width="60%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[2] }}</td>
							<td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[6] }}</td>

							<?php
							$aux = $co;
							$co = $co2;
							$co2 = $aux;
							?>

						</tr>

					</tbody>
				</table>
			</div>
			<div v-show="mostrarNivel_3">
				<div style="margin: 0px 50px 0 50px;">
					<div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
						<div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
							<label for="">Nivel 3</label>
						</div>
					</div>

					<table>
						<thead>
							<tr>
								<td width="10%" class='titulos' style="font: 160% sans-serif; border-radius: 5px 0px 0px;">C&oacute;digo</td>
								<td width="20%" class='titulos' style="font: 160% sans-serif;">Nombre</td>
								<td width="10%" class='titulos' style="font: 160% sans-serif;">Tipo</td>
								<td width="40%" class='titulos' style="font: 160% sans-serif;">Clasificadores</td>
								<td width="20%" class='titulos' style="font: 160% sans-serif; border-radius: 0px 5px 0px 0px; text-align: center;">Programar</td>
							</tr>
						</thead>
					</table>
				</div>
				<div style="margin: 0px 50px 20px; border-radius: 0 0 0 15px; height: 30%; overflow: scroll; overflow-x: hidden; background: white; ">
					<div class="row">
						<table class='inicio inicio--no-shadow'>
							<tbody c>
								<?php
								$co = 'zebra1';
								$co2 = 'zebra2';
								?>
								<tr v-for="nivel in nivel_3" v-bind:class="nivel[1] === padreNivel_4 ? 'background_active' : ''" class='<?php echo $co; ?>' style='height: 40px !important; text-rendering: optimizeLegibility; cursor: pointer important; border-right-style: none; style=\"cursor: hand\"'>
									<td v-on:click="siguienteNivel4(nivel)" width="10%" style="font: 120% sans-serif; padding-left:30px">{{ nivel[1] }}</td>
									<td v-on:click="siguienteNivel4(nivel)" width="20%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[2] }}</td>
									<td v-on:click="siguienteNivel4(nivel)" width="10%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[6] }}</td>
									<td v-on:click="siguienteNivel4(nivel)" width="40%" style="font: 120% sans-serif; padding-left:10px;">{{ clasificadorPorNombres[nivel[1]] }} </td>
									<?php
									$aux = $co;
									$co = $co2;
									$co2 = $aux;
									?>
									<td v-on:click="mostrarModal(nivel)" width="20%" class='zebra1' style='font: 120% sans-serif; text-align:center; background: #FFFFFF ; text-rendering: optimizeLegibility; cursor: pointer important; height: 40px !important; border-left-style: none; margin-left: -10px; style=\"cursor: hand\"'>
										<button type="button" class="btn btn-default">
											<i class="fas fa-plus-square"></i>
										</button>
									</td>
								</tr>
							</tbody>
						</table>
					</div>


				</div>
			</div>
			<div v-show="mostrarNivel_4">
				<div style="margin: 0px 50px 0 50px;">
					<div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
						<div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
							<label for="">Nivel 4</label>
						</div>
					</div>
					<table>
						<thead>
							<tr>
								<td width="10%" class='titulos' style="font: 160% sans-serif; border-radius: 5px 0px 0px;">C&oacute;digo</td>
								<td width="20%" class='titulos' style="font: 160% sans-serif;">Nombre</td>
								<td width="10%" class='titulos' style="font: 160% sans-serif;">Tipo</td>
								<td width="40%" class='titulos' style="font: 160% sans-serif;">Clasificadores</td>
								<td width="20%" class='titulos' style="font: 160% sans-serif; border-radius: 0px 5px 0px 0px; text-align: center;">Programar</td>
							</tr>
						</thead>
					</table>
				</div>
				<div style="margin: 0px 50px 20px; border-radius: 0 0 0 15px; height: 30%; overflow: scroll; overflow-x: hidden; background: white; ">
					<div class="row">
						<table class='inicio inicio--no-shadow'>
							<tbody>
								<?php
								$co = 'zebra1';
								$co2 = 'zebra2';
								?>
								<tr v-for="nivel in nivel_4" v-bind:class="nivel[1] === padreNivel_5 ? 'background_active' : ''" class='<?php echo $co; ?>' style='height: 40px !important; text-rendering: optimizeLegibility; cursor: pointer important; border-right-style: none; style=\"cursor: hand\"'>
									<td v-on:click="siguienteNivel5(nivel)" width="10%" style="font: 120% sans-serif; padding-left:30px">{{ nivel[1] }}</td>
									<td v-on:click="siguienteNivel5(nivel)" width="20%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[2] }}</td>
									<td v-on:click="siguienteNivel5(nivel)" width="10%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[6] }}</td>
									<td v-on:click="siguienteNivel5(nivel)" width="40%" style="font: 120% sans-serif; padding-left:10px;">{{ clasificadorPorNombres_4[nivel[1]] }} </td>
									<td v-on:click="mostrarModal(nivel)" width="20%" class='<?php echo $co; ?>' style='font: 120% sans-serif; text-align:center; background: #FFFFFF ; text-rendering: optimizeLegibility; cursor: pointer important; height: 40px !important; border-left-style: none; margin-left: -10px; style=\"cursor: hand\"'>
										<button type="button" class="btn btn-default">
											<i class="fas fa-plus-square"></i>
										</button>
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
				</div>
			</div>
			<div v-show="mostrarNivel_5">
				<div style="margin: 0px 50px 0 50px;">
					<div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
						<div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
							<label for="">Nivel 5</label>
						</div>
					</div>
					<table>
						<thead>
							<tr>
								<td width="10%" class='titulos' style="font: 160% sans-serif; border-radius: 5px 0px 0px;">C&oacute;digo</td>
								<td width="20%" class='titulos' style="font: 160% sans-serif;">Nombre</td>
								<td width="10%" class='titulos' style="font: 160% sans-serif;">Tipo</td>
								<td width="40%" class='titulos' style="font: 160% sans-serif;">Clasificadores</td>
								<td width="20%" class='titulos' style="font: 160% sans-serif; border-radius: 0px 5px 0px 0px; text-align: center;">Programar</td>
							</tr>
						</thead>
					</table>
				</div>
				<div style="margin: 0px 50px 20px; border-radius: 0 0 0 15px; height: 30%; overflow: scroll; overflow-x: hidden; background: white; ">
					<div class="row">
						<table class='inicio inicio--no-shadow'>
							<tbody>
								<?php
								$co = 'zebra1';
								$co2 = 'zebra2';
								?>
								<tr v-for="nivel in nivel_5" v-bind:class="nivel[1] === padreNivel_6 ? 'background_active' : ''" class='<?php echo $co; ?>' style='height: 40px !important; text-rendering: optimizeLegibility; cursor: pointer important; border-right-style: none; style=\"cursor: hand\"'>
									<td v-on:click="siguienteNivel6(nivel)" width="10%" style="font: 120% sans-serif; padding-left:30px">{{ nivel[1] }}</td>
									<td v-on:click="siguienteNivel6(nivel)" width="20%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[2] }}</td>
									<td v-on:click="siguienteNivel6(nivel)" width="10%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[6] }}</td>
									<td v-on:click="siguienteNivel6(nivel)" width="40%" style="font: 120% sans-serif; padding-left:10px;">{{ clasificadorPorNombres_5[nivel[1]] }} </td>
									<td v-on:click="mostrarModal(nivel)" width="20%" style='font: 120% sans-serif; text-align:center; background: #FFFFFF;'>
										<button type="button" class="btn btn-default">
											<i class="fas fa-plus-square"></i>
										</button>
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
				</div>
			</div>
			<div v-show="mostrarNivel_6">
				<div style="margin: 0px 50px 0 50px;">
					<div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
						<div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
							<label for="">Nivel 6</label>
						</div>
					</div>
					<table>
						<thead>
							<tr>
								<td width="10%" class='titulos' style="font: 160% sans-serif; border-radius: 5px 0px 0px;">C&oacute;digo</td>
								<td width="20%" class='titulos' style="font: 160% sans-serif;">Nombre</td>
								<td width="10%" class='titulos' style="font: 160% sans-serif;">Tipo</td>
								<td width="40%" class='titulos' style="font: 160% sans-serif;">Clasificadores</td>
								<td width="20%" class='titulos' style="font: 160% sans-serif; border-radius: 0px 5px 0px 0px; text-align: center;">Programar</td>
							</tr>
						</thead>
					</table>
				</div>
				<div style="margin: 0px 50px 20px; border-radius: 0 0 0 15px; height: 30%; overflow: scroll; overflow-x: hidden; background: white; ">
					<div class="row">
						<table class='inicio inicio--no-shadow'>
							<tbody>
								<?php
								$co = 'zebra1';
								$co2 = 'zebra2';
								?>
								<tr v-for="nivel in nivel_6" v-bind:class="nivel[1] === padreNivel_7 ? 'background_active' : ''" class='<?php echo $co; ?>' style='height: 40px !important; text-rendering: optimizeLegibility; cursor: pointer important; border-right-style: none; style=\"cursor: hand\"'>
									<td v-on:click="siguienteNivel7(nivel)" width="10%" style="font: 120% sans-serif; padding-left:30px">{{ nivel[1] }}</td>
									<td v-on:click="siguienteNivel7(nivel)" width="20%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[2] }}</td>
									<td v-on:click="siguienteNivel7(nivel)" width="10%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[6] }}</td>
									<td v-on:click="siguienteNivel7(nivel)" width="40%" style="font: 120% sans-serif; padding-left:10px;">{{ clasificadorPorNombres_6[nivel[1]] }} </td>
									<td v-on:click="mostrarModal(nivel)" width="20%" style='font: 120% sans-serif; text-align:center; background: #FFFFFF;'>
										<button type="button" class="btn btn-default">
											<i class="fas fa-plus-square"></i>
										</button>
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
				</div>
			</div>
			<div v-show="mostrarNivel_7">
				<div style="margin: 0px 50px 0 50px;">
					<div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
						<div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
							<label for="">Nivel 7</label>
						</div>
					</div>
					<table>
						<thead>
							<tr>
								<td width="10%" class='titulos' style="font: 160% sans-serif; border-radius: 5px 0px 0px;">C&oacute;digo</td>
								<td width="20%" class='titulos' style="font: 160% sans-serif;">Nombre</td>
								<td width="10%" class='titulos' style="font: 160% sans-serif;">Tipo</td>
								<td width="40%" class='titulos' style="font: 160% sans-serif;">Clasificadores</td>
								<td width="20%" class='titulos' style="font: 160% sans-serif; border-radius: 0px 5px 0px 0px; text-align: center;">Programar</td>
							</tr>
						</thead>
					</table>
				</div>
				<div style="margin: 0px 50px 20px; border-radius: 0 0 0 15px; height: 30%; overflow: scroll; overflow-x: hidden; background: white; ">
					<div class="row">
						<table class='inicio inicio--no-shadow'>
							<tbody>
								<?php
								$co = 'zebra1';
								$co2 = 'zebra2';
								?>
								<tr v-for="nivel in nivel_7" v-bind:class="nivel[1] === padreNivel_8 ? 'background_active' : ''" class='<?php echo $co; ?> ' style='height: 40px !important; text-rendering: optimizeLegibility; cursor: pointer important; border-right-style: none; style=\"cursor: hand\"'>
									<td v-on:click="siguienteNivel8(nivel)" width="10%" style="font: 120% sans-serif; padding-left:30px">{{ nivel[1] }}</td>
									<td v-on:click="siguienteNivel8(nivel)" width="20%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[2] }}</td>
									<td v-on:click="siguienteNivel8(nivel)" width="10%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[6] }}</td>
									<td v-on:click="siguienteNivel8(nivel)" width="40%" style="font: 120% sans-serif; padding-left:10px;">{{ clasificadorPorNombres_7[nivel[1]] }} </td>
									<td v-on:click="mostrarModal(nivel)" width="20%" style='font: 120% sans-serif; text-align:center; background: #FFFFFF;'>
										<button type="button" class="btn btn-default">
											<i class="fas fa-plus-square"></i>
										</button>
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
				</div>
			</div>
			<div v-show="mostrarNivel_8">
				<div style="margin: 0px 50px 0 50px;">
					<div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
						<div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
							<label for="">Nivel 8</label>
						</div>
					</div>
					<table>
						<thead>
							<tr>
								<td width="10%" class='titulos' style="font: 160% sans-serif; border-radius: 5px 0px 0px;">C&oacute;digo</td>
								<td width="20%" class='titulos' style="font: 160% sans-serif;">Nombre</td>
								<td width="10%" class='titulos' style="font: 160% sans-serif;">Tipo</td>
								<td width="40%" class='titulos' style="font: 160% sans-serif;">Clasificadores</td>
								<td width="20%" class='titulos' style="font: 160% sans-serif; border-radius: 0px 5px 0px 0px; text-align: center;">Programar</td>
							</tr>
						</thead>
					</table>
				</div>
				<div style="margin: 0px 50px 20px; border-radius: 0 0 0 15px; height: 30%; overflow: scroll; overflow-x: hidden; background: white; ">
					<div class="row">
						<table class='inicio inicio--no-shadow'>
							<tbody>
								<?php
								$co = 'zebra1';
								$co2 = 'zebra2';
								?>
								<tr v-for="nivel in nivel_8" v-bind:class="nivel[1] === padreNivel_9 ? 'background_active' : ''" class='<?php echo $co; ?> ' style='height: 40px !important; text-rendering: optimizeLegibility; cursor: pointer important; border-right-style: none; style=\"cursor: hand\"'>
									<td v-on:click="siguienteNivel9(nivel)" width="10%" style="font: 120% sans-serif; padding-left:30px">{{ nivel[1] }}</td>
									<td v-on:click="siguienteNivel9(nivel)" width="20%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[2] }}</td>
									<td v-on:click="siguienteNivel9(nivel)" width="10%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[6] }}</td>
									<td v-on:click="siguienteNivel9(nivel)" width="40%" style="font: 120% sans-serif; padding-left:10px;">{{ clasificadorPorNombres_8[nivel[1]] }} </td>
									<td v-on:click="mostrarModal(nivel)" width="20%" style='font: 120% sans-serif; text-align:center; background: #FFFFFF;'>
										<button type="button" class="btn btn-default">
											<i class="fas fa-plus-square"></i>
										</button>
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
				</div>
			</div>
			<div v-show="mostrarNivel_9">
				<div style="margin: 0px 50px 0 50px;">
					<div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
						<div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
							<label for="">Nivel 9</label>
						</div>
					</div>
					<table>
						<thead>
							<tr>
								<td width="10%" class='titulos' style="font: 160% sans-serif; border-radius: 5px 0px 0px;">C&oacute;digo</td>
								<td width="20%" class='titulos' style="font: 160% sans-serif;">Nombre</td>
								<td width="10%" class='titulos' style="font: 160% sans-serif;">Tipo</td>
								<td width="40%" class='titulos' style="font: 160% sans-serif;">Clasificadores</td>
								<td width="20%" class='titulos' style="font: 160% sans-serif; border-radius: 0px 5px 0px 0px; text-align: center;">Programar</td>
							</tr>
						</thead>
					</table>
				</div>
				<div style="margin: 0px 50px 20px; border-radius: 0 0 0 15px; height: 30%; overflow: scroll; overflow-x: hidden; background: white; ">
					<div class="row">
						<table class='inicio inicio--no-shadow'>
							<tbody>
								<?php
								$co = 'zebra1';
								$co2 = 'zebra2';
								?>
								<tr v-for="nivel in nivel_9" v-on:click="siguienteNivel10(nivel)" v-bind:class="nivel[1] === padreNivel_10 ? 'background_active' : ''" class='<?php echo $co; ?> ' style='height: 40px !important; text-rendering: optimizeLegibility; cursor: pointer important; border-right-style: none; style=\"cursor: hand\"'>
									<td v-on:click="siguienteNivel10(nivel)" width="10%" style="font: 120% sans-serif; padding-left:30px">{{ nivel[1] }}</td>
									<td v-on:click="siguienteNivel10(nivel)" width="20%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[2] }}</td>
									<td v-on:click="siguienteNivel10(nivel)" width="10%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[6] }}</td>
									<td v-on:click="siguienteNivel10(nivel)" width="40%" style="font: 120% sans-serif; padding-left:10px;">{{ clasificadorPorNombres_9[nivel[1]] }} </td>
									<td v-on:click="mostrarModal(nivel)" width="20%" style='font: 120% sans-serif; text-align:center; background: #FFFFFF;'>
										<button type="button" class="btn btn-default">
											<i class="fas fa-plus-square"></i>
										</button>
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
				</div>
			</div>
			<div v-show="mostrarNivel_10">
				<div style="margin: 0px 50px 0 50px;">
					<div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
						<div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
							<label for="">Nivel 10</label>
						</div>
					</div>
					<table>
						<thead>
							<tr>
								<td width="10%" class='titulos' style="font: 160% sans-serif; border-radius: 5px 0px 0px;">C&oacute;digo</td>
								<td width="20%" class='titulos' style="font: 160% sans-serif;">Nombre</td>
								<td width="10%" class='titulos' style="font: 160% sans-serif;">Tipo</td>
								<td width="40%" class='titulos' style="font: 160% sans-serif;">Clasificadores</td>
								<td width="20%" class='titulos' style="font: 160% sans-serif; border-radius: 0px 5px 0px 0px; text-align: center;">Programar</td>
							</tr>
						</thead>
					</table>
				</div>
				<div style="margin: 0px 50px 20px; border-radius: 0 0 0 15px; height: 30%; overflow: scroll; overflow-x: hidden; background: white; ">
					<div class="row">
						<table class='inicio inicio--no-shadow'>
							<tbody>
								<?php
								$co = 'zebra1';
								$co2 = 'zebra2';
								?>
								<tr v-for="nivel in nivel_10" class='<?php echo $co; ?> ' style='height: 40px !important; text-rendering: optimizeLegibility; cursor: pointer important; border-right-style: none; style=\"cursor: hand\"'>
									<td v-on:click="modalLastLevel(nivel)" width="10%" style="font: 120% sans-serif; padding-left:30px">{{ nivel[1] }}</td>
									<td v-on:click="modalLastLevel(nivel)" width="20%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[2] }}</td>
									<td v-on:click="modalLastLevel(nivel)" width="10%" style="font: 120% sans-serif; padding-left:10px">{{ nivel[6] }}</td>
									<td v-on:click="modalLastLevel(nivel)" width="40%" style="font: 120% sans-serif; padding-left:10px;">{{ clasificadorPorNombres_10[nivel[1]] }} </td>
									<td v-on:click="mostrarModal(nivel)" width="20%" style='font: 120% sans-serif; text-align:center; background: #FFFFFF;'>
										<button type="button" class="btn btn-default">
											<i class="fas fa-plus-square"></i>
										</button>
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
				</div>
			</div>

			<div v-show="showModal">
				<transition name="modal">
					<div class="modal-mask">
						<div class="modal-wrapper">
							<div class="modal-dialog modal-lg" role="document">
								<div class="modal-content" scrollable>
									<div class="modal-header">
										<h5 class="modal-title">Bienes transportables</h5>
										<button type="button" class="close btn btn-white btn-danger-hover" data-dismiss="modal" aria-label="Close">
											<span aria-hidden="true" @click="showModal = false">x</span>
										</button>
									</div>
									<div class="modal-body">
										<!-- Default unchecked -->
										<div v-for="clasificador in listClasi" class="d-flex align-items-center">
											<input type="checkbox" class="custom-control-input" :value="clasificador[0]" v-model="checkedClasificadores" style="z-index: 2000;">
											<label class="custom-control-label" for="ingresos">{{ clasificador[1] }}</label>
										</div>
										<!-- <span>Checked names: {{ checkedClasificadores | json }}</span> -->
										<h5 class="modal-title" style="text-align:center; padding-top:30px;padding-bottom:30px;">Se asginaran los clasificadores seleccionados a las siguientes cuentas</h5>
										<table class="table table-hover">
											<thead>
												<tr>
													<th>C&oacute;digo</th>
													<th>Nombre</th>
												</tr>
											</thead>
											<tbody>
												<tr v-for="cuenta in cuentasSeleccionadas" style="font-weight: normal">
													<td>{{ cuenta[0] }}</td>
													<td>{{ cuenta[1] }}</td>
												</tr>
											</tbody>
										</table>
									</div>
									<div class="modal-footer p-2 d-flex justify-end">
										<button type="button" class="btn btn-primary" v-on:click="guardarClasificadores()">Guargar</button>
										<button type="button" class="btn btn-secondary" @click="showModal = false">Cerrar</button>
									</div>
								</div>
							</div>
						</div>
					</div>
				</transition>
			</div>

			<div v-show="showModal_respuesta">
				<transition name="modal">
					<div class="modal-mask">
						<div class="modal-wrapper">
							<div class="modal-dialog" role="document">
								<div class="modal-content">
									<div class="modal-header">
										<h5 class="modal-title"></h5>
										<button type="button" class="close btn btn-white btn-danger-hover" data-dismiss="modal" aria-label="Close">
											<span aria-hidden="true" @click="showModal_respuesta = false">x</span>
										</button>
									</div>
									<div class="modal-body_1">
										<!-- Default unchecked -->
										<h3 style="font: 120% sans-serif; text-align:center">Se guardo exitosamente!!</h3>
									</div>
									<div class="modal-footer p-2 d-flex justify-end">
										<button type="button" class="btn btn-secondary" @click="showModal_respuesta = false">Cerrar</button>
									</div>
								</div>
							</div>
						</div>
					</div>
				</transition>
			</div>

			<div v-show="showModal_n3">
				<transition name="modal">
					<div class="modal-mask">
						<div class="modal-wrapper">
							<div class="modal-dialog modal-lg" role="document">
								<div class="modal-content" scrollable>
									<div class="modal-header">
										<h5 class="modal-title">Cuenta de captura</h5>
										<button type="button" class="close btn btn-white btn-danger-hover" data-dismiss="modal" aria-label="Close">
											<span aria-hidden="true" @click="showModal_n3 = false">x</span>
										</button>
									</div>
									<div class="modal-body">
										<h6 class="m-0 pb-1"><strong>Nivel 2</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_3}} - {{this.nombreNivel_2}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 3</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_4}} - {{this.nombreNivel_3}}</p>
									</div>
									<div class="modal-footer p-2 d-flex justify-end">
										<button type="button" class="btn btn-secondary" @click="showModal_n3 = false">Cerrar</button>
									</div>
								</div>
							</div>
						</div>
					</div>
				</transition>
			</div>
			<div v-show="showModal_n4">
				<transition name="modal">
					<div class="modal-mask">
						<div class="modal-wrapper">
							<div class="modal-dialog modal-lg" role="document">
								<div class="modal-content" scrollable>
									<div class="modal-header">
										<h5 class="modal-title">Cuenta de captura</h5>
										<button type="button" class="close btn btn-white btn-danger-hover" data-dismiss="modal" aria-label="Close">
											<span aria-hidden="true" @click="showModal_n4 = false">x</span>
										</button>
									</div>
									<div class="modal-body">
										<h6 class="m-0 pb-1"><strong>Nivel 2</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_3}} - {{this.nombreNivel_2}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 3</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_4}} - {{this.nombreNivel_3}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 4</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_5}} - {{this.nombreNivel_4}}</p>
									</div>
									<div class="modal-footer p-2 d-flex justify-end">
										<button type="button" class="btn btn-secondary" @click="showModal_n4 = false">Cerrar</button>
									</div>
								</div>
							</div>
						</div>
					</div>
				</transition>
			</div>
			<div v-show="showModal_n5">
				<transition name="modal">
					<div class="modal-mask">
						<div class="modal-wrapper">
							<div class="modal-dialog modal-lg" role="document">
								<div class="modal-content" scrollable>
									<div class="modal-header">
										<h5 class="modal-title">Cuenta de captura</h5>
										<button type="button" class="close btn btn-white btn-danger-hover" data-dismiss="modal" aria-label="Close">
											<span aria-hidden="true" @click="showModal_n5 = false">x</span>
										</button>
									</div>
									<div class="modal-body">
										<h6 class="m-0 pb-1"><strong>Nivel 2</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_3}} - {{this.nombreNivel_2}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 3</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_4}} - {{this.nombreNivel_3}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 4</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_5}} - {{this.nombreNivel_4}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 5</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_6}} - {{this.nombreNivel_5}}</p>
									</div>
									<div class="modal-footer p-2 d-flex justify-end">
										<button type="button" class="btn btn-secondary" @click="showModal_n5 = false">Cerrar</button>
									</div>
								</div>
							</div>
						</div>
					</div>
				</transition>
			</div>
			<div v-show="showModal_n6">
				<transition name="modal">
					<div class="modal-mask">
						<div class="modal-wrapper">
							<div class="modal-dialog modal-lg" role="document">
								<div class="modal-content" scrollable>
									<div class="modal-header">
										<h5 class="modal-title">Cuenta de captura</h5>
										<button type="button" class="close btn btn-white btn-danger-hover" data-dismiss="modal" aria-label="Close">
											<span aria-hidden="true" @click="showModal_n6 = false">x</span>
										</button>
									</div>
									<div class="modal-body">
										<h6 class="m-0 pb-1"><strong>Nivel 2</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_3}} - {{this.nombreNivel_2}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 3</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_4}} - {{this.nombreNivel_3}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 4</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_5}} - {{this.nombreNivel_4}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 5</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_6}} - {{this.nombreNivel_5}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 6</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_7}} - {{this.nombreNivel_6}}</p>
									</div>
									<div class="modal-footer p-2 d-flex justify-end">
										<button type="button" class="btn btn-secondary" @click="showModal_n6 = false">Cerrar</button>
									</div>
								</div>
							</div>
						</div>
					</div>
				</transition>
			</div>
			<div v-show="showModal_n7">
				<transition name="modal">
					<div class="modal-mask">
						<div class="modal-wrapper">
							<div class="modal-dialog modal-lg" role="document">
								<div class="modal-content" scrollable>
									<div class="modal-header">
										<h5 class="modal-title">Cuenta de captura</h5>
										<button type="button" class="close btn btn-white btn-danger-hover" data-dismiss="modal" aria-label="Close">
											<span aria-hidden="true" @click="showModal_n7 = false">x</span>
										</button>
									</div>
									<div class="modal-body">
										<h6 class="m-0 pb-1"><strong>Nivel 2</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_3}} - {{this.nombreNivel_2}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 3</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_4}} - {{this.nombreNivel_3}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 4</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_5}} - {{this.nombreNivel_4}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 5</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_6}} - {{this.nombreNivel_5}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 6</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_7}} - {{this.nombreNivel_6}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 7</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_8}} - {{this.nombreNivel_7}}</p>
									</div>
									<div class="modal-footer p-2 d-flex justify-end">
										<button type="button" class="btn btn-secondary" @click="showModal_n7 = false">Cerrar</button>
									</div>
								</div>
							</div>
						</div>
					</div>
				</transition>
			</div>
			<div v-show="showModal_n8">
				<transition name="modal">
					<div class="modal-mask">
						<div class="modal-wrapper">
							<div class="modal-dialog modal-lg" role="document">
								<div class="modal-content" scrollable>
									<div class="modal-header">
										<h5 class="modal-title">Cuenta de captura</h5>
										<button type="button" class="close btn btn-white btn-danger-hover" data-dismiss="modal" aria-label="Close">
											<span aria-hidden="true" @click="showModal_n8 = false">x</span>
										</button>
									</div>
									<div class="modal-body">
										<h6 class="m-0 pb-1"><strong>Nivel 2</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_3}} - {{this.nombreNivel_2}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 3</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_4}} - {{this.nombreNivel_3}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 4</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_5}} - {{this.nombreNivel_4}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 5</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_6}} - {{this.nombreNivel_5}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 6</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_7}} - {{this.nombreNivel_6}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 7</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_8}} - {{this.nombreNivel_7}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 8</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_9}} - {{this.nombreNivel_8}}</p>
									</div>
									<div class="modal-footer p-2 d-flex justify-end">
										<button type="button" class="btn btn-secondary" @click="showModal_n8 = false">Cerrar</button>
									</div>
								</div>
							</div>
						</div>
					</div>
				</transition>
			</div>
			<div v-show="showModal_n9">
				<transition name="modal">
					<div class="modal-mask">
						<div class="modal-wrapper">
							<div class="modal-dialog modal-lg" role="document">
								<div class="modal-content" scrollable>
									<div class="modal-header">
										<h5 class="modal-title">Cuenta de captura</h5>
										<button type="button" class="close btn btn-white btn-danger-hover" data-dismiss="modal" aria-label="Close">
											<span aria-hidden="true" @click="showModal_n9 = false">x</span>
										</button>
									</div>
									<div class="modal-body">
										<h6 class="m-0 pb-1"><strong>Nivel 2</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_3}} - {{this.nombreNivel_2}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 3</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_4}} - {{this.nombreNivel_3}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 4</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_5}} - {{this.nombreNivel_4}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 5</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_6}} - {{this.nombreNivel_5}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 6</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_7}} - {{this.nombreNivel_6}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 7</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_8}} - {{this.nombreNivel_7}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 8</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_9}} - {{this.nombreNivel_8}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 9</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_10}} - {{this.nombreNivel_9}}</p>
									</div>
									<div class="modal-footer p-2 d-flex justify-end">
										<button type="button" class="btn btn-secondary" @click="showModal_n9 = false">Cerrar</button>
									</div>
								</div>
							</div>
						</div>
					</div>
				</transition>
			</div>
			<div v-show="showModal_n10">
				<transition name="modal">
					<div class="modal-mask">
						<div class="modal-wrapper">
							<div class="modal-dialog modal-lg" role="document">
								<div class="modal-content" scrollable>
									<div class="modal-header">
										<h5 class="modal-title">Cuenta de captura</h5>
										<button type="button" class="close btn btn-white btn-danger-hover" data-dismiss="modal" aria-label="Close">
											<span aria-hidden="true" @click="showModal_n10 = false">x</span>
										</button>
									</div>
									<div class="modal-body">
										<h6 class="m-0 pb-1"><strong>Nivel 2</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_3}} - {{this.nombreNivel_2}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 3</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_4}} - {{this.nombreNivel_3}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 4</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_5}} - {{this.nombreNivel_4}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 5</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_6}} - {{this.nombreNivel_5}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 6</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_7}} - {{this.nombreNivel_6}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 7</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_8}} - {{this.nombreNivel_7}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 8</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_9}} - {{this.nombreNivel_8}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 9</strong></h6 class="m-0 pb-1">
										<p>{{ this.padreNivel_10}} - {{this.nombreNivel_9}}</p>
										<h6 class="m-0 pb-1"><strong>Nivel 10</strong></h6 class="m-0 pb-1">
										<p>{{ this.codigoNivel_10}} - {{this.nombreNivel_10}}</p>
									</div>
									<div class="modal-footer p-2 d-flex justify-end">
										<button type="button" class="btn btn-secondary" @click="showModal_n10 = false">Cerrar</button>
									</div>
								</div>
							</div>
						</div>
					</div>
				</transition>
			</div>

			<span id="end_page"> </span>
		</div>
	</div>

	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script src="vue/ccp-programarclasificadoresgastos.js"></script>
	</div>
	</div>
</body>

</html>