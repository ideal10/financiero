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
								<img src="imagenes/add.png" v-on:click="location.href='inve-crearEntradaServicio.php'" class="mgbt1" title="Nuevo">
								<img src="imagenes/guarda.png" v-on:click="guardar" title="Guardar"  class="mgbt">
								<img src="imagenes/busca.png" v-on:click="location.href='inve-buscarEntradaServicio.php'" class="mgbt" title="Buscar">
								<img src="imagenes/nv.png" onClick="mypop=window.open('acti-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
							</td>
						</tr>
					</table>
				</nav>

				<article>
					<div>
						<table class="inicio">
							<tr>
								<td class="titulos" colspan="8">.: Orden de activación:</td>
                            	<td class="cerrar" style="width:4%" onClick="location.href='acti-principal.php'">Cerrar</td>
							</tr>

                            <tr>
								<td class="textonew00" style="width:3.5cm;">.: Tipo movimiento:</td>
                            	<td>
                                    <select class="centrarOption" style="width: 25%;">
                                        <option v-bind:value="1">Entrada</option>
                                        <option v-bind:value="3">Reversion entrada</option>
                                    </select>
                                </td>
							</tr>
						</table>

                        <table class="inicio">
                            <tr>
                                <td class="titulos" colspan="12">.: Gestión de activo</td>
                            </tr>
                            
                            <tr>
                                <td class="textonew00" style="width:3.5cm;">.: Orden:</td>
                                <td>
                                    <input type="text">
                                </td>

                                <td class="textonew00" style="width:3.5cm;">.: Fecha:</td>
                                <td>
                                    <input type="text">
                                </td>

                                <td class="textonew00" style="width:3.5cm;">.: Origen:</td>
                                <td>
                                    <input type="text">
                                </td>

                                <td class="textonew00" style="width:3.5cm;">.: Documento: </td>
                                <td>
                                    <input type="text">
                                </td>

                                <td class="textonew00" style="width:3.5cm;">.: Valor: </td>
                                <td>
                                    <input type="text">
                                </td>
                            </tr>
                        </table>
					</div>

                    <div class="tabsmeci" style="min-height: 190px !important;">
                        <div class="tab">
                            <input type="radio" id="tab-1" name="tabgroup1"  v-model="tabgroup1"  value="1" >
                            <label for="tab-1">Categoría</label>
                            <div class="content" style="overflow:hidden;">
                                <table class="inicio">
                                    <tr>
                                        <td class="titulos2" colspan="8">.: Categorías del activo</td>
                                    </tr>

                                    <tr>
                                        <td class="textonew00" style="width:3.5cm;">.: Clase:</td>
                                        <td>
                                            <select style="width: 99%;">
                                                <option value="">...</option>
                                            </select>
                                        </td>

                                        <td class="textonew00" style="width:3.5cm;">.: Grupo:</td>
                                        <td>
                                            <select style="width: 99%;">
                                                <option value="">...</option>
                                            </select>
                                        </td>

                                        <td class="textonew00" style="width:3.5cm;">.: Tipo:</td>
                                        <td>
                                            <select style="width: 99%;">
                                                <option value="">...</option>
                                            </select>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td class="textonew00" style="width:3.5cm;">.: Prototipo:</td>
                                        <td>
                                            <select style="width: 99%;">
                                                <option value="">...</option>
                                            </select>
                                        </td>

                                        <td class="textonew00" style="width:3.5cm;">.: Dependencia:</td>
                                        <td>
                                            <select style="width: 99%;">
                                                <option value="">...</option>
                                            </select>
                                        </td>

                                        <td class="textonew00" style="width:3.5cm;">.: Ubicación:</td>
                                        <td>
                                            <select style="width: 99%;">
                                                <option value="">...</option>
                                            </select>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td class="textonew00" style="width:3.5cm;">.: Centro de costos:</td>
                                        <td>
                                            <select style="width: 99%;">
                                                <option value="">...</option>
                                            </select>
                                        </td>

                                        <td class="textonew00" style="width:3.5cm;">.: Disposición de activo:</td>
                                        <td>
                                            <select style="width: 99%;">
                                                <option value="">...</option>
                                            </select>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <div class="tab">
                            <input type="radio" id="tab-2" name="tabgroup1"  v-model="tabgroup1"  value="2" >
                            <label for="tab-2">Información activo</label>
                            <div class="content" style="overflow:hidden;">
                                <table class="inicio">
                                    <tr>
                                        <td class="titulos2" colspan="10">.: Detalles del activo</td>
                                    </tr>
                                    
                                    <tr>
                                        <td class="textonew00" style="width:3.5cm;">.: Placa:</td>
                                        <td>
                                            <input type="text" readonly>
                                        </td>

                                        <td class="textonew00" style="width:3.5cm;">.: Nombre activo:</td>
                                        <td colspan="2">
                                            <input type="text" style="width: 99%">
                                        </td>

                                        <td class="textonew00" style="width:3.5cm;">.: Valor activo:</td>
                                        <td>
                                            <input type="text">
                                        </td>
                                    </tr>

                                    <tr>
                                        <td class="textonew00" style="width:3.5cm;">.: Referencia:</td>
                                        <td>
                                            <input type="text">
                                        </td>

                                        <td class="textonew00" style="width:3.5cm;">.: Modelo:</td>
                                        <td>
                                            <input type="text">
                                        </td>

                                        <td class="textonew00" style="width:3.5cm;">.: Serial:</td>
                                        <td>
                                            <input type="text">
                                        </td>

                                        <td class="textonew00" style="width:3.5cm;">.: Estado:</td>
                                        <td>
                                            <input type="text">
                                        </td>
                                    </tr>

                                    <tr>
                                        <td class="textonew00" style="width:3.5cm;">.: Fecha compra:</td>
                                        <td>
                                            <input type="text">
                                        </td>

                                        <td class="textonew00" style="width:3.5cm;">.: Fecha activación:</td>
                                        <td>
                                            <input type="text">
                                        </td>

                                        <td class="textonew00" style="width:3.5cm;">.: Unidad de medida:</td>
                                        <td>
                                            <input type="text">
                                        </td>
                                    </tr>

                                    <tr>
                                        <td class="textonew00" style="width:3.5cm;">.: Depreciación en bloque:</td>
                                        <td>
                                            <input type="text">
                                        </td>

                                        <td class="textonew00" style="width:3.5cm;">.: Depreciación individual:</td>
                                        <td>
                                            <input type="text">
                                        </td>

                                        <td class="textonew00" style="width:3.5cm;">.: Saldo:</td>
                                        <td>
                                            <input type="text">
                                        </td>
                                    </tr>

                                    <tr>
                                        <td class="textonew00" style="width:3.5cm;">.: Foto:</td>
                                        <td>
                                            <input type="text">
                                        </td>

                                        <td class="textonew00" style="width:3.5cm;">.: Ficha tecnica:</td>
                                        <td>
                                            <input type="text">
                                        </td>

                                        <td>
                                            <input type="button" value="Agregar Activo">
                                        </td>
                                    </tr>
                                </table>
                            </div>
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
		<script src="almacen/EntradaServicio/crear/inve-crearEntradaServicio.js?"></script>
        
	</body>
</html>