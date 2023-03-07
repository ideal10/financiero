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
		<title>:: IDEAL 10 - Presupuesto CCPET</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        <script>
            
        </script>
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
				/* width: 100% !important; */
			}
			[v-cloak]{display : none;}

			.centrarSelect {

				height: 30px !important;
				text-align-last:center !important;
			}

			.aumentarTamaño {

				font-size:15px;
			}

            .tamano01 {
                text-align: center !important;
            }

            td {
				font-family: "Courier New", monospace;
            }
		</style>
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
								<img src="imagenes/add.png" v-on:click="location.href=''" class="mgbt" title="Nuevo">
								<img src="imagenes/guarda.png" title="Guardar" v-on:click="" class="mgbt">
								<img src="imagenes/busca.png" v-on:click="location.href=''" class="mgbt" title="Buscar">
								<img src="imagenes/nv.png" onClick="mypop=window.open('ccp-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
                                <img src="imagenes/excel.png" title="Excel" class="mgbt" v-on:click="excel">
							</td>
						</tr>
					</table>
				</nav>

				<article>
                    <div>
                        <table class="inicio grande">
                            <tr>
                                <td class="titulos" colspan="9">.: Reporte CDP</td>
                            	<td class="cerrar" style="width:4%" onClick="location.href='ccp-principal.php'">Cerrar</td>
                            </tr>

                            <tr>
                                <td style="width:3cm;">Fecha Inicial:</td>
                                <td style="width:10%;">
                                    <input type="text" name="fecha"  value="<?php echo $_POST['fechaIni']?>" onKeyUp="return tabular(event,this)" id="fechaIni" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaIni');" class="colordobleclik" autocomplete="off" onChange="" readonly>
                                </td>
                                <td style="width:3cm;">Fecha Final:</td>
                                <td style="width:10%;">
                                    <input type="text" name="fechaFin" value="<?php echo $_POST['fecha2']?>" onKeyUp="return tabular(event,this)" id="fechaFin" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaFin');" class="colordobleclik" autocomplete="off" onChange="" readonly>
                                </td>
                                <td colspan="2" style="padding-bottom:0px">
                                    <em class="botonflechaverde" v-on:click="traeDatosFormulario">Buscar</em>
                                </td>
                            </tr>

                          
                        </table>

						<div class='subpantalla' style='height:65vh; width:99.2%; margin-top:0px; overflow: hidden;'>
							<table>
								<tr>
									<td class="titulos" colspan="10">.: Detalles informe</td>
								</tr>
							</table>

                            <table class='tablamv'>
                                <thead>
                                    <tr style="text-align:Center;">
                                        <th class="titulosnew00" style="width:4%;">Vigencia</th>
                                        <th class="titulosnew00" style="width:6%;">Consvigencia</th>
                                        <th class="titulosnew00" style="width:6%;">Fecha</th>
                                        <th class="titulosnew00" style="width:10%;">Objeto</th>
                                        <th class="titulosnew00" style="width:10%;">Cuenta</th>
										<th class="titulosnew00" style="width:10%;">producto servicio</th>
										<th class="titulosnew00" style="width:10%;">fuente</th>
										<th class="titulosnew00" style="width:10%;">bpim</th>
										<th class="titulosnew00" style="width:10%;">indicador producto</th>
										<th class="titulosnew00" style="width:6%;">medio pago</th>
										<th class="titulosnew00" style="width:7%;">Vigencia gasto</th>
                                        <th class="titulosnew00" style="width:10%;">Valor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(det,index) in detalles" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
                                        <td style="width:4%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[0] }}</td>
                                        <td style="width:6%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[1] }}</td>
                                        <td style="width:6%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[2] }}</td>
                                        <td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[3] }}</td>
                                        <td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[4] }}</td>
                                        <td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[5] }}</td>
                                        <td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[6] }}</td>
                                        <td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[7] }}</td>
                                        <td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[8] }}</td>
                                        <td style="width:6%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[9] }}</td>
                                        <td style="width:7%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ det[10] }}</td>
                                        <td style="width:10%; font: 120% sans-serif; padding-left:5px; text-align:center;"> {{ formatonumero(det[11]) }}</td>


                                        <input type='hidden' name='vigencia[]' v-model="det[0]">	
                                        <input type='hidden' name='consvigencia[]' v-model="det[1]">	
                                        <input type='hidden' name='fecha[]' v-model="det[2]">	
                                        <input type='hidden' name='objeto[]' v-model="det[3]">	
                                        <input type='hidden' name='cuenta[]' v-model="det[4]">	
                                        <input type='hidden' name='productoServicio[]' v-model="det[5]">	
                                        <input type='hidden' name='fuente[]' v-model="det[6]">	
                                        <input type='hidden' name='bpim[]' v-model="det[7]">	
                                        <input type='hidden' name='indicadorProducto[]' v-model="det[8]">	
                                        <input type='hidden' name='medioPago[]' v-model="det[9]">	
                                        <input type='hidden' name='vigenciaGasto[]' v-model="det[10]">
                                        <input type='hidden' name='valor[]' v-model="det[11]">		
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
		<script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script src="presupuesto_ccpet/reporteCDP/ccp-informeCDP.js?"></script>
        
	</body>
</html>