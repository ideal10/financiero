<?php
require "comun.inc";
require "funciones.inc";
session_start();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6 
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: Ideal - Presupuesto</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<link rel="stylesheet" href="bootstrap/css/bootstrap.css">
	<link rel="stylesheet" href="bootstrap/css/estilos.css">
	<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" integrity="sha384-9aIt2nRpC12Uk9gS9baDl411NQApFmC26EwAOH8WgZl5MYYxFfc+NcPb1dKGj7Sk" crossorigin="anonymous">

	<?php titlepag(); ?>
	<style>
		.background_active {
			/* font: 115% sans-serif !important; */
			font-weight: 700 !important;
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
	</style>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("ccpet");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("ccpet"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onClick="location.href='ccp-generarclasificadores.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='ccp-buscaclasificadores.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='ccp-visualizarclasificadorpresupuestal.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atras</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<div class="subpantalla" style="height:80.5%; width:99.6%; overflow-x:hidden;">
		<div id="myapp" style="height:inherit;">
			<div class="row">
				<div class="col-12">
					<h4 style="padding-left:50px; padding-top:5px; padding-bottom:5px; background-color: #0FB0D4">Buscar clasificadores:</h4>
				</div>
			</div>
			<div class="row" style="margin: 1px 50px 0px">
				<div class="col-12">
					<div class="row" style="border-radius:4px; background-color: #E1E2E2; ">
						<div class="col-md-2" style="display: grid; align-content:center;">
							<label for="" style="margin-bottom: 0;">Buscar clasificador</label>
						</div>
						<div class="col-md-3" style="padding: 4px">
							<input v-on:keyup="searchMonitor" v-model="search.keyword" type="text" class="form-control" style="height: auto; border-radius:0;" placeholder="Nombre de clasificador">
						</div>
					</div>
				</div>
			</div>
			<div class="row">
				<div class="col-12" style="height: fit-content;">
					<div style="margin: 0px 50px 0">
						<table>
							<thead>
								<tr>
									<td class='titulos' width="40%" style="padding-left: 10px; font: 160% sans-serif;">Nombre</td>
									<td class='titulos' width="20%" style="font: 160% sans-serif;">Estado</td>
									<td class='titulos' width="20%" style="font: 160% sans-serif;">Fecha creado</td>
									<td class='titulos' width="10%" style="font: 160% sans-serif; border-radius: 0px 5px 0px 0px;">Eliminar</td>
								</tr>
							</thead>
						</table>
					</div>
					<div style="margin: 0px 50px 20px; border-radius: 0 0 0 15px; height: 50%; overflow: scroll; overflow-x: hidden; background: white; ">
						<table class='inicio inicio--no-shadow'>
							<tbody v-if="show_resultados">
								<?php
								$co = 'zebra1';
								$co2 = 'zebra2';
								?>
								<!-- v-on:click="seleccionaCodigos(result)" -->
								<tr v-for="result in results" class='<?php echo $co; ?> text-rendering: optimizeLegibility; cursor: pointer important; style=\"cursor: hand\"' style="font: 130% sans-serif;">
									<td width="40%" style="padding-left: 10px;" v-on:click="showClasificador(result)">{{ result[1] }}</td>
									<td width="20%" v-on:click="showClasificador(result)">{{ result[2] }}</td>
									<td width="20%" v-on:click="showClasificador(result)">{{ result[3].split('-').reverse().join('/') }}</td>
									<td width="10%"> <button class="btn-delete" v-on:click="deleteClasificador(result[0])">Eliminar</button></td>

									<?php
									$aux = $co;
									$co = $co2;
									$co2 = $aux;
									?>
								</tr>
							</tbody>
							<tbody v-else>
								<tr>
									<td width="20%" style="font: 120% sans-serif; padding-left:10px; text-align:center;" colspan="3">No hay clasificadores</td>
								</tr>
							</tbody>
						</table>
					</div>
				</div>
			</div>
			<div class="row">
				<div class="col-12" v-show="show_results_det">
					<div style="margin: 0px 50px 0">
						<table>
							<thead>
								<tr>
									<td class='titulos' width="30%" style="padding-left: 10px; font: 160% sans-serif; border-radius: 5px 0px 0px 0px;">C&oacute;digo</td>
									<td class='titulos' width="40%" style="font: 160% sans-serif;">Nombre</td>
									<td class='titulos' width="30%" style="font: 160% sans-serif; border-radius: 0px 5px 0px 0px;">Tipo</td>
								</tr>
							</thead>
						</table>
					</div>
					<div style="margin: 0px 50px 30px; border-radius: 0 0 0 15px; max-height: 450px; overflow: scroll; overflow-x: hidden; background: white; ">
						<table class='inicio inicio--no-shadow'>
							<tbody v-if="show_resultados">
								<?php
								$co = 'zebra1';
								$co2 = 'zebra2';
								?>
								<tr v-for="result in results_det" :class=" result[2] == 'A' ? 'background_active' : '' " class='<?php echo $co; ?> text-rendering: optimizeLegibility; cursor: pointer important; style=\"cursor: hand\"' style="font: 130% sans-serif;">
									<td width="30%" style="padding-left: 10px;">{{ result[0] }}</td>
									<td width="40%">{{ result[1] }}</td>
									<td width="30%">{{ result[2] }}</td>

									<?php
									$aux = $co;
									$co = $co2;
									$co2 = $aux;
									?>
								</tr>
							</tbody>
							<tbody v-else>
								<tr>
									<td width="20%" style="font: 120% sans-serif; padding-left:10px; text-align:center;" colspan="3">Sin resultados</td>
								</tr>
							</tbody>
						</table>
					</div>
				</div>
			</div>
			<span id="end_page"> </span>
		</div>
	</div>

	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script src="vue/ccp-buscaclasificadores.js"></script>
</body>

</html>