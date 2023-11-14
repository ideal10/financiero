<?php
require 'comun.inc';
require 'funciones.inc';
session_start();
cargarcodigopag($_GET['codpag'], $_SESSION['nivel']);
header('Cache-control: private'); // Arregla IE 6
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
date_default_timezone_set('America/Bogota');
titlepag();
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=utf8" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Almacen</title>
	<link rel="shortcut icon" href="favicon.ico"/>
	<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" />
	<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script src="vue/vue.js"></script>
	<script type="text/javascript" src="css/programas.js"></script>

	<!-- sweetalert2 -->
	<script src="sweetalert2/dist/sweetalert2.min.js"></script>
	<link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">

	<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" integrity="sha384-9aIt2nRpC12Uk9gS9baDl411NQApFmC26EwAOH8WgZl5MYYxFfc+NcPb1dKGj7Sk" crossorigin="anonymous">

	<link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
	<script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>

	<script>
		function cambiaFecha() {
			var fecha = document.getElementById('fecha').value;
			fecArray = fecha.split('/');
			document.getElementById('vigencia').value = fecArray[2];
		}
	</script>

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

		.modal-body {
			max-height: 500px;
			overflow-y: scroll;
		}

		.modal-intermetio {
			margin: 0 15px;
			font-family: helvética !important;
			font-size: 26px !important;
			padding: 10px 0;
		}

		.modal-intermedio-agregar {
			text-align: right;
			padding: 4px;
			margin-top: 6px;
			margin-right: 20px
		}

		.modal-body_1 {
			padding-top: 15px;
			height: 40px;
		}

		.loader-table {
			/* background-color: #dff9fb;
				opacity: .5; */
			display: flex;
			align-items: center;
			justify-content: center;
			height: 75%;
		}

		.spinner {
			border: 4px solid rgba(0, 0, 0, 0.2);
			border-left-color: #39C;
			border-radius: 50%;
			width: 50px;
			height: 50px;
			animation: spin .9s linear infinite;
		}

		@keyframes spin {
			to {
				transform: rotate(360deg);
			}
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

		[v-cloak] {
			display: none;
		}

		label {
			font-size: 13px;
		}

		input {
			height: calc(1em + 0.6rem + 0.5px) !important;
			font-size: 14px !important;
			margin-top: 4px !important;
		}
	</style>
</head>

<body>
	<div class="subpantalla" style="height:640px; width:99.6%; overflow:hidden; height: 95%;">
		<div id="myapp" style="height:inherit;" v-cloak>
			<div>
				<table>
					<tr>
						<script>
							barra_imagenes("inve");
						</script>
						<?php cuadro_titulos(); ?>
					</tr>

					<tr>
						<?php menu_desplegable("inve"); ?>
					</tr>

					<tr>
						<td colspan="3" class="cinta">
							<a href="inve-salidaDirecta.php" class="mgbt"><img src="imagenes/add.png" /></a>
							<a v-on:click="guardar();" class="mgbt"><img src="imagenes/guarda.png" title="Guardar" /></a>
							<a href="inve-buscar-salidasDirectas.php" class="mgbt"><img src="imagenes/busca.png" title="Buscar" /></a>
							<a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
							<a onclick="mypop=window.open('inve-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
							<a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
							<a href="inve-menuSalidas.php" class="mgbt"><img src="imagenes/iratras.png" title="Atrás"></a>
						</td>
					</tr>
				</table>
			</div>

			<div v-if="tipoMovimiento == '2'">
				<table class="inicio grande">
					<tr>
						<td class="titulos" colspan="10">.: Salida directa</td>
						<td class="cerrar" style="width:4%" onClick="location.href='inve-principal.php'">Cerrar</td>
					</tr>

					<tr>
						<td class="tamano01" style="width: 10%;">Tipo de movimiento: </td>
						<td>
							<select name="tipoMovimiento" id="tipoMovimiento" v-model="tipoMovimiento" class="centrarSelect" style="width: 98%;" v-on:change="buscaConsecutivo">
								<option class="aumentarOption" v-bind:value="2">2 - Salida</option>
								<option class="aumentarOption" v-bind:value="4">4 - Reversión salida</option>
							</select>
						</td>

						<td class="tamano01" style="width: 8%;">Consecutivo:</td>
						<td style="width: 5%;">
							<input type="text" name='consecutivo' id='consecutivo' v-model='consecutivo' style="width: 100%; height: 30px; text-align:center;" readonly>
						</td>

						<td class="tamano01" style="width: 8%;">Fecha:</td>
						<td style="width:10%;">
							<input type="text" name="fecha" id="fecha" onchange="cambiaFecha();" value="<?php echo @$_POST['fecha'] ?>" maxlength="10" onKeyUp="return tabular(event,this)" id="fecha" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;width:100%;" onClick="displayCalendarFor('fecha');" class="colordobleclik" readonly />
						</td>

						<td class="tamano01" style="width: 8%;">Vigencia: </td>
						<td style="width: 5%;">
							<input type="text" name='vigencia' id='vigencia' style="width: 100%; height: 30px; text-align:center;" readonly>
						</td>

						<td class="tamano01" style="width: 8%;">Descripción: </td>
						<td>
							<input type="text" name='descripcion' id='descripcion' v-model='descripcion' style="width: 100%; height: 30px;">
						</td>
					</tr>
				</table>

				<table class="inicio grande">
					<tr>
						<td class="titulos" colspan="10">.: Gestión inventario</td>
					</tr>

					<tr>
						<td class="tamano01" style="width: 10%;">Bodega: </td>
						<td style="width: 15%;">
							<select name="bodega" id="bodega" v-model="bodega" class="centrarSelect" style="width: 98%;">
								<option class="aumentarOption" v-for="bodega in bodegas" v-bind:value="bodega[0]">
									{{ bodega[1] }}
								</option>
							</select>
						</td>

						<td class="tamano01" style="width: 10%;">Centro Costo: </td>
						<td style="width: 10%;">
							<select name="cc" id="cc" v-model="cc" class="centrarSelect" style="width: 98%;">
								<option class="aumentarOption" v-for="centro in centroCostos" v-bind:value="centro[0]">
									{{ centro[0] }} - {{ centro[1] }}
								</option>
							</select>
						</td>

						<td class="tamano01" style="width: 8%;">Articulo: </td>
						<td style="width: 15%;">
							<input type="text" name='articulo' id='articulo' v-model='articulo' style="width: 100%; height: 30px; text-align:center;" class="colordobleclik" v-on:dblclick="ventanaArticulo" v-on:keyup.13="buscarArticulo" autocomplete="off">
						</td>

						<td>
							<input type="text" name='nombreArticulo' id='nombreArticulo' v-model='nombreArticulo' style="width: 99%; height: 30px; text-align:center;" readonly>
						</td>
					</tr>
				</table>

				<table class="inicio grande">
					<tr>
						<tr>
							<td class="titulos" colspan="10">.: Detalle articulo</td>
						</tr>

					<td class="tamano01" style="width: 8%;">Código articulo:</td>
					<td style="width: 5%;">
						<input type="text" name='articulo2' id='articulo2' v-model='articulo2' style="width: 100%; height: 30px; text-align:center;" readonly>
						<input type="hidden" name="ccArticulo" id="ccArticulo" v-model="ccArticulo">
						<input type="hidden" name="bodegaArticulo" id="bodegaArticulo" v-model="bodegaArticulo">
						<input type="hidden" name="valorUnitario" id="valorUnitario" v-model="valorUnitario">
					</td>

					<td class="tamano01" style="width: 8%;">Nombre articulo:</td>
					<td colspan="2">
						<input type="text" name='nombreArticulo' id='nombreArticulo' v-model='nombreArticulo' style="width: 99%; height: 30px; text-align:center;" readonly>
					</td>

					<td class="tamano01" style="width: 8%;">Unidad medida:</td>
					<td style="width: 8;">
						<input type="text" name='unidadMedida' id='unidadMedida' v-model='unidadMedida' style="height: 30px; text-align:center;" readonly>
					</td>
					</tr>

					<tr>
						<td class="tamano01" style="width: 8%;">Cantidad bodega:</td>
						<td style="width: 5%;">
							<input type="text" name='cantidadBodega' id='cantidadBodega' v-model='cantidadBodega' style="width: 100%; height: 30px; text-align:center;" readonly>
						</td>

						<td class="tamano01" style="width: 8%;">Cantidad salida:</td>
						<td style="width: 5%;">
							<input type="text" name='cantidadSalida' id='cantidadSalida' v-model='cantidadSalida' v-on:change="validaCantidadSalida" style="width: 100%; height: 30px; text-align:center;">
						</td>

						<td class="tamano01" style="width: 10%;">Destino salida: </td>
						<td style="width: 8%;">
							<select name="destinoSalida" id="destinoSalida" v-model="destinoSalida" v-on:change="validaDestino" class="centrarSelect" style="width: 98%;">
								<option class="aumentarOption" value="AG">Gastos</option>
								<option class="aumentarOption" value="AC">Costos</option>
								<option class="aumentarOption" value="AI">Inversión</option>
								<option class="aumentarOption" value="AP">Propiedad, planta y equipo</option>
								<option class="aumentarOption" value="ACC">Contrucciones en curso</option>
								<option class="aumentarOption" value="AM">Maquinaria, planta y equipo en montaje</option>
							</select>
						</td>

						<td v-show="sector_cuentas" class="tamano01" style="width: 8%;">Sector: </td>
						<td v-show="sector_cuentas" style="width: 20%;">
							<select name="sector" id="sector" v-model="sector" class="centrarSelect" style="width: 98%;">
								<option class="aumentarOption" v-for="sector in sectores" v-bind:value="sector[1]">{{ sector[0] }}</option>
							</select>
						</td>

						<td v-show="contrucciones" class="tamano01" style="width: 8%;">Construcciones en curso: </td>
						<td v-show="contrucciones" style="width: 20%;">
							<input type="text" name="descripcionOrdenConstruccion" id="descripcionOrdenConstruccion" v-model="descripcionOrdenConstruccion" v-on:dblclick="desplegaModalContrucciones" style="width: 100%;" class="colordobleclik" autocomplete="off" readonly>
						</td>

						<td v-show="montaje" class="tamano01" style="width: 8%;">Maquinaria en montaje: </td>
						<td v-show="montaje" style="width: 20%;">
							<input type="text" name="descripcionOrdenMontaje" id="descripcionOrdenMontaje" v-model="descripcionOrdenMontaje" v-on:dblclick="desplegaModalMontajes" style="width: 100%;" class="colordobleclik" autocomplete="off" readonly>
						</td>
					</tr>

					<tr>
						<td class="tamano01" style="width: 8%;">Cuenta contable: </td>
						<td style="width: 15%;">
							<input type="text" name='cuentaContable' id='cuentaContable' v-model='cuentaContable' style="width: 100%; height: 30px; text-align:center;" class="colordobleclik" v-on:dblclick="ventanaCuentaContable" readonly>
							<input type="hidden" name="cuenta" id="cuenta" v-model="cuenta">
						</td>

						<td class="tamano01" style="width: 10%;">Centro costo destino: </td>
						<td style="width: 10%;">
							<select name="ccDestino" id="ccDestino" v-model="ccDestino" class="centrarSelect" style="width: 98%;">
								<option class="aumentarOption" v-for="centro in centroCostos" v-bind:value="centro[0]">
									{{ centro[0] }} - {{ centro[1] }}
								</option>
							</select>
						</td>

						<td colspan='2'><em class='botonflechaverde' v-on:click="agregararticulo" style='float:rigth;'>Agregar articulo</em></td>
					</tr>
				</table>

				<div id="cargando" v-if="loading" class="loading">
					<span>Cargando...</span>
				</div>

				<div class="subpantalla" style="height: 30%; overflow-x:hidden;">
					<table>
						<thead>
							<tr>
								<td class="titulos" colspan="20" height="25">Detalle Gestión Inventario - Salida</td>
							</tr>

							<tr class="titulos2">
								<td style="text-align: center; width: 4%">Cod de articulo </td>
								<td style="text-align: center; width: 4%">Nombre articulo </td>
								<td style="text-align: center; width: 4%">Cantidad en bodega </td>
								<td style="text-align: center; width: 4%">Cantidad de salida </td>
								<td style="text-align: center; width: 4%">Unidad medida </td>
								<td style="text-align: center; width: 4%">Bodega </td>
								<td style="text-align: center; width: 4%">CC articulo </td>
								<td style="text-align: center; width: 4%">Cod de cuenta </td>
								<td style="text-align: center; width: 4%">Nombre de cuenta </td>
								<td style="text-align: center; width: 4%">CC salida </td>
								<td style="text-align: center; width: 4%">Valor unitario </td>
								<td style="text-align: center; width: 4%">Valor total </td>
								<td style="text-align: center; width: 4%">Eliminar </td>
							</tr>
						</thead>


						<tbody>
							<tr v-for="(inventario,index) in detalleInventario" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; text-align:center;'>
								<td style="font: 110% sans-serif; padding-left:10px">{{ inventario[0] }}</td>
								<td style="font: 110% sans-serif; padding-left:10px">{{ inventario[1] }}</td>
								<td style="font: 110% sans-serif; padding-left:10px">{{ inventario[2] }}</td>
								<td style="font: 110% sans-serif; padding-left:10px">{{ inventario[3] }}</td>
								<td style="font: 110% sans-serif; padding-left:10px">{{ inventario[4] }}</td>
								<td style="font: 110% sans-serif; padding-left:10px">{{ inventario[5] }}</td>
								<td style="font: 110% sans-serif; padding-left:10px">{{ inventario[6] }}</td>
								<td style="font: 110% sans-serif; padding-left:10px">{{ inventario[7] }}</td>
								<td style="font: 110% sans-serif; padding-left:10px">{{ inventario[8] }}</td>
								<td style="font: 110% sans-serif; padding-left:10px">{{ inventario[9] }}</td>
								<td style="font: 110% sans-serif; padding-left:10px">{{ inventario[10] }}</td>
								<td style="font: 110% sans-serif; padding-left:10px">{{ inventario[11] }}</td>
								<td>
									<button type="button" class="btn btn-danger" v-on:click="eliminarArticulo(inventario)">Eliminar</button>
								</td>
							</tr>
						</tbody>

						<thead>
							<tr class='titulos2' style='text-align:right;'>
								<td colspan='11'>Total: </td>

								<td>
									<input type="text" name="valorTotal" id="valorTotal" v-model="valorTotal" readonly>
								</td>
							</tr>
						</thead>
					</table>
				</div>

				<div v-show="showModal_articulos">
					<transition name="modal">
						<div class="modal-mask">
							<div class="modal-wrapper">
								<div class="modal-dialog modal-lg" style="max-width: 1200px !important;" role="document">
									<div class="modal-content" style="width: 1200px !important;" scrollable>
										<div class="modal-header">
											<h5 class="modal-title">Articulos disponibles</h5>
											<button type="button" class="close" data-dismiss="modal" aria-label="Close">
												<span aria-hidden="true" @click="showModal_articulos = false">&times;</span>
											</button>
										</div>
										<div class="modal-body">
											<div style="margin: 2px 0 0 0;">
												<div class="row" style="margin: 4px; border-radius:4px; background-color: #F6F6F6; ">
													<div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
														<label for="">Código de articulo:</label>
													</div>

													<div class="col-md-6 col-md-offset-6" style="padding: 4px">
														<input type="text" class="form-control" v-model="searchArticulo" v-on:keyup="searchCodigoArticulos" placeholder="Buscar por nombre o código de la cuenta" style="font: sans-serif; ">
													</div>
												</div>
												<table>
													<thead>
														<tr class='titulos'>
															<td width="10%" style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">Codigo </td>
															<td width="20%" style="font: 120% sans-serif; ">Nombre </td>
															<td width="20%" style="font: 120% sans-serif; ">Grupo inventario </td>
															<td width="10%" style="font: 120% sans-serif; ">Disponible </td>
															<td width="10%" style="font: 120% sans-serif; ">Unidad </td>
															<td width="5%" style="font: 120% sans-serif; ">Bodega </td>
															<td width="5%" style="font: 120% sans-serif; ">CC </td>
														</tr>
													</thead>
												</table>
											</div>
											<div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
												<table class='inicio inicio--no-shadow'>
													<tbody>
														<tr v-for="(articulo,index) in listadoArticulos" v-on:click="seleccionaArticulo(articulo)" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
															<td width="10%" style="font: 110% sans-serif; padding-left:10px">{{ articulo[0] }}</td>
															<td width="20%" style="font: 110% sans-serif; padding-left:10px">{{ articulo[1] }}</td>
															<td width="20%" style="font: 110% sans-serif; padding-left:10px">{{ articulo[2] }}</td>
															<td width="10%" style="font: 110% sans-serif; padding-left:10px">{{ articulo[3] }}</td>
															<td width="10%" style="font: 110% sans-serif; padding-left:10px">{{ articulo[4] }}</td>
															<td width="5%" style="font: 110% sans-serif; padding-left:10px">{{ articulo[5] }}</td>
															<td width="5%" style="font: 110% sans-serif; padding-left:10px">{{ articulo[6] }}</td>
														</tr>
													</tbody>
												</table>
											</div>
										</div>
										<div class="modal-footer">
											<button type="button" class="btn btn-secondary" @click="showModal_articulos = false">Cerrar</button>
										</div>
									</div>
								</div>
							</div>
						</div>
					</transition>
				</div>

				<div v-show="showModal_cuentas" id="showModal_cuentas">
					<transition name="modal">
						<div class="modal-mask">
							<div class="modal-wrapper">
								<div class="modal-dialog modal-lg" style="max-width: 1200px !important;" role="document">
									<div class="modal-content" style="width: 1200px !important;" scrollable>
										<div class="modal-header">
											<h5 class="modal-title">Cuentas Contables</h5>
											<button type="button" class="close" data-dismiss="modal" aria-label="Close">
												<span aria-hidden="true" @click="showModal_cuentas = false">&times;</span>
											</button>
										</div>
										<div class="modal-body">
											<div style="margin: 2px 0 0 0;">
												<div class="row" style="margin: 4px; border-radius:4px; background-color: #F6F6F6; ">
													<div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
														<label for="">Código de cuenta:</label>
													</div>

													<div class="col-md-6 col-md-offset-6" style="padding: 4px">
														<input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo de la cuenta" style="font: sans-serif; ">
													</div>
												</div>
												<table>
													<thead>
														<tr class='titulos'>
															<td width="10%" style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">Codigo </td>
															<td width="20%" style="font: 120% sans-serif; ">Nombre </td>
														</tr>
													</thead>
												</table>
											</div>
											<div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
												<table class='inicio inicio--no-shadow'>
													<tbody>
														<tr v-for="(cuenta,index) in cuentas" v-on:click="seleccionaCuenta(cuenta)" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
															<td width="10%" style="font: 110% sans-serif; padding-left:10px">{{ cuenta[0] }}</td>
															<td width="20%" style="font: 110% sans-serif; padding-left:10px">{{ cuenta[1] }}</td>
														</tr>
													</tbody>
												</table>
											</div>
										</div>
										<div class="modal-footer">
											<button type="button" class="btn btn-secondary" @click="showModal_cuentas = false">Cerrar</button>
										</div>
									</div>
								</div>
							</div>
						</div>
					</transition>
				</div>

				<div v-show="showModal_contrucciones" id="showModal_contrucciones">
					<transition name="modal">
						<div class="modal-mask">
							<div class="modal-wrapper">
								<div class="modal-dialog modal-lg" style="max-width: 1200px !important;" role="document">
									<div class="modal-content" style="width: 1200px !important;" scrollable>
										<div class="modal-header">
											<h5 class="modal-title">Contrucciones en curso</h5>
											<button type="button" class="close" data-dismiss="modal" aria-label="Close">
												<span aria-hidden="true" @click="showModal_contrucciones = false">&times;</span>
											</button>
										</div>
										<div class="modal-body">
											<div style="margin: 2px 0 0 0;">
												<div class="row" style="margin: 4px; border-radius:4px; background-color: #F6F6F6; ">
													<div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
														<label for="">Orden de contrucción:</label>
													</div>

													<div class="col-md-6 col-md-offset-6" style="padding: 4px">
														<input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo de la cuenta" style="font: sans-serif; ">
													</div>
												</div>
												<table>
													<thead>
														<tr class='titulos'>
															<td width="10%" style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">Orden </td>
															<td width="10%" style="font: 120% sans-serif; ">Fecha </td>
															<td width="80%" style="font: 120% sans-serif; ">Descripción </td>
														</tr>
													</thead>
												</table>
											</div>
											<div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
												<table class='inicio inicio--no-shadow'>
													<tbody>
														<tr v-for="(contruccion,index) in todasContrucciones" v-on:dblclick="seleccionaConstruccion(contruccion)" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
															<td width="9%" style="font: 110% sans-serif; padding-left:10px">{{ contruccion[0] }}</td>
															<td width="10%" style="font: 110% sans-serif; padding-left:10px">{{ contruccion[1] }}</td>
															<td  style="font: 110% sans-serif; padding-left:10px">{{ contruccion[2] }}</td>
														</tr>
													</tbody>
												</table>
											</div>
										</div>
										<div class="modal-footer">
											<button type="button" class="btn btn-secondary" @click="showModal_contrucciones = false">Cerrar</button>
										</div>
									</div>
								</div>
							</div>
						</div>
					</transition>
				</div>

				<div v-show="showModal_montajes" id="showModal_montajes">
					<transition name="modal">
						<div class="modal-mask">
							<div class="modal-wrapper">
								<div class="modal-dialog modal-lg" style="max-width: 1200px !important;" role="document">
									<div class="modal-content" style="width: 1200px !important;" scrollable>
										<div class="modal-header">
											<h5 class="modal-title">Maquinaria, planta y equipo en montaje</h5>
											<button type="button" class="close" data-dismiss="modal" aria-label="Close">
												<span aria-hidden="true" @click="showModal_montajes = false">&times;</span>
											</button>
										</div>
										<div class="modal-body">
											<div style="margin: 2px 0 0 0;">
												<div class="row" style="margin: 4px; border-radius:4px; background-color: #F6F6F6; ">
													<div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
														<label for="">Orden de montaje:</label>
													</div>

													<div class="col-md-6 col-md-offset-6" style="padding: 4px">
														<input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo de la cuenta" style="font: sans-serif; ">
													</div>
												</div>
												<table>
													<thead>
														<tr class='titulos'>
															<td width="10%" style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">Orden </td>
															<td width="10%" style="font: 120% sans-serif; ">Fecha </td>
															<td width="60%" style="font: 120% sans-serif; ">Descripción </td>
															<td width="20%" style="font: 120% sans-serif; ">Supervisor </td>
														</tr>
													</thead>
												</table>
											</div>
											<div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
												<table class='inicio inicio--no-shadow'>
													<tbody>
														<tr v-for="(montaje,index) in todosMontajes" v-on:dblclick="seleccionaMontaje(montaje)" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
															<td width="9%" style="font: 110% sans-serif; padding-left:10px">{{ montaje[0] }}</td>
															<td width="10%" style="font: 110% sans-serif; padding-left:10px">{{ montaje[1] }}</td>
															<td width="61%" style="font: 110% sans-serif; padding-left:10px">{{ montaje[2] }}</td>
															<td  style="font: 110% sans-serif; padding-left:10px">{{ montaje[3] }}</td>
														</tr>
													</tbody>
												</table>
											</div>
										</div>
										<div class="modal-footer">
											<button type="button" class="btn btn-secondary" @click="showModal_montajes = false">Cerrar</button>
										</div>
									</div>
								</div>
							</div>
						</div>
					</transition>
				</div>
			</div>

			<div v-if="tipoMovimiento == '4'">
				<table class="inicio grande">
					<tr>
						<td class="titulos" colspan="10">.: Reversión salida directa</td>
						<td class="cerrar" style="width:4%" onClick="location.href='inve-principal.php'">Cerrar</td>
					</tr>

					<tr>
						<td class="tamano01" style="width: 10%;">Tipo de movimiento: </td>
						<td>
							<select name="tipoMovimiento" id="tipoMovimiento" v-model="tipoMovimiento" class="centrarSelect" style="width: 98%;" v-on:change="buscaConsecutivo">
								<option class="aumentarOption" v-bind:value="2">2 - Salida</option>
								<option class="aumentarOption" v-bind:value="4">4 - Reversión salida</option>
							</select>
						</td>

						<td class="tamano01" style="width: 8%;">Consecutivo:</td>
						<td style="width: 5%;">
							<input type="text" name='consecutivo' id='consecutivo' v-model='consecutivo' style="width: 100%; height: 30px; text-align:center;" readonly>
						</td>

						<td class="tamano01" style="width: 8%;">Fecha:</td>
						<td style="width:10%;">
							<input type="text" name="fechaRev" id="fechaRev" onchange="" value="<?php echo @$_POST['fechaRev'] ?>" maxlength="10" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;width:100%;" onClick="displayCalendarFor('fechaRev');" class="colordobleclik" readonly />
						</td>

						<td class="tamano01">Documento:</td>
						<td>
							<input type="text" v-model="documento" @dblclick="buscaSalidas" class="colordobleclik" readonly>
						</td>

						<td class="tamano01">Valor Total:</td>
						<td>
							<input type="text" v-model="formatonumero(valorDocumento)" style="text-align: center;" readonly>
						</td>
					</tr>
				</table>

				<div class="subpantalla" style='height:56vh; width:100%; overflow-x:hidden; resize: vertical;'>
					<table>        
						<thead>
							<tr style="text-align: center;">
								<th width="6%" class="titulosnew00">Bodega</th>
								<th width="6%" class="titulosnew00">Centro costos</th>
								<th width="10%" class="titulosnew00">Articulo</th>
								<th class="titulosnew00">Nombre articulo</th>
								<th width="10%" class="titulosnew00">Unidad medida</th>
								<th width="10%"class="titulosnew00">Cantidad</th>
								<th width="10%" class="titulosnew00">Valor unitario</th>
								<th width="10%" class="titulosnew00">Valor total</th>
							</tr>
						</thead>

						<tbody>
							<tr v-for="(articulo,index) in listaArticulos" v-bind:class="(index % 2 ? 'saludo1a' : 'saludo2')" style="font: 100% sans-serif;">
								<td style="text-align:center; width:6%;">{{ articulo[0] }}</td>
								<td style="text-align:center; width:6%;">{{ articulo[1] }}</td>
								<td style="text-align:center; width:10%;">{{ articulo[2] }}</td>
								<td style="text-align:center;">{{ articulo[3] }}</td>
								<td style="text-align:center; width:10%;">{{ articulo[4] }}</td>
								<td style="text-align:center; width:10%;">{{ articulo[5] }}</td>
								<td style="text-align:center; width:10%;">{{ formatonumero(articulo[6]) }}</td>
								<td style="text-align:center; width:10%;">{{ formatonumero(articulo[7]) }}</td>
							</tr>
							<tr>
								<td class="titulosnew00" style="text-align:right;" colspan="7">Total: </td>
								<td style="text-align:center;">{{ formatonumero(totalValores) }}</td>
							</tr>
						</tbody>
					</table>
				</div>

				<div v-show="showModalSalidas">
					<transition name="modal">
						<div class="modal-mask">
							<div class="modal-wrapper">
								<div class="modal-container2">
									<table class="inicio ancho">
										<tr>
											<td class="titulos" colspan="2" >Salidas disponibles</td>
											<td class="cerrar" style="width:7%" @click="showModalSalidas = false">Cerrar</td>
										</tr>

										<tr>
											<td class="textonew01" style="text-align:center;">Salida:</td>
											<td>
												<input type="text" v-model="searchSalida" v-on:keyup="filtroSalidas" placeholder="Buscar por consecutivo o descripcion" style="width: 100%;">
											</td>
										</tr>
									</table>
									<table class='tablamv'>
										<thead>
											<tr style="text-align:center;">
												<th class="titulosnew00" style="width: 20%;">Consecutivo documento</th>
												<th class="titulosnew00">Descripción</th>
												<th class="titulosnew00" style="width: 10%;">Fecha</th>
												<th class="titulosnew00" style="width: 20%;">Valor</th>
												<th class="titulosnew00" style="width: 1%;"></th>
											</tr>
										</thead>
										<tbody>
											<tr v-for="(salida,index) in salidas" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" v-on:click="seleccionaSalida(salida)">
												<td style="width:20%; text-align:center;"> {{ salida[0] }} </td>
												<td style="text-align:left;"> {{ salida[2] }} </td>
												<td style="width:10%; text-align:center;"> {{ salida[1] }} </td>
												<td style="width:20%; text-align:center;"> {{ formatonumero(salida[3]) }} </td>
											</tr>
										</tbody>
									</table>
								</div>
							</div>
						</div>
					</transition>
				</div>  
			</div>

		</div>
	</div>


	<script src="Librerias/vue/vue.min.js"></script>
	<script src="Librerias/vue/axios.min.js"></script>
	<script type="module" src="vue/inve-salidaDirecta.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
</body>

</html>