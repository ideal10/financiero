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
		<title>:: IDEAL 10 - Presupuesto</title>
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
				height: 30px;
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
								<img src="imagenes/add.png" v-on:click="location.href='ccp-crearActoAdministrativo.php'" class="mgbt" title="Nuevo">
								<img src="imagenes/guarda.png" v-on:click="guardar" title="Guardar"  class="mgbt">
								<img src="imagenes/busca.png" v-on:click="location.href='ccp-buscarActoAdministrativo.php'" class="mgbt" class="mgbt" title="Buscar">
								<img src="imagenes/nv.png" onClick="mypop=window.open('ccp-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
                                <img src="imagenes/iratras.png" v-on:click="location.href='ccp-buscarActoAdministrativo.php'" title="Atrás" class="mgbt">
							</td>
						</tr>
					</table>
				</nav>
				<article>
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="6">.: Agregar Acto Administrativo:</td>
							<td class="cerrar" style="width:7%" onClick="location.href='ccp-principal.php'">Cerrar</td>
						</tr>

						<tr>
                            <td class="textoNewR">
                                <label class="labelR">Fecha:</label>
                            </td>

                            <td>
								<input type="text" name="fecha" id="fecha" onchange="" maxlength="10" onKeyUp="return tabular(event,this)" id="fecha" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;" ondblclick="displayCalendarFor('fecha');" class="colordobleclik" autocomplete="off">
                            </td>

                            <td class="textoNewR">
                                <label class="labelR">Tipo de acto:</label>
                            </td>
                            <td>
                                <select v-model="tipoActo" style="width: 98%;" disabled>
									<option disabled value="">Seleccione</option>
									<option value="1">Por acuerdo</option>
									<option value="2">Por resolución</option>
									<option value="3">Por decreto</option>
								</select>
                            </td>

                            <td class="textoNewR">
                                <label class="labelR">Número:</label>
                            </td>

                            <td>
                                <input type="text" v-model="consecutivo" style="width: 98%;" readonly>
                            </td>
						</tr>

                        <tr>
                            <td class="textoNewR">
                                <label class="labelR">Acto Adtvo:</label>
                            </td>
                            
                            <td colspan="3">
                                <input type="text" v-model="descripcionActo" style="width: 99.5%;">
                            </td>

							<td class="textoNewR">
								<label class="labelR">Tipo de acuerdo:</label>
							</td>

							<td>
								<select style="width: 98%;" v-model="tipoAcuerdo">
									<option value="I">Inicial</option>
									<option value="M">Modificación</option>
								</select>
							</td>
                        </tr>

                        <tr v-if="tipoAcuerdo == 'I'">
                            <td class="textoNewR">
                                <label class="labelR">Valor inicial:</label>
                            </td>
                            
                            <td>
                                <input type="number" v-model="valorInicial">
                            </td>
                        </tr>

						<tr v-else-if="tipoAcuerdo == 'M'">
							<td class="textoNewR">
                                <label class="labelR">Valor adición:</label>
                            </td>
                            
                            <td>
                                <input type="number" v-model="valorAdicion">
                            </td>

							<td class="textoNewR">
                                <label class="labelR">Valor reducción:</label>
                            </td>
                            
                            <td>
                                <input type="number" v-model="valorReduccion">
                            </td>

							<td class="textoNewR">
                                <label class="labelR">Valor traslados:</label>
                            </td>
                            
                            <td>
                                <input type="number" v-model="valorTraslados">
                            </td>
						</tr>
					</table>

					<div id="cargando" v-if="loading" class="loading">
						<span>Cargando...</span>
					</div>

				</article>
			</section>
		</form>
        
		<script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
        
		<script src="presupuesto_ccpet/actoAdministrativo/editar/ccp-editaActoAdministrativo.js"></script>
        
	</body>
</html> 