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
	<title>IDEAL 10 SAS - Presupuesto</title>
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
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>

	<form name="form2" method="post" action="">
		<section id="myapp" v-cloak>
			<nav>
					<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
						<div class="d-flex">
						<button type="button" onClick="mypop=window.open('ccp-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Nueva ventana</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
							</svg>
						</button>
						<button type="button" v-on:click="excel" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
							<span>Exportar Excel</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
								<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
							</svg>
						</button>
					</div>
						<?php getTemplateLegacy('legacyMenuSearch'); ?>
					</div>
			</nav>

			<article>
				<div>
					<table class="inicio grande">
						<tr>
							<td class="titulos" colspan="12">.: Auxiliar por cuenta de gastos</td>
							<td class="cerrar" style="width:4%" onClick="location.href='ccp-principal.php'">Cerrar</td>
						</tr>

						<tr>
							<td style="width: 3cm;">Cuenta:</td>
							<td style="width: 10%;">
								<input type="text" v-model="cuenta" readonly>
							</td>

							<td style="width: 3cm;">Vigencia de gasto:</td>
							<td style="width: 10%;">
								<input type="text" v-model="vigGasto" readonly>
							</td>

							<td style="width: 3cm;">Sec. presupuestal:</td>
							<td style="width: 10%;">
								<input type="text" v-model="secPresupuestal" readonly>
							</td>

							<td style="width: 3cm;">Fuente:</td>
							<td style="width: 10%;">
								<input type="text" v-model="fuente" readonly>
							</td>

							<td style="width: 3cm;">Medio pago:</td>
							<td style="width: 10%;">
								<input type="text" v-model="medioPago" readonly>
							</td>

						<tr>
							<td style="width: 3cm;">BPIM:</td>
							<td style="width: 10%;">
								<input type="text" v-model="bpim" readonly>
							</td>

							<td style="width: 3cm;">Programático:</td>
							<td style="width: 10%;">
								<input type="text" v-model="programatico" readonly>
							</td>
							<td style="width:3cm;">Fecha Inicial:</td>
							<td style="width:10%;">
								<input type="text" v-model="fechaIni" readonly>
							</td>
							<td style="width:3cm;">Fecha Final:</td>
							<td style="width:10%;">
								<input type="text" v-model="fechaFin" readonly>
							</td>
						</tr>


					</table>

					<table>
						<tr>
							<td class="titulos" colspan="20">.: Detalles informe</td>
						</tr>
					</table>
					<div class='subpantalla' style='height:56vh; width:99.2%; margin-top:0px; '>
						<table>
							<thead>
								<tr style="text-align:Center;">
									<th class="titulosnew00">Tipo comprobante</th>
									<th class="titulosnew00" style="width:20%;">Consecutivo</th>
									<th class="titulosnew00" style="width:20%;">Fecha</th>
									<th class="titulosnew00" style="width:20%;">Estado</th>
									<th class="titulosnew00" style="width:20%;">Valor</th>
								</tr>
							</thead>
							<tbody>
								<tr v-for="(det,index) in detalles" v-bind:class="det[0] === 'T' ? 'saludo2a' : 'saludo1a'" v-on:dblclick="seleccionaDetalle(det)">
									<td style="text-align:center; ">{{ det[1] }}</td>
									<td style="width:20%; text-align:center; ">{{ det[2] }}</td>
									<td style="width:20%; text-align:center; ">{{ det[3] }}</td>
									<td style="width:20%; text-align:center; ">{{ det[4] }}</td>
									<td style="width:20%; text-align:center; ">{{ formatonumero(det[5]) }}</td>

									<input type='hidden' name='tipo[]' v-model="det[0]">
									<input type='hidden' name='tipoComprobante[]' v-model="det[1]">
									<input type='hidden' name='consecutivo[]' v-model="det[2]">
									<input type='hidden' name='fecha[]' v-model="det[3]">
									<input type='hidden' name='estado[]' v-model="det[4]">
									<input type='hidden' name='valor[]' v-model="det[5]">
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
	<script src="presupuesto_ccpet/ejecucionGastos/ccp-ejecuGastosAuxiliarGeneral.js?"></script>

	</div>
	</div>
</body>

</html>