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
				<tr><script>barra_imagenes("ccpet");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>
		<form name="form2" method="post" action="">
			<section id="myapp" v-cloak >
				<nav>
					<table>
						<tr><?php menu_desplegable("ccpet");?></tr>
						<tr>
							<td colspan="3" class="cinta">
								<img src="imagenes/add.png" class="mgbt" v-on:click="location.href='ccp-crearActoAdministrativo.php'" title="Nuevo">
								<img src="imagenes/guardad.png" title="Guardar" class="mgbt1">
								<img src="imagenes/busca.png" v-on:click="location.href='ccp-buscarActoAdministrativo.php'" class="mgbt" title="Buscar">
								<img src="imagenes/nv.png" onClick="mypop=window.open('ccp-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
							</td>
						</tr>
					</table>
				</nav>
				<article>
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="20" >Buscar Barrios</td>
							<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
						</tr>

                        <tr>
                            <td class="textoNewR">
                                <label class="labelR">Número:</label>
                            </td>

                            <td>
                                <input type="text" v-model="numero" autocomplete="off">
                            </td>

                            <td class="textoNewR">
                                <label class="labelR">Fecha Inicial:</label>
                            </td>

                            <td>
								<input type="text" name="fechaInicial" id="fechaInicial" onchange="" maxlength="10" onKeyUp="return tabular(event,this)" id="fechaInicial" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;" ondblclick="displayCalendarFor('fechaInicial');" class="colordobleclik" autocomplete="off">
                            </td>

                            <td class="textoNewR">
                                <label class="labelR">Fecha Final:</label>
                            </td>

                            <td>
								<input type="text" name="fechaFinal" id="fechaFinal" onchange="" maxlength="10" onKeyUp="return tabular(event,this)" id="fechaFinal" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;" ondblclick="displayCalendarFor('fechaFinal');" class="colordobleclik" autocomplete="off">
                            </td>
                            
                            <td style="padding-bottom:0px">
                                <em class="botonflechaverde" v-on:Click="buscarActos">Buscar</em>
                            </td>
                        </tr>
					</table>

					<div class='subpantalla' style='height:66vh; width:99.2%; margin-top:0px; overflow:hidden'>
						<table class='tablamv'>
							<thead>
								<tr style="text-align:Center;">
									<th class="titulosnew00" style="width:6%;">Vigencia</th>
									<th class="titulosnew00" style="width:6%;">Número</th>
									<th class="titulosnew00">Acto Administrativo</th>
                                    <th class="titulosnew00" style="width:10%;">Valor inicial</th>
                                    <th class="titulosnew00" style="width:10%;">Adición</th>
									<th class="titulosnew00" style="width:10%;">Reducción</th>
									<th class="titulosnew00" style="width:10%;">Traslado</th>
                                    <th class="titulosnew00" style="width:8%;">Fecha acuerdo</th>
                                    <th class="titulosnew00" style="width:8%;">Tipo acto</th>
									<th class="titulosnew00" style="width:6%;">Estado</th>
                                    <th class="titulosnew00" style="width:5%;">Anular</th>
								</tr>
							</thead>
                            
							<tr v-show="!existeInformacion">
                                <td colspan="7">
                                    <div style="text-align: center; color:turquoise; font-size:large" class="h4 text-primary text-center">
                                        Utilice los filtros para buscar información.
                                    </div>
                                </td>
                            </tr>

							<tbody>
								<tr v-for="(actos, index) in actosAdministrativos" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" v-on:dblclick="seleccionaActo(actos)" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
									<td style="width:6%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ actos[4] }}</td>
									<td style="width:6%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ actos[1] }}</td>
									<td style="font: 120% sans-serif; padding-left:5px;">{{ actos[2] }}</td>
									<td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:right;">{{ formatonumero(actos[8]) }}</td>
									<td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:right;">{{ formatonumero(actos[5]) }}</td>
									<td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:right;">{{ formatonumero(actos[6]) }}</td>
									<td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:right;">{{ formatonumero(actos[7]) }}</td>
									<td style="width:8%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ actos[3] }}</td>
									<td style="width:8%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ buscarActo(actos[11]) }}</td>
									<td style="width:6%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ buscaEstado(actos[9]) }}</td>
									<td style="width:5%; text-align: right;">
										<a v-on:click="anular(actos[9], actos[0])" style='cursor:pointer;'>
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
		<script src="presupuesto_ccpet/actoAdministrativo/buscar/ccp-buscarActoAdminsitrativo.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        
	</body>
</html>