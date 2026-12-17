<?php
/**
 * RETIRED: Estado comprobantes > Comparación >
 * Comparar pagos recaudos terceros - contabilidad now lives at
 * contabilidad/herramientas/estado-comprobantes/comparar-recaudo-terceros
 * (app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CompararTesoreriaContabilidadController.php,
 * Modules\Contabilidad\ComparacionTesoreria), which lists the same rows and
 * exports them to Excel. Only this page and the legacy comparison menu
 * (which forwards to the new one) link here, so this page only forwards.
 * The code below is kept only as a record.
 * See docs/es/comparar-tesoreria-contabilidad.md.
 */
header('Location: contabilidad/herramientas/estado-comprobantes/comparar-recaudo-terceros');
exit;
?>
<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
	<script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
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
			width: 100% !important;
		}
	</style>
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script>
		window.addEventListener("load", function() {
			const fechaInicial = new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0];
			const fechaFinal = new Date().toISOString().split("T")[0];
			const arrFechaInicial = fechaInicial.split("-");
			const arrFechaFinal = fechaFinal.split("-");
			document.querySelector("#fc_1198971545").value = arrFechaInicial[2] + "/" + arrFechaInicial[1] + "/" + arrFechaInicial[0];
			document.querySelector("#fc_1198971546").value = arrFechaFinal[2] + "/" + arrFechaFinal[1] + "/" + arrFechaFinal[0];
		});
	</script>
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>
	<section id="myapp" v-cloak>
		<nav>
			<table>
				<!-- <tr>
						<td colspan="3" class="cinta">
							<img src="imagenes/add2.png"  class="mgbt1" title="Nuevo">
							<img src="imagenes/guardad.png" title="Guardar"  class="mgbt1">
							<img src="imagenes/buscad.png" class="mgbt1" title="Buscar">
							<img src="imagenes/nv.png" onClick="mypop=window.open('cont-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
							<img src="imagenes/iratras.png" title="Atr&aacute;s" onClick="location.href='cont-estadoComprobantesComparacion.php'" class="mgbt">
						</td>
					</tr> -->
			</table>
			<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
				<div class="d-flex">
				<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onclick="window.location.href='cont-compararrecaudoterceros.php'">
					<span>Nuevo</span>
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
						<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z" />
					</svg>
				</button>
				<!-- <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" v-on:Click="guardarCdp">
                        <span>Guardar</span>
                        <svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"/></svg>
                    </button> -->
				<!-- <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="window.location.href='ccp-informeCDP.php'">
                        <span>Buscar</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"/></svg>
                    </button> -->
				<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onclick="mypop=window.open('cont-principal.php','',''); mypop.focus();">
					<span>Nueva ventana</span>
					<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
						<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
					</svg>
				</button>
				<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onclick="mypop=window.open('cont-compararrecaudoterceros.php','','');mypop.focus();">
					<span class="group-hover:text-white">Duplicar pantalla</span>
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
						<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
					</svg>
				</button>
				<!-- <button type="button" @click="excel()"
                        class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                        <span>Exportar Excel</span>
                        <svg class="fill-black group-hover:fill-white w-4 h-4" xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 384 512">
                            <path
                                d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z">
                            </path>
                        </svg>
                    </button> -->
				<button type="button" class="btn btn-success d-flex justify-between align-items-center" onclick="window.location.href='cont-estadoComprobantesComparacion.php'">
					<span>Atrás</span>
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
						<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z" />
					</svg>
				</button>
			</div>
				<?php getTemplateLegacy('legacyMenuSearch'); ?>
			</div>
		</nav>
		<article>
			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="8">Comparar Egresos Recaudo Terceros</td>
					<td class="cerrar" style="width:7%" onClick="location.href='cont-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="textonew01" style="width:3cm;">:&middot; Fecha Inicial:</td>
					<td style="width:10%;"><input type="text" name="fecha" value="<?php echo $_POST['fecha'] ?>" onKeyUp="return tabular(event,this)" id="fc_1198971545" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" autocomplete="off" onChange="" readonly></td>
					<td class="textonew01" style="width:3cm;">:&middot; Fecha Final:</td>
					<td style="width:10%;"><input type="text" name="fecha2" value="<?php echo $_POST['fecha2'] ?>" onKeyUp="return tabular(event,this)" id="fc_1198971546" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971546');" class="colordobleclik" autocomplete="off" onChange="" readonly></td>
					<td colspan="2" style="padding-bottom:0px"><em class="botonflechaverde" v-on:Click="iniciabuscar(2);">Buscar</em></td>
					<td></td>
				</tr>
			</table>
			<div class='subpantalla' style='height:66vh; width:99.2%; margin-top:0px; overflow:hidden'>
				<table class='tablamv'>
					<thead>
						<tr style="text-align:Center;">
							<th class="titulosnew02">Tesoreria</th>
							<th class="titulosnew03" style="width:24%;">Contabilidad</th>
							<th class="titulosnew05" style="width:7.9%;"></th>
						</tr>
						<tr style="text-align:Center;">
							<th class="titulosnew00" style="width:4%;">Estado</th>
							<th class="titulosnew00" style="width:6%;">Código</th>
							<th class="titulosnew00" style="width:6%;">Fecha</th>
							<th class="titulosnew00" style="width:10%;">Cuenta</th>
							<th class="titulosnew00" style="width:6%;">CC</th>
							<th class="titulosnew00">Descripción</th>
							<th class="titulosnew00" style="width:10%;">Valor</th>
							<th class="titulosnew01" style="width:4%;">Estado</th>
							<th class="titulosnew01" style="width:10%;">Debito</th>
							<th class="titulosnew01" style="width:10%;">Credito</th>
							<th class="titulosnew04" style="width:8%;">Diferencia</th>
						</tr>
					</thead>
					<tbody>
						<tr v-for="(vcinfo1, index) in infobasico1" v-bind:class="(vcinfo1[6]+vcinfo1[8]) == 'SS' ? (vcinfo1[11] == 0 ? (index % 2 ? 'contenidonew00' : 'contenidonew01') : 'contenidonew04' ) : ((vcinfo1[6]+vcinfo1[8]) == 'NN' ? (vcinfo1[11] == 0 ? (index % 2 ? 'contenidonew05' : 'contenidonew06') : 'contenidonew03') : 'contenidonew03')" style='text-rendering: optimizeLegibility; cursor: pointer !important;' v-on:dblClick="direccionaComprobante('1','12',vcinfo1[0])">
							<td style="width:4%; font: 120% sans-serif; padding-left:5px; text-align:Center;">{{ vcinfo1[6] }}</td>
							<td style="width:6%; font: 120% sans-serif; padding-left:5px; text-align:Center;">{{ vcinfo1[0] }}</td>
							<td style="width:6%; font: 120% sans-serif; padding-left:5px; text-align:Center;">{{ vcinfo1[1] }}</td>
							<td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:Center;">{{ vcinfo1[2] }}</td>
							<td style="width:6%; font: 120% sans-serif; padding-left:5px; text-align:Center;">{{ vcinfo1[3] }}</td>
							<td style="font: 120% sans-serif; padding-left:5px; text-align:justify;">{{ vcinfo1[5] }}</td>
							<td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:right;">{{ formatonumero(vcinfo1[4]) }}</td>
							<td style="width:4%; font: 120% sans-serif; padding-left:5px; text-align:Center;">{{ vcinfo1[8] }}</td>
							<td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:right;">{{ formatonumero(vcinfo1[9]) }}</td>
							<td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:right;">{{ formatonumero(vcinfo1[10]) }}</td>
							<td style="width:8%; font: 120% sans-serif; padding-left:5px; text-align:right;">{{ formatonumero(vcinfo1[11]) }}</td>
						</tr>
					</tbody>
				</table>
			</div>
			<div id="cargando" v-if="loading" class="loading">
				<span>Cargando...</span>
			</div>
		</article>
	</section>
	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script src="vue/contabilidad/cont-compararotrosegresos.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	</div>
	</div>
</body>

</html>