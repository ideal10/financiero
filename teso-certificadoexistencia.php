<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Tesorer&iacute;a</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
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
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script>
		function pdf(codigo, ord, tot) {
			document.form2.action = "pdfcertificadoexistencia.php?codig=" + codigo + "&ord=" + ord + "&tot=" + tot;
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
</head>

<body>

	<span id="todastablas2"></span>
	<header>
		<table>
			<tr>
				<script>
					barra_imagenes("teso");
				</script><?php cuadro_titulos(); ?>
			</tr>
		</table>
	</header>
	<form name="form2" method="post" action="">
		<section id="myapp" v-cloak>
			<nav>
				<table>
					<tr><?php menu_desplegable("teso"); ?></tr>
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
						<button type="button" onClick="mypop=window.open('teso-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Nueva ventana</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
							</svg>
						</button>
						<button type="button" onClick="location.href='teso-gestionpredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
							<span>Atr&aacute;s</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
							</svg>
						</button>
					</div>
			</nav>
			<article>
				<table class="inicio ancho">
					<tr>
						<td class="titulos" colspan="8">Certificado de Existencia</td>
						<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
					</tr>
					<tr>
						<td class="tamano01" style="width:3cm;">:&middot; Código Catastral:</td>
						<td style="width:17%;"><input type="text" style="width:100%" onKeyPress="return solonumeros(event)" v-model="searchCodigo"></td>

						<td class="tamano01" style="width:3cm;">:&middot; Nombre:</td>
						<td style="width:17%;"><input type="text" style="width:100%" v-model="searchNombre"></td>

						<td class="tamano01" style="width:3cm;">:&middot; Direcci&oacute;n:</td>
						<td style="width:17%;"><input type="text" style="width:100%" v-model="searchDirecc"></td>

						<td colspan="2" style="padding-bottom:0px"><em class="botonflechaverde" v-on:Click="iniciabuscar();">Buscar</em></td>
						<td></td>
					</tr>
				</table>
				<div class='subpantalla' style='height:66vh; width:99.2%; margin-top:0px; overflow:hidden'>
					<table class='tablamv'>
						<thead>
							<tr style="text-align:Center;">
								<th class="titulosnew00" style="width:4%;">N°</th>
								<th class="titulosnew00" style="width:20%;">Código Catastral</th>
								<th class="titulosnew00" style="width:4%;">Ord</th>
								<th class="titulosnew00" style="width:4%;">Tot</th>
								<th class="titulosnew00" style="width:10%;">Documento</th>
								<th class="titulosnew00" style="width:20%;">Propietario</th>
								<th class="titulosnew00">Dirección</th>
								<th class="titulosnew00" style="width:15%;">Avaluo</th>
							</tr>
						</thead>
						<tbody>
							<tr v-for="(vcinfo1, index) in infobasico1" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;' v-on:dblClick="pdf(vcinfo1[0], vcinfo1[1],vcinfo1[2])">
								<td style="width:4%; font: 120% sans-serif; padding-left:5px; text-align:Center;">{{ index + 1 }}</td>
								<td style="width:20%; font: 120% sans-serif; padding-left:5px; text-align:Center;">{{ vcinfo1[0] }}</td>
								<td style="width:4%; font: 120% sans-serif; padding-left:5px; text-align:Center;">{{ vcinfo1[1] }}</td>
								<td style="width:4%; font: 120% sans-serif; padding-left:5px; text-align:Center;">{{ vcinfo1[2] }}</td>
								<td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:Center;">{{ vcinfo1[3] }}</td>
								<td style="width:20%; font: 120% sans-serif; padding-left:5px; text-align:justify;">{{ vcinfo1[4] }}</td>
								<td style="font: 120% sans-serif; padding-left:5px; text-align:justify;">{{ vcinfo1[5] }}</td>
								<td style="width:15%; font: 120% sans-serif; padding-left:5px; text-align:right;">{{ formatonumero(vcinfo1[6]) }}</td>
							</tr>
						</tbody>
					</table>
				</div>
				<div id="cargando" v-if="loading" class="loading">
					<span>Cargando...</span>
				</div>
			</article>
		</section>
	</form>
	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script src="vue/tesoreria/teso-certificadoexistencia.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
</body>

</html>