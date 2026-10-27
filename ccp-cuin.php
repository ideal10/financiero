<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
session_start();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: Ideal - Presupuesto</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<link rel="stylesheet" href="bootstrap/css/bootstrap.css">
	<link rel="stylesheet" href="bootstrap/css/estilos.css">
	<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" integrity="sha384-9aIt2nRpC12Uk9gS9baDl411NQApFmC26EwAOH8WgZl5MYYxFfc+NcPb1dKGj7Sk" crossorigin="anonymous">
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<style>
		.background_active {
			color: white;
			background: gray;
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

		[v-cloak] {
			display: none;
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
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
				<span>Atr&aacute;s</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<div class="subpantalla" style="height:80.5%; width:99.6%; overflow-x:hidden;">
		<div id="myapp" v-cloak>
			<div class="row" style="margin: 20px 0 0 0; border-radius:4px; background-color: #E1E2E2; ">
				<div class="col-md-3" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
					<label for="">Buscar por nombre o nit</label>
				</div>

				<div class="col-md-6" style="padding: 4px">
					<input type="text" class="form-control" style="height: auto; border-radius:0;" placeholder="Ej: Instituto de Casas Fiscales del Ejercito" v-on:keyup.enter="searchMonitor" v-model="search.keyword">
				</div>
				<div class="col-md-2 col-sm-4 col-md-offset-1" style="padding: 4px">
					<button type="submit" class="btn btn-dark" value="Buscar" style="height: auto; border-radius:0;" v-on:click="searchMonitor">Buscar</button>
				</div>
			</div>
			<span id="start_page"> </span>
			<div>
				<div v-if="!show_table_search" class="loader-table">
					<div class="spinner"></div>
				</div>
				<div v-if="show_table_search">
					<div style="margin: 4px 0 0">
						<table>
							<thead>
								<tr>
									<td width="1%" class='titulos' style="font: 100% sans-serif; border-radius: 5px 0px 0px;">No</td>
									<td width="8%" class='titulos' style="font: 100% sans-serif;">Id entidad</td>
									<td width="8%" class='titulos' style="font: 100% sans-serif;">Nit</td>
									<td width="34%" class='titulos' style="font: 100% sans-serif;">Nombre</td>
									<td width="4%" class='titulos' style="font: 100% sans-serif;">Sector</td>
									<td width="5%" class='titulos' style="font: 100% sans-serif;">Subsector</td>
									<td width="4%" class='titulos' style="font: 100% sans-serif;">Tipo</td>
									<td width="5%" class='titulos' style="font: 100% sans-serif;">Supra regional</td>
									<td width="5%" class='titulos' style="font: 100% sans-serif;">Nivel territorial</td>
									<td width="5%" class='titulos' style="font: 100% sans-serif;">Depto</td>
									<td width="5%" class='titulos' style="font: 100% sans-serif;">Municipio</td>
									<td width="5%" class='titulos' style="font: 100% sans-serif;">Consecutivo</td>
									<td width="15%" class='titulos' style="font: 100% sans-serif; text-align:center; border-radius: 0px 5px 0px 0px;"><?php echo mb_convert_encoding("Código CUIN", 'ISO-8859-1') ?></td>
								</tr>
							</thead>
						</table>
					</div>
					<div style="margin: 0px 0 20px; border-radius: 0 0 0 15px; height: 75%; overflow: scroll; overflow-x: hidden; background: white; ">
						<table class='inicio inicio--no-shadow'>
							<tbody v-if="show_resultados">
								<?php
								$co = 'zebra1';
								$co2 = 'zebra2';
								?>
								<tr v-for="result in results" class='<?php echo $co; ?> text-rendering: optimizeLegibility; cursor: pointer important; style=\"cursor: hand\"'>
									<td width="1%" style="font: 120% sans-serif;">{{ result[1] }}</td>
									<td width="8%" style="font: 120% sans-serif;">{{ result[2] }}</td>
									<td width="8%" style="font: 120% sans-serif;">{{ result[3] }}</td>
									<td width="34%" style="font: 120% sans-serif;">{{ result[4] }}</td>
									<td width="4%" style="font: 120% sans-serif;">{{ result[5] }}</td>
									<td width="5%" style="font: 120% sans-serif;">{{ result[6] }}</td>
									<td width="4%" style="font: 120% sans-serif;">{{ result[7] }}</td>
									<td width="5%" style="font: 120% sans-serif;">{{ result[8] }}</td>
									<td width="5%" style="font: 120% sans-serif;">{{ result[9] }}</td>
									<td width="5%" style="font: 120% sans-serif;">{{ result[10] }}</td>
									<td width="5%" style="font: 120% sans-serif;">{{ result[11] }}</td>
									<td width="5%" style="font: 120% sans-serif;">{{ result[12] }}</td>
									<td width="10%" style="font: 120% sans-serif;">{{ result[13] }}</td>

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
	<script src="vue/ccp-cuin.js"></script>
</body>

</html>