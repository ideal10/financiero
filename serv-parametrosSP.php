<?php
		require 'comun.inc';
		require 'funciones.inc';
		session_start();
		cargarcodigopag($_GET['codpag'],$_SESSION['nivel']);
		header('Cache-control: private'); // Arregla IE 6
		header("Cache-control: no-cache, no-store, must-revalidate");
		header("Content-Type: text/html;charset=utf8");
		date_default_timezone_set('America/Bogota');
		titlepag();
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html; charset=utf8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: IDEAL 10 - Servicios P&uacute;blicos</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="vue/vue.js"></script>
		<script type="text/javascript" src="css/programas.js"></script>        

		<!-- sweetalert2 -->
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
	</head>
	<body>
		<div class="subpantalla" style="height:640px; width:99.6%; overflow:hidden;">
			<div id="myapp" style="height:inherit;" v-cloak>
				<div>
					<table>
						<tr>
							<script>barra_imagenes("serv");</script>
							<?php cuadro_titulos();?>
						</tr>

						<tr>
							<?php menu_desplegable("serv");?>
						</tr>

						<tr>
							<td colspan="3" class="cinta">
								<a href="#" class="mgbt"><img src="imagenes/add2.png"/></a>
								<a v-on:click="guardar();" class="mgbt"><img src="imagenes/guarda.png" title="Guardar"/></a>
								<a href="#" class="mgbt"><img src="imagenes/buscad.png" title="Buscar"/></a>
								<a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
								<a onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
								<a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
							</td>
						</tr>
					</table>
				</div>

				<table class="inicio grande">
                    <tr>
                        <td class="titulos" colspan="5">.: Parametros Servicios Públicos</td>
                        <td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
                    </tr>    

                    <tr>
                        <td class="tamano01" style="width: 10%;">Rango de consumo:</td>
                        <td style="width: 15%;">
                            <select id="rangoConsumo" v-model="rangoConsumo" class="centrarSelect" style="width: 98%;">
                                <option class="aumentarTamaño" value="unico">Rango único</option>
                                <option class="aumentarTamaño" value="multiple">Rango multiple</option>
                            </select>
                        </td>

                        <td class="tamano01" style="width: 10%;">Periodo de Facturación:</td>
                        <td style="width: 15%;">
                            <select id="periodoFacturacion" v-model="periodoFacturacion" class="centrarSelect" style="width: 98%;">
                                <option class="aumentarTamaño" value="mensual">Mensual</option>
                                <option class="aumentarTamaño" value="bimestral">Bimestral</option>
                                <option class="aumentarTamaño" value="trimestral">Trimestral</option>
                                <option class="aumentarTamaño" value="semestral">Semestral</option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <td class="tamano01" style="width: 10%;">Aplica cobro de intereses por mora:</td>
                        <td style="width: 15%;">
                            <select id="intereses" v-model="intereses" class="centrarSelect" v-on:change="mostrarIntereses" style="width: 98%;">
                                <option class="aumentarTamaño" value="S">Aplica</option>
                                <option class="aumentarTamaño" value="N">No Aplica</option>
                            </select>
                        </td>

                    
                        <td class="tamano01" style="width: 10%;" v-show="showIntereses">Porcentaje de intereses:</td>
                        <td style="width: 15%;">
                            <input type="number" name="porcentajeIntereses" id="porcentajeIntereses" v-model="porcentajeIntereses" v-show="showIntereses" style="width: 98%; height: 30px; text-align:center;">
                        </td>
                    
                    </tr>

                    <tr>
                        <td class="tamano01" style="width: 10%;">Desactivación automatica de los servicios:</td>
                        <td style="width: 15%;">
                            <select id="desactivacionServicios" v-model="desactivacionServicios" v-on:change="mostrarFacturas" class="centrarSelect" style="width: 98%;">
                                <option class="aumentarTamaño" value="S">Si</option>
                                <option class="aumentarTamaño" value="N">No</option>
                            </select>
                        </td>

                        <td class="tamano01" style="width: 10%;" v-show="showDesactivacion">Numero de facturas vencidas:</td>
                        <td>
                            <input type="number" id="facturasVencidas" v-model="facturasVencidas" v-show="showDesactivacion" style="width: 98%; height: 30px; text-align:center;">
                        </td>
                    </tr>

					<tr>
						<td class="tamano01" style="width: 10%;" v-show="showIntereses">Porcentaje Minimo para Acuerdo de Pago:</td>
                        <td style="width: 15%;">
                            <input type="number" name="porcentajeAcuerdo" id="porcentajeAcuerdo" v-model="porcentajeAcuerdo" v-show="showIntereses" style="width: 98%; height: 30px; text-align:center;">
                        </td>
					</tr>
				</table>

			</div>
		</div>
		
		
		<script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script src="vue/servicios_publicos/serv-parametrosSP.js?<?php echo date('d_m_Y_h_i_s');?>"></script>	
	</body>
</html>