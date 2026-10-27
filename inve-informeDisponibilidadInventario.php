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
if (!checkPermisoLegacy("r", "inve-informeDisponibilidadInventario.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=utf8" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Almacen</title>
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
</head>

<body>
	<header>
		<table>
			<tr>
				<script>
					barra_imagenes("inve");
				</script><?php cuadro_titulos(); ?>
			</tr>
		</table>
	</header>

	<form name="form2" method="post" action="">
		<section id="myapp" v-cloak>
			<nav>
				<table>
					<tr><?php menu_desplegable("inve"); ?></tr>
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
						<button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Agenda</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
							</svg>
						</button>
						<button type="button" onclick="mypop=window.open('inve-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Nueva ventana</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
							</svg>
						</button>
						<button type="button" onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Duplicar pantalla</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
								<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
							</svg>
						</button>
						<button type="button" v-on:click="excel" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
							<span>Exportar Excel</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
								<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
							</svg>
						</button>
					</div>
			</nav>

			<article>
				<div>
					<table class="inicio grande">
						<tr>
							<td class="titulos" colspan="10">.: Disponibilidad de inventario</td>
						</tr>

						<tr>
							<td class="textonew01" style="width: 10%;">Grupo: </td>
							<td>
								<select v-model="grupo">
									<option value="">Seleccionar grupo</option>
									<option v-for="grupo in grupos" v-bind:value="grupo[0]">
										{{ grupo[0] }} - {{ grupo[1] }}
									</option>
								</select>
							</td>

							<td class="textonew01" style="width: 10%;">Bodega: </td>
							<td>
								<select v-model="bodega">
									<option value="">Seleccionar bodega</option>
									<option v-for="bodega in bodegas" v-bind:value="bodega[0]">
										{{ bodega[1] }}
									</option>
								</select>
							</td>

							<td class="textonew01" style="width: 10%;">Centro Costo: </td>
							<td>
								<select v-model="cc">
									<option value="">Seleccionar centro costos</option>
									<option v-for="centro in centroCostos" v-bind:value="centro[0]">
										{{ centro[0] }} - {{ centro[1] }}
									</option>
								</select>
							</td>

							<td>
								<button type="button" class="botonflechaverde" v-on:click="buscarDatos">Generar reporte</button>
							</td>
						</tr>
					</table>

					<div id="cargando" v-if="loading" class="loading">
						<span>Cargando...</span>
					</div>

					<div class='subpantalla' style='height:66vh; width:99.2%; margin-top:0px; overflow:hidden'>
						<table class="tablamv">
							<thead>
								<tr>
									<th class="titulosnew00" width="10%">Codigo</th>
									<th class="titulosnew00">Nombre</th>
									<th class="titulosnew00" width="20%">Grupo inventario</th>
									<th class="titulosnew00" width="10%">Disponible</th>
									<th class="titulosnew00" width="10%">Valor Unitario</th>
									<th class="titulosnew00" width="10%">Valor Total</th>
									<th class="titulosnew00" width="10%">Unidad</th>
									<th class="titulosnew00" width="5%">Bodega</th>
									<th class="titulosnew00" width="5%">CC</th>
									<th class="titulosnew00" width="1%"></th>
								</tr>
							</thead>


							<tbody>
								<tr v-for="(articulo,index) in listadoArticulos" v-on:dblclick="visualizar(articulo)" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; '>
									<td style="text-align:center; width: 10%;">{{ articulo[0] }}</td>
									<td>{{ articulo[1] }}</td>
									<td width="20%">{{ articulo[2] }}</td>
									<td style="text-align:center; width: 10%;">{{ articulo[3] }}</td>
									<td style="text-align:center; width: 10%;">{{ formatonumero(articulo[7]) }}</td>
									<td style="text-align:center; width: 10%;">{{ formatonumero(articulo[10]) }}</td>
									<td style="text-align:center; width: 10%;">{{ articulo[4] }}</td>
									<td style="text-align:center; width: 5%;">{{ articulo[5] }}</td>
									<td style="text-align:center; width: 5%;">{{ articulo[6] }}</td>

									<input type='hidden' name='codigoArticulo[]' v-model="articulo[0]">
									<input type='hidden' name='nombre[]' v-model="articulo[1]">
									<input type='hidden' name='grupoInve[]' v-model="articulo[2]">
									<input type='hidden' name='disponible[]' v-model="articulo[3]">
									<input type='hidden' name='valorUni[]' v-model="articulo[7]">
									<input type='hidden' name='valorTotal[]' v-model="articulo[10]">
									<input type='hidden' name='unidad[]' v-model="articulo[4]">
									<input type='hidden' name='bodega[]' v-model="articulo[5]">
									<input type='hidden' name='cc[]' v-model="articulo[6]">
								</tr>
							</tbody>
						</table>
					</div>
				</div>
			</article>
		</section>
	</form>

	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script src="almacen/informeDisponibilidad/inve-informeDisponibilidad.js"></script>
</body>

</html>