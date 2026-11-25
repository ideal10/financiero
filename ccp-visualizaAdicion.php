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
		function pdf() {
			document.form2.action = "ccp-pdfAdicion.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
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
						<button type="button" v-on:click="location.href='ccp-adicion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
						<button type="button" v-on:click="location.href='ccp-buscarAdicion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Buscar</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
							</svg>
						</button>
						<button type="button" onClick="mypop=window.open('ccp-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Nueva ventana</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
							</svg>
						</button>
						<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
							<span>Exportar PDF</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
								<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
							</svg>
						</button>
						<button type="button" v-on:click="excel" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
							<span>Exportar Excel</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
								<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
							</svg>
						</button>
						<button type="button" onClick="location.href='ccp-buscarAdicion.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
							<span>Atrás</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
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
							<td class="titulos" colspan="9">.: Adición Presupuestal</td>
							<td class="cerrar" style="width:4%" onClick="location.href='ccp-principal.php'">Cerrar</td>
						</tr>

						<tr>
							<td style="width: 10%;">Fecha:</td>
							<td style="width: 15%;">
								<input type="text" name="fecha" v-model="fecha" style="text-align: center;" placeholder="dd/mm/aaaa" readonly>
								<input type="hidden" name="vigencia" v-model="vigencia">
							</td>

							<td style="width: 10%;">Acto adm:</td>
							<td>
								<input type="text" name="actoAdm" v-model="actoAdm" style="width: 90%;" readonly>
								<input type="hidden" name="actoAdmId" v-model="actoAdmId">
								<input type="hidden" name="estado" v-model="estado">
							</td>

							<td style="width: 10%;">Valor Adición:</td>
							<td style="width: 15%;">
								<input type="text" name="valorAdicion" v-model="formatonumero(valorAdicion)" style="text-align: right;" readonly>
								<input type="hidden" name="letras" v-model="letras">
								<input type="hidden" name="totalGasto" v-model="totalGasto">
								<input type="hidden" name="totalIngreso" v-model="totalIngreso">
							</td>
						</tr>


					</table>

					<div class='subpantalla' style='height:65vh; width:99.2%; margin-top:0px; overflow: hidden;'>
						<table>
							<tr>
								<td class="titulos" colspan="10">.: Cuenta CCPET y clasificadores complementarios</td>
							</tr>
						</table>

						<table class='tablamv'>
							<thead>
								<tr style="text-align:Center;">
									<th class="titulosnew00" style="width:6%;">Uni. Ejecu.</th>
									<th class="titulosnew00" style="width:7%;">Tipo de gasto</th>
									<th class="titulosnew00" style="width:10%;">Sec. presupuestal</th>
									<th class="titulosnew00" style="width:6%;">Medio pago</th>
									<th class="titulosnew00" style="width:7%;">Vig. del gasto</th>
									<th class="titulosnew00" style="width:10%;">Proyecto</th>
									<th class="titulosnew00" style="width:10%;">Programático</th>
									<th class="titulosnew00" style="width:10%;">Cuenta</th>
									<th class="titulosnew00" style="width:10%;">Fuente</th>
									<th class="titulosnew00" style="width:15%;">Valor ingresos</th>
									<th class="titulosnew00" style="width:15%;">Valor gastos</th>
								</tr>
							</thead>
							<tbody>
								<tr v-for="(det,index) in detalles" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
									<td style="width:6%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[19] }} - {{ det[20] }}</td>
									<td style="width:7%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[1] }}</td>
									<td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[2] }}</td>
									<td style="width:6%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[3] }}</td>
									<td style="width:7%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[4] }}</td>
									<td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[5] }}</td>
									<td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[6] }}</td>
									<td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[7] }}</td>
									<td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[8] }}</td>
									<td style="width:15%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ formatonumero(det[9]) }}</td>
									<td style="width:15%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ formatonumero(det[10]) }}</td>


									<input type='hidden' name='unidadEjecutora[]' v-model="det[19]">
									<input type='hidden' name='nombreUnidadEjecutora[]' v-model="det[20]">
									<input type='hidden' name='tipoCuenta[]' v-model="det[0]">
									<input type='hidden' name='tipoGasto[]' v-model="det[1]">
									<input type='hidden' name='secPresupuestal[]' v-model="det[2]">
									<input type='hidden' name='medioPago[]' v-model="det[3]">
									<input type='hidden' name='vigGasto[]' v-model="det[4]">
									<input type='hidden' name='proyecto[]' v-model="det[5]">
									<input type='hidden' name='programatico[]' v-model="det[6]">
									<input type='hidden' name='cuenta[]' v-model="det[7]">
									<input type='hidden' name='fuente[]' v-model="det[8]">
									<input type='hidden' name='valorIngreso[]' v-model="det[9]">
									<input type='hidden' name='valorGasto[]' v-model="det[10]">

									<input type='hidden' name='codigoCuenta[]' v-model="det[11]">
									<input type='hidden' name='nombreCuenta[]' v-model="det[12]">
									<input type='hidden' name='codigoProyecto[]' v-model="det[13]">
									<input type='hidden' name='nombreProyecto[]' v-model="det[14]">
									<input type='hidden' name='codigoProgramatico[]' v-model="det[15]">
									<input type='hidden' name='codigoFuente[]' v-model="det[16]">
									<input type='hidden' name='codigoSec[]' v-model="det[17]">
									<input type='hidden' name='codigoVig[]' v-model="det[18]">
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
	<script src="presupuesto_ccpet/adicion/visualizar/ccp-visualizaAdicion.js?"></script>

	</div>
	</div>
</body>

</html>