<?php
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
	<title>IDEAL 10 SAS - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<link rel="stylesheet" href="bootstrap/css/bootstrap.css">
	<link rel="stylesheet" href="bootstrap/css/estilos.css">
	<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" integrity="sha384-9aIt2nRpC12Uk9gS9baDl411NQApFmC26EwAOH8WgZl5MYYxFfc+NcPb1dKGj7Sk" crossorigin="anonymous">

	<?php titlepag(); ?>

	<style>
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
			border-radius: 5px;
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
			<button type="button" onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='ccp-visualizarclasificadorpresupuestal.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div class="subpantalla" style="height:80.5%; width:99.6%; overflow-x:hidden;">
		<div id="myapp" v-cloak>
			<div class="row" style="margin: 20px 50px 0 50px; border-radius:4px; background-color: #E1E2E2; ">
				<div class="col-md-3" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
					<label for="">Buscar por entidad o fuente</label>
				</div>

				<div class="col-md-6" style="padding: 4px">
					<input type="text" class="form-control" style="height: auto; border-radius:0;" placeholder="Ej: Proposito General Libre Destinacion" v-on:keyup.enter="searchMonitor" v-model="search.keyword">
				</div>
				<div class="col-md-2 col-sm-4 col-md-offset-1" style="padding: 4px">
					<button type="submit" class="btn btn-dark" value="Buscar" style="height: auto; border-radius:0;" v-on:click="searchMonitor">Buscar</button>
				</div>
			</div>
			<span id="start_page"> </span>
			<div>

				<div>
					<div style="margin: 4px 50px 0">
						<table>
							<thead>
								<tr>
									<td class='titulos' width="10%" style="font: 160% sans-serif;  border-radius: 5px 0px 0px 0px;">Id fuente</td>
									<td class='titulos' width="30%" style="font: 160% sans-serif;">Entidad financiadora</td>
									<td class='titulos' width="60%" style="font: 160% sans-serif; border-radius: 0px 5px 0px 0px;">Fuente de financiaci&oacute;n</td>
								</tr>
							</thead>
						</table>
					</div>
					<div style="margin: 0px 50px 20px; border-radius: 0 0 0 15px; height: 75%; overflow: scroll; overflow-x: hidden; background: white; ">
						<table class='inicio inicio--no-shadow'>
							<tbody v-if="show_resultados">
								<?php
								$co = 'zebra1';
								$co2 = 'zebra2';
								?>
								<tr v-for="result in results" class='<?php echo $co; ?> text-rendering: optimizeLegibility; cursor: pointer important; style=\"cursor: hand\"'>
									<td width="10%" style="font: 160% sans-serif;">{{ result[2] }}</td>
									<td width="30%" style="font: 160% sans-serif;">{{ result[1] }}</td>
									<td width="60%" style="font: 160% sans-serif;">{{ result[3] }}</td>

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
	<script src="vue/ccp-fuentes.js"></script>
	</div>
	</div>
</body>

</html>