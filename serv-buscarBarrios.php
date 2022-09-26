<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require 'comun.inc';
	require 'funciones.inc';
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
	titlepag();
?>
<!DOCTYPE >
<html lang=es>
	<head>
		<meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Servicios Públicos</title>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<style>
			input[type=number]::-webkit-inner-spin-button,
			input[type=number]::-webkit-outer-spin-button { 
				-webkit-appearance: none; 
				margin: 0; 
			}
			input[type=number]{
				text-align:right;
				box-sizing: border-box;
				font: 120% sans-serif;
				width: 100% !important;
			}
			[v-cloak]{display : none;}
		</style>
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
	</head>
	<body>
		<header>
			<table>
				<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>
		<form name="form2" method="post" action="">
			<section id="myapp" v-cloak >
				<nav>
					<table>
						<tr><?php menu_desplegable("serv");?></tr>
						<tr>
							<td colspan="3" class="cinta">
								<img src="imagenes/add.png" class="mgbt" v-on:click="location.href='serv-crearBarrio.php'" title="Nuevo">
								<img src="imagenes/guardad.png" title="Guardar" class="mgbt1">
								<img src="imagenes/busca.png" v-on:click="location.href='serv-buscarBarrios.php'" class="mgbt" title="Buscar">
								<img src="imagenes/nv.png" onClick="mypop=window.open('serv-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
							</td>
						</tr>
					</table>
				</nav>
				<article>
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="6" >Buscar Barrios</td>
							<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
						</tr>

                        <tr>
                            <td class="tamano01" style="width: 10%;">Barrio:</td>
                            <td>
                                <input type="text" v-model="buscarBarrio" style="width: 98%;" autocomplete="off">
                            </td>
                            
                            <td style="padding-bottom:0px">
                                <em class="botonflechaverde" v-on:Click="filtrarBarrios">Buscar</em>
                            </td>
                        </tr>
					</table>

					<div class='subpantalla' style='height:66vh; width:99.2%; margin-top:0px; overflow:hidden'>
						<table class='tablamv'>
							<thead>
								<tr style="text-align:Center;">
									<th class="titulosnew00" style="width:6%;">Código barrio</th>
									<th class="titulosnew00">Nombre barrio</th>
									<th class="titulosnew00" style="width:15%;">Departamento</th>
                                    <th class="titulosnew00" style="width:15%;">Municipio</th>
                                    <th class="titulosnew00" style="width:15%;">Centro Poblado</th>
									<th class="titulosnew00" style="width:15%;">Ubicación</th>
									<th class="titulosnew00" style="width:8%;">Eliminar</th>
								</tr>
							</thead>
                            
							<tbody>
								<tr v-for="(barrio, index) in barrios" v-on:dblclick="seleccionaBarrio(barrio)" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
                                    <td style="width:6%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ barrio[0] }}</td>
                                    <td style="font: 120% sans-serif; padding-left:5px;">{{ barrio[1] }}</td>
                                    <td style="width:15%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ barrio[2] }}</td>
                                    <td style="width:15%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ barrio[3] }}</td>
                                    <td style="width:15%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ barrio[4] }}</td>
									<td style="width:15%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ barrio[5] }}</td>
									<td style="width:8%; text-align: center;">
										<a v-on:click="eliminarBarrio(barrio)" style='cursor:pointer;'>
											<img src="imagenes/newdelete.png" style="height:30px;" title="Eliminar">
										</a>
									</td>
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
		
		<script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script src="servicios_publicos/barrios/crear_buscar/serv-barrios.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        
	</body>
</html>