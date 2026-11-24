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
	<title>IDEAL 10 SAS - Almacen</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
	<script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
	<script>

	</script>
	<style>
		input[type=number]::-webkit-inner-spin-button,
		input[type=number]::-webkit-outer-spin-button {
			-webkit-appearance: none;
			margin: 0;
		}

		input[type=number] {
			text-align: right;
			box-sizing: border-box;
			font: 120% sans-serif;
			/* width: 100% !important; */
		}

		[v-cloak] {
			display: none;
		}

		.centrarSelect {

			height: 30px !important;
			text-align-last: center !important;
		}

		.aumentarTamaño {

			font-size: 15px;
		}

		.tamano01 {
			text-align: center !important;
		}
	</style>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'inve']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'inve']); ?>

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
						<button type="button" v-on:click="" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
						<button type="button" onClick="mypop=window.open('inve-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
							<td class="titulos" colspan="8">.: Entrada por compra</td>
							<td class="cerrar" style="width:4%" onClick="location.href='inve-principal.php'">Cerrar</td>
						</tr>

						<tr>
							<td style="width: 3cm;">Consecutivo :</td>
							<td style="width: 10%;">
								<input type="text" readonly>
							</td>

							<td style="width: 3cm;">Fecha de entrada :</td>
							<td style="width: 10%;">
								<input type="text" name="fechaIni" value="<?php echo $_POST['fechaIni'] ?>" onKeyUp="return tabular(event,this)" id="fechaIni" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaIni');" class="colordobleclik" autocomplete="off" onChange="" readonly>
							</td>

							<td style="width: 3cm;">Descripción:</td>
							<td colspan="3">
								<textarea placeholder="Detalle de entrada" style="width: 100%;"></textarea>
							</td>
						</tr>

						<tr>
							<td style="width: 3cm;">Registro presupuestal :</td>
							<td style="width: 10%;">
								<input type="text" class="colordobleclik" readonly>
							</td>

							<td colspan="4">
								<textarea placeholder="Descripción registro presupuestal" style="width: 100%;" readonly></textarea>
							</td>

							<td style="width: 3cm;">Valor disponible :</td>
							<td>
								<input type="text" readonly>
							</td>
						</tr>
					</table>

					<table class="inicio">
						<tr>
							<td class="titulos" colspan="8">.: Detalles de ingreso</td>
						</tr>

						<tr>
							<td style="width: 3cm;">Bodega:</td>
							<td style="width: 10%;">
								<select style="width: 100%;">
									<option value="">Todas</option>
									<option>

									</option>
								</select>
							</td>

							<td style="width: 3cm;">Centro de costos:</td>
							<td style="width: 10%;">
								<select style="width: 100%;">
									<option value="">Todas</option>
									<option>

									</option>
								</select>
							</td>

							<td style="width: 3cm;">Articulo :</td>
							<td style="width: 10%;">
								<input type="text" class="colordobleclik" readonly>
							</td>

							<td colspan="2">
								<input type="text" style="width: 100%;" readonly>
							</td>
						</tr>

						<tr>
							<td style="width: 3cm;">Cantidad :</td>
							<td style="width: 10%;">
								<input type="text">
							</td>

							<td style="width: 3cm;">Valor unitario :</td>
							<td style="width: 10%;">
								<input type="text">
							</td>

							<td style="width: 3cm;">Unidad de medida :</td>
							<td style="width: 10%;">
								<input type="text" readonly>
							</td>
						</tr>
					</table>

					<table>
						<tr>
							<td class="titulos" colspan="20">.: Detalles informe</td>
						</tr>
					</table>
					<div class='subpantalla' style='height:40vh; width:99.2%; margin-top:0px; '>
						<table>
							<thead>
								<tr style="text-align:Center;">

								</tr>
							</thead>
							<tbody>
								<tr>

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
	<script src="almacen/entradaCompra/crear/inve-entradaCompra.js?"></script>

	</div>
	</div>
</body>

</html>