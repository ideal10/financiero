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
if (!checkPermisoLegacy("u", "serv-cierreDiarioDOCE.php")) {
    header("location: index2");
    die();
}
?>
<!DOCTYPE html>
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
	</style>


</head>

<body>
	<div class="subpantalla" style="height:98%; width:99.6%; overflow:hidden;">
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
						<button type="button" onclick="location.href='serv-cierreDiarioDOCE.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
						<button type="button" onclick="location.href='serv-buscar-cierresDoce.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Buscar</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
							</svg>
						</button>
						<button type="button" onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Nueva ventana</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
							</svg>
						</button>
						<button type="button" @click="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
							<span>Exportar PDF</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
								<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
							</svg>
						</button>
						<button type="button" onclick="location.href='serv-buscar-cierresDoce.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
							<span>Atr&aacute;s</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
							</svg>
						</button>
					</div>
			</div>

			<table class="inicio grande">
				<tr>
					<td class="titulos" colspan="9">.: Cierre diario</td>
					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>

				<tr>
					<td class="tamano01" style="width: 15%;">N° de cierre:</td>
					<td style="width: 15%;">
						<input type="text" name='numCierre' id='numCierre' v-model='numCierre' style="width: 100%; height: 30px; text-align:center;" readonly>
					</td>

					<td class="tamano01" style="width: 15%;">Fecha:</td>
					<td style="width:15%;">
						<input type="text" name="fecha" id="fecha" onchange="" value="<?php echo @$_POST['fecha'] ?>" maxlength="10" onKeyUp="return tabular(event,this)" id="fecha" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;width:85%;" readonly />
					</td>

					<td class="tamano01" style="width: 15%;">Día de cierre:</td>
					<td style="width:15%;">
						<input type="text" name="diaCierre" id="diaCierre" onchange="" value="<?php echo @$_POST['diaCierre'] ?>" maxlength="10" onKeyUp="return tabular(event,this)" id="diaCierre" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;width:85%;" readonly />
					</td>
				</tr>

				<tr>
					<td class="tamano01" style="width: 15%;">Conteo billetes:</td>
					<td style="width: 15%;">
						<input type="number" name='numBilletes' id='numBilletes' v-model='numBilletes' v-on:keyup="operacion();" style="width: 100%; height: 30px; text-align:center;" readonly>
					</td>

					<td class="tamano01" style="width: 15%;">Conteo monedas:</td>
					<td style="width: 15%;">
						<input type="number" name='numMonedas' id='numMonedas' v-model='numMonedas' v-on:keyup="operacion();" style="width: 100%; height: 30px; text-align:center;" readonly>
					</td>

					<td class="tamano01" style="width: 15%;">Conteo consignaciones:</td>
					<td style="width: 15%;">
						<input type="number" name='numConsignaciones' id='numConsignaciones' v-model='numConsignaciones' v-on:keyup="operacion();" style="width: 100%; height: 30px; text-align:center;" readonly>
					</td>
				</tr>

				<tr>
					<td class="tamano01" style="width: 15%;">Conteo cheques:</td>
					<td style="width: 15%;">
						<input type="number" name='numCheques' id='numCheques' v-model='numCheques' v-on:keyup="operacion();" style="width: 100%; height: 30px; text-align:center;" readonly>
					</td>

					<td class="tamano01" style="width: 15%;">Total conteo:</td>
					<td style="width: 15%;">
						<input type="number" name='totalConteo' id='totalConteo' v-model='totalConteo' style="width: 100%; height: 30px; text-align:center;" readonly>
					</td>
				</tr>
			</table>

			<div id="cargando" v-if="loading" class="loading">
				<span>Cargando...</span>
			</div>

			<div class="subpantalla" style="height: 45%;">
				<table>
					<thead>
						<tr>
							<td class="titulos" colspan="10" height="25">Detalles cierre de caja</td>
						</tr>

						<tr class="titulos2" style="text-align: center;">
							<td width="10%">Consecutivo recaudo</td>
							<td width="50%">Detalle</td>
							<td width="10%">Valor</td>
							<td width="20%">Tipo</td>
							<td width="10%">Forma de pago</td>
						</tr>
					</thead>

					<tbody>
						<?php
						$co = 'zebra1';
						$co2 = 'zebra2';
						$x = 0;
						?>
						<tr v-for="(ingreso,index) in ingresos" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; text-align:center;'>
							<td style="font: 110% sans-serif; padding-left:10px">{{ ingreso[0] }}</td>
							<td style="font: 110% sans-serif; padding-left:10px; text-align:left;">{{ ingreso[1] }}</td>
							<td style="font: 110% sans-serif; padding-left:10px">{{ ingreso[2] }}</td>
							<td style="font: 110% sans-serif; padding-left:10px">{{ ingreso[3] }}</td>
							<td style="font: 110% sans-serif; padding-left:10px">{{ ingreso[4] }}</td>
							<?php
							$aux = $co;
							$co = $co2;
							$co2 = $aux;
							?>
						</tr>
					</tbody>
				</table>
			</div>

			<table class="inicio grande">
				<tr>
					<td class="titulos" colspan="9">.: Resumen</td>
				</tr>

				<tr>
					<td class="tamano01" style="width: 15%;">Total recaudado:</td>
					<td style="width: 15%;">
						<input type="text" name='totalRecaudo' id='totalRecaudo' v-model='totalRecaudo' style="width: 100%; height: 30px; text-align:center;" readonly>
					</td>

					<td class="tamano01" style="width: 15%;">Total caja:</td>
					<td style="width: 15%;">
						<input type="text" name='totalCaja' id='totalCaja' v-model='totalCaja' style="width: 100%; height: 30px; text-align:center;" readonly>
					</td>

					<td class="tamano01" style="width: 15%;">Total banco:</td>
					<td style="width: 15%;">
						<input type="text" name='totalBanco' id='totalBanco' v-model='totalBanco' style="width: 100%; height: 30px; text-align:center;" readonly>
					</td>
				</tr>
			</table>

			<input type="hidden" v-model="idcodigo" :value="idcodigo=<?php echo $_GET['is']; ?>" />
		</div>
	</div>

	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script src="vue/servicios_publicos/serv-visualizar-cierreDoce.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
</body>

</html>