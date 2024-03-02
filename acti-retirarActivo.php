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
?>
<!DOCTYPE >
<html lang=es>
	<head>
    <meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Activos fijos</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
        <script type="text/javascript" src="css/programas.js"></script>
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>

		<style>
			[v-cloak]{display : none;}
		</style>
	</head>
	<body>
		<header>
			<table>
				<tr><script>barra_imagenes("acti");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>

		<form name="form2" method="post" action="">
			<section id="myapp" v-cloak >
				<nav>
					<table>
						<tr><?php menu_desplegable("acti");?></tr>
						<tr>
							<td colspan="3" class="cinta">
								<img src="imagenes/add.png" v-on:click="location.href=''" class="mgbt" title="Nuevo">
								<img src="imagenes/guarda.png" v-on:click="" title="Guardar"  class="mgbt">
								<img src="imagenes/busca.png" v-on:click="location.href=''" class="mgbt" title="Buscar">
								<img src="imagenes/nv.png" onClick="mypop=window.open('acti-principal','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
                                <a href="acti-gestiondelosactivos"><img src="imagenes/iratras.png" class="mgbt" alt="Atrás"></a>
							</td>
						</tr>
					</table>
				</nav>

				<article>
                    <div>
                        <table class="inicio">
                            <tr>
                                <td class="titulos" colspan="8">.: Retirar activo</td>
                                <td class="cerrar" style="width:4%" onClick="location.href='acti-principal.php'">Cerrar</td>
                            </tr>
                            
                            <tr>
                                <td class="textonew01" style="width:3.5cm;">.: Placa:</td>
                                <td style="width: 11%;"><input type="text" v-model="activo[0]" @dblclick="despliegaModalActivos" class="colordobleclik" readonly></td>

                                <td class="textonew01" style="width:3.5cm;">.: Nombre activo:</td>
                                <td colspan="3"><input type="text" v-model="activo[1]" style="width: 100%;" readonly></td>

                                <td class="textonew01" style="width:3.5cm;">.: Fecha de retiro:</td>
                                <td style="width: 11%;"><input type="date"></td>
                            </tr>

                            <tr>
                                <td class="textonew01" style="width:3.5cm;">.: Motivo de retiro:</td>
                                <td colspan="5"><textarea style="width:100%"></textarea></td>
                                
                                <td class="textonew01" style="width:3.5cm;">.: Valor activo:</td>
                                <td><input type="text" v-model="formatonumero(activo[2])" style="text-align: center;" readonly></td>
                            </tr>

                            <tr>
                                <td class="textonew01" style="width:3.5cm;">.: Prototipo:</td>
                                <td style="width: 13%;"><input type="text" v-model="activo[3]" style="width:100%" readonly></td>

                                <td class="textonew01" style="width:3.5cm;">.: Dependencia:</td>
                                <td style="width: 13%;"><input type="text" v-model="activo[4]" style="width:100%" readonly></td>

                                <td class="textonew01" style="width:3.5cm;">.: Ubicación:</td>
                                <td style="width: 13%;"><input type="text" v-model="activo[5]" style="width:100%" readonly></td>
                            </tr>
                            
                            <tr>
                                <td class="textonew01" style="width:3.5cm;">.: Referencia:</td>
                                <td style="width: 13%;"><input type="text" v-model="activo[6]" style="width:100%" readonly></td>

                                <td class="textonew01" style="width:3.5cm;">.: Modelo:</td>
                                <td style="width: 13%;"><input type="text" v-model="activo[7]" style="width:100%" readonly></td>

                                <td class="textonew01" style="width:3.5cm;">.: Serial:</td>
                                <td style="width: 13%;"><input type="text" v-model="activo[8]" style="width:100%" readonly></td>
                            </tr>

                            <tr>
                                <td class="textonew01" style="width:3.5cm;">.: Fecha compra:</td>
                                <td style="width: 13%;"><input type="text" v-model="activo[9]" style="width:100%" readonly></td>

                                <td class="textonew01" style="width:3.5cm;">.: Fecha activación:</td>
                                <td style="width: 13%;"><input type="text" v-model="activo[10]" style="width:100%" readonly></td>
                            </tr>
                        </table>
                    </div> 

                    <div v-show="showModalActivos == true">
						<transition name="modal">
							<div class="modal-mask">
								<div class="modal-wrapper">
									<div class="modal-container2">
										<table class="inicio">
											<tr>
												<td class="titulos" colspan="2">Listado de activos</td>
												<td class="cerrar" @click="showModalActivos = false" style="width:7%">Cerrar</td>
											</tr>

                                            <tr>
                                                <td class="textonew01" style="width:2.5cm;">.: Busqueda:</td>
                                                <td><input type="search" v-model="searchActivos" v-on:keyup="filtroActivos" style="width:100%" placeholder="Busqueda por placa o nombre de activo"></td>
                                            </tr>
										</table>
										<table class='tablamv'>
											<thead>
												<tr style="text-align:center;">
													<th class="titulosnew00" style="width: 10%;">Placa</th>
													<th class="titulosnew00">Nombre activo</th>
													<th class="titulosnew00" style="width: 20%;">Dependencia</th>
                                                    <th class="titulosnew00" style="width: 20%;">Ubicación</th>
                                                    <th class="titulosnew00" style="width: 10%;">Valor</th>
                                                    <th style="width: 1%;"></th>
												</tr>
											</thead>
											<tbody>
												<tr v-for="(activo,index) in activos" @click="selecActivo(activo)" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
													<td style="width:10%; text-align:center;"> {{ activo[0] }} </td>
													<td style="text-align:left;"> {{ activo[1] }} </td>
													<td style="width:20%; text-align:center;"> {{ activo[3] }} </td>
													<td style="width:20%; text-align:center;"> {{ activo[4] }} </td>
                                                    <td style="width:10%; text-align:right;"> {{ formatonumero(activo[10]) }} </td>
												</tr>
											</tbody>
										</table>
									</div>
								</div>
							</div>
						</transition>
					</div>  


					<div id="cargando" v-if="loading" class="loading">
						<span>Cargando...</span>
					</div>

				</article>
			</section>
		</form>

		<script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
		<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="activos_fijos/retirarActivo/crear/acti-retirarActivo.js"></script>
        
	</body>
</html>