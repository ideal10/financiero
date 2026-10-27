<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require 'comun.inc';
require 'funciones.inc';
require 'validaciones.inc';
require 'conversor.php';
session_start();
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>SPID-Planeaci&oacute;n Estrat&eacute;gica</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script src="vue/vue.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s'); ?>"> </script>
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

		.modal-container {
			width: 60%;
			margin: 0px auto;
			padding: 20px 30px;
			text-align: left;
			background: linear-gradient(#99bbcc, #B6CEDA);
			border-radius: 2px;
			box-shadow: 0 2px 8px rgba(0, 0, 0, .33);
			transition: all .3s ease;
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

		.modal-container2 {
			width: 80%;
			margin: 0px auto;
			padding: 20px 30px;
			text-align: left;
			background: linear-gradient(#99bbcc, #B6CEDA);
			border-radius: 2px;
			box-shadow: 0 2px 8px rgba(0, 0, 0, .33);
			transition: all .3s ease;
		}

		.modal-container3 {
			width: 90%;
			margin: 0px auto;
			padding: 20px 30px;
			text-align: left;
			background: linear-gradient(#99bbcc, #B6CEDA);
			border-radius: 2px;
			box-shadow: 0 2px 8px rgba(0, 0, 0, .33);
			transition: all .3s ease;
		}

		footer {
			text-align: right;
		}
	</style>
	<?php titlepag(); ?>
</head>

<body>
	<div id="myapp">
		<!---->
		<span id="todastablas2"></span>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
				</IFRAME>
			</div>
		</div>
		<table>
			<tr>
				<script>
					barra_imagenes("ccpet");
				</script><?php cuadro_titulos(); ?>
			</tr>
			<tr><?php menu_desplegable("ccpet"); ?></tr>
		</table>
			<div class="bg-white group-btn p-1">
				<button type="button" onClick="location.href='ccp-bancoproyctos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
				<button type="button" onClick="location.href='ccp-buscabancoproyectos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			</div>
		<div>
			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="2">SELECCIONAR PROYECTO</td>
					<td class="cerrar" style="width:7%" @click="showModal = false">Cerrar</td>
				</tr>
				<tr>
					<td class="tamano01" style="width:3cm">Proyecto:</td>
					<td><input type="text" class="form-control" placeholder="Buscar por nombre de Proyecto" v-on:keyup="searchProyecto" v-model="search.keyword" style="width:100%" /></td>
				</tr>
			</table>
			<table>
				<thead>
					<tr>
						<td class='titulos' style="font: 160% sans-serif; border-radius: 5px 0 0 0; width:5%;">id</td>
						<td class='titulos' style="font: 160% sans-serif; width:20%;">C&oacute;digo</td>
						<td class='titulos' style="font: 160% sans-serif; width:20%;">Und. Ejecutora</td>
						<td class='titulos' style="font: 160% sans-serif; width:5%;">Vigencia</td>
						<td class='titulos' style="font: 160% sans-serif; width:30%;">Nombre</td>
						<td class='titulos' style="font: 160% sans-serif;">Descripci&oacute;n</td>
						<td class='titulos' style="font: 160% sans-serif; border-radius: 0 5px 0 0;">Aprobado</td>
						<td class='titulos' style="font: 160% sans-serif; border-radius: 0 5px 0 0;"></td>
					</tr>
				</thead>
			</table>
			<div class="subpantallac5" style='margin: 0px 5px 5px; border-radius: 0 0 5px 5px; height:60%; width: 99.4%;  overflow-x: hidden;'>
				<table class='inicio'>
					<tbody>
						<tr v-for="(proyecto,index) in proyectos" v-on:DblClick="editarsector(proyecto[0])" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
							<td style="font: 120% sans-serif; padding-left:10px; width:5%;">{{ proyecto[0] }}</td>
							<td style="font: 120% sans-serif; padding-left:10px; width:20%;">{{ proyecto[2] }}</td>
							<td style="font: 120% sans-serif; padding-left:10px; width:20%;">{{ proyecto[1] }}</td>
							<td style="font: 120% sans-serif; padding-left:10px; width:5%;">{{ proyecto[3] }}</td>
							<td style="font: 120% sans-serif; padding-left:10px; width:30%;">{{ proyecto[4] }}</td>
							<td style="font: 120% sans-serif; padding-left:10px;">{{ proyecto[5] }}</td>
							<td style="font: 120% sans-serif; padding-left:10px">{{ proyecto[7] }}</td>
							<td style="width:5%;" v-on:click="preguntardel(proyecto[0],proyecto[2],proyecto[7]);"><img src='imagenes/del.png'></td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>
		<input type="hidden" v-model="numerodel">
		<div v-show="showMensajeSN">
			<transition name="modal">
				<div class="modal-mask">
					<div class="modal-wrapper">
						<div class="modal-container1">
							<table id='ventanamensaje1' class='inicio' style="border-radius: 10px;">
								<tr>
									<td class="titulosmensajes1" v-bind:style="{color:colortitulosmensaje,}" style=" text-shadow: 7px 4px 5px grey;font-style: italic;border-radius: 50px;">{{titulomensaje}}</td>
								</tr>
								<tr>
									<td class='.cuerpomensajes1' style="text-align:center;">
										<h3 style="font-size: 20px;font-family:Gotham, 'Helvetica Neue', Helvetica, Arial, 'sans-serif';font-style: italic;">{{ contenidomensaje }}</h3>
									</td>
								</tr>
								<tr>
									<td class='.cuerpomensajes1' style="padding: 14px;text-align:center">
										<em name="continuar" id="continuar" class="botonflechaverde" @click="toggleMensajeSN('1','S')">Aceptar</em> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
										<em name="continuar" id="continuar" class="botonflecharoja" @click="toggleMensajeSN('1','N')">Cancelar</em>
									</td>
								</tr>
							</table>
						</div>
					</div>
				</div>
			</transition>
		</div>
	</div>
	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script src="vue/presupuesto_ccp/ccp-buscabancoproyectos.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
</body>

</html>