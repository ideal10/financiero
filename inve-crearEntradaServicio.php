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
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">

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
				text-align: center !important;
			}

            .tamano01 {
                text-align: center !important;
            }
		</style>
	</head>
	<body>
		<header>
			<table>
				<tr><script>barra_imagenes("inve");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>

		<form name="form2" method="post" action="">
			<section id="myapp" v-cloak >
				<nav>
					<table>
						<tr><?php menu_desplegable("inve");?></tr>
						<tr>
							<td colspan="3" class="cinta">
								<img src="imagenes/add.png" v-on:click="location.href='inve-crearEntradaServicio.php'" class="mgbt1" title="Nuevo">
								<img src="imagenes/guarda.png" v-on:click="guardar" title="Guardar"  class="mgbt">
								<img src="imagenes/busca.png" v-on:click="location.href='inve-buscarEntradaServicio.php'" class="mgbt" title="Buscar">
								<img src="imagenes/nv.png" onClick="mypop=window.open('inve-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
							</td>
						</tr>
					</table>
				</nav>

				<article>
					<div>
						<table class="inicio grande">
							<tr>
								<td class="titulos" colspan="8">.: Movimiento</td>
                            	<td class="cerrar" style="width:4%" onClick="location.href='inve-principal.php'">Cerrar</td>
							</tr>

							<tr>
								<td class="tamano01" style="width: 8%;">Tipo de movimiento:</td>
								<td>
									<select v-model="tipoMovimiento" style="width: 25%;" class="centrarSelect">
										<option value="1" class="aumentarTamaño">101 - Crear entrada</option>
										<option value="3" class="aumentarTamaño">301 - Reversar entrada</option>
									</select>
								</td>
							</tr>
						</table>
					</div>

                    <div class="tabsmeci" style="height:67.5%; width:99.6%" v-if="tipoMovimiento == '1'">
                        <div class="tab" >
                            <input type="radio" id="tab-1" name="tabgroup1"  v-model="tabgroup1"  value="1" >
                            <label for="tab-1">Entrada servicio</label>
                            <div class="content" style="overflow:hidden;">

                                <table class="inicio grande">
                                    <tr>
                                        <td class="titulos" colspan="8">.: Crear Entrada Por Servicio</td>
                                    </tr>

                                    <tr>
                                        <td class="tamano01" style="width: 8%;">Consecutivo entrada servicio:</td>
                                        <td style="width: 10%;">
                                            <input type="text" v-model="consecutivo" style="width: 100%; height: 30px; text-align:center;" readonly>
                                        </td>

                                        <td class="tamano01" style="width: 10%;">Fecha: </td>
                                        <td style="width: 10%;">
                                            <input type="text" name="fecha" id="fecha" onchange="" maxlength="10" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="text-align:center;" autocomplete="off" class="colordobleclik" ondblclick="displayCalendarFor('fecha');">
                                        </td>

                                        <td class="tamano01" style="width: 8%;">Descripción: </td>
                                        <td colspan="5">
                                            <textarea v-model="descripcion" placeholder="Detalle entrada de servicio" style="width: 100%;"></textarea>
                                        </td>
                                    </tr>
                                </table>

                                <table class="inicio grande">
                                    <tr>
                                        <td class="titulos" colspan="6">.: Gestión RP</td>
                                    </tr>

                                    <tr>
                                        <td class="tamano01" style="width: 8%;">RP: </td>
                                        <td style="width: 10%;">
                                            <input type="text" v-model="rp" v-on:dblclick="despliegaModalRP" class="colordobleclik" readonly>
                                        </td>

                                        <td class="tamano01" style="width: 8%;">Descripción: </td>
                                        <td colspan="6">
                                            <textarea v-model="descripcionRP" placeholder="Detalle RP" style="width: 100%;" readonly></textarea>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td class="tamano01" style="width: 8%;">Fecha RP: </td>
                                        <td>
                                            <input type="text" v-model="fechaRP" style="text-align: center;" readonly>
                                        </td>

                                        <td class="tamano01" style="width: 8%;">Valor RP: </td>
                                        <td style="width: 10%;">
                                            <input type="text" v-model="formatonumero(valorRP)" readonly>
                                        </td>

                                        <td class="tamano01" style="width: 8%;">Saldo RP: </td>
                                        <td >
                                            <input type="text" v-model="formatonumero(saldoRP)" readonly>
                                        </td>
                                    </tr>
                                </table>

                                <div class='subpantalla' style='height:41vh; width:99.2%; margin-top:0px; '>
                                    <table class='tablamv'>
                                        <thead>
                                            <tr style="text-align:Center;">
                                                <th class="titulosnew00" style="width:7%;">Vig del gasto</th>
                                                <th class="titulosnew00" style="width:7%;">Sec presupuestal</th>
                                                <th class="titulosnew00" style="width:5%;">Bpim</th>
                                                <th class="titulosnew00" style="width:7%;">Cuenta</th>
                                                <th class="titulosnew00" style="width:7%;">Fuente</th>
                                                <th class="titulosnew00" style="width:7%;">Producto/servicio</th>
                                                <th class="titulosnew00" style="width:7%;">Indicador producto</th>
                                                <th class="titulosnew00" style="width:7%;">Politica pública</th>
                                                <th class="titulosnew00" style="width:5%;">Medio de pago</th>
                                                <th class="titulosnew00" style="width:7%;">Valor</th>
                                                <th class="titulosnew00" style="width:7%;">Saldo</th>
                                                <th class="titulosnew00" style="width:9%;">Destino compra</th>
                                                <th class="titulosnew00">Cuenta debito</th>
                                                <th class="titulosnew00" style="width:9%;">Valor Entrada</th>
                                            </tr>
                                        </thead>
                                        <tbody style="overflow-y: hidden !important;">
                                            <tr v-for="(detalle, index) in detallesRP" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
                                                <td style="width:7%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ detalle[1] }}</td>
                                                <td style="width:7%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ detalle[3] }}</td>
                                                <td style="width:5%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ detalle[4] }}</td>
                                                <td style="width:7%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ detalle[6] }}</td>
                                                <td style="width:7%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ detalle[8] }}</td>
                                                <td style="width:7%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ detalle[10] }}</td>
                                                <td style="width:7%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ detalle[12] }}</td>
                                                <td style="width:7%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ detalle[14] }}</td>
                                                <td style="width:5%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ detalle[15] }}</td>
                                                <td style="width:7%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ formatonumero(detalle[16]) }}</td>
                                                <td style="width:7%; font: 120% sans-serif; padding-left:5px; text-align:center;">{{ formatonumero(detalle[17]) }}</td>
                                                <td style="width:9%; font: 120% sans-serif; padding-left:5px; text-align:center;">
                                                    <input type="text" v-model="destinoCompra[index]" v-on:dblclick="showModalDestinoCompra(index)" style="text-align: center; width: 95%;" class="colordobleclik" readonly>
                                                </td>
                                                <td style="font: 120% sans-serif; padding-left:5px; text-align:center;">
                                                    <input type="text" v-model="cuentaDebito[index]" v-on:dblclick="showCuentaDebito(index, detalle)" style="text-align: center; width: 95%;" class="colordobleclik" readonly>
                                                </td>
                                                <td style="width:9%; font: 120% sans-serif; padding-left:5px; text-align:center;">
                                                    <input type="number" v-model="valorEntrada[index]" v-on:keyup="validaValorMax(index)" style="text-align: center; width: 95%;">
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="tab" >
                            <input type="radio" id="tab-2" name="tabgroup1" v-model="tabgroup1" value="2" >
                            <label for="tab-2">Entrada articulos automatica</label>
                            <div class="content" style="overflow:hidden;">
                                <table class="inicio grande">
                                    <tr>
                                        <td class="titulos" colspan="8">.: Articulos entrada por servicio</td>
                                    </tr>

									<tr>
										<td class="tamano01" style="width: 8%;">Seleccionar archivo:</td>
										<td>
											<input type="file" id="archivoExcel" @change="subirExcel">
										</td>

										<td>
											<em class="botonflechaverde" @click="bajarExcel">Descargar formato</em>
										</td>
									</tr>
                                </table>

                                <div class='subpantalla' style='height:60vh; width:99.2%; margin-top:0px; overflow:hidden'>
                                    <table class='tablamv'>
                                        <thead>
                                            <tr style="text-align:Center;">
                                                <th class="titulosnew00" style="width:15%;">Codigo articulo</th>
                                                <th class="titulosnew00">Nombre Articulo</th>
                                                <th class="titulosnew00" style="width:5%;">Cantidad</th>
                                                <th class="titulosnew00" style="width:15%;">Valor</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(detalle, index) in detalleArticulo" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
												<td style="width:15%; font: 120% sans-serif; padding-left:5px; text-align:center;">
													{{ detalle[0] }}
												</td>

												<td style="font: 120% sans-serif; padding-left:5px; text-align:left;">
													{{ detalle[1] }}
												</td>

												<td style="width:5%; font: 120% sans-serif; padding-left:5px; text-align:right;">
													{{ detalle[2] }}
												</td>

												<td style="width:15%; font: 120% sans-serif; padding-left:5px; text-align:right;">
													{{ formatonumero(detalle[3]) }}
												</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

						<div class="tab" >
                            <input type="radio" id="tab-3" name="tabgroup1" v-model="tabgroup1" value="3" >
                            <label for="tab-3">Entrada articulos manual</label>
                            <div class="content" style="overflow:hidden;">
                                <table class="inicio grande">
                                    <tr>
                                        <td class="titulos" colspan="8">.: Articulos entrada por servicio</td>
                                    </tr>

									<tr>
										<td class="tamano01" style="width:10%">Digite la cantidad de articulos que requiere: </td>
                                        <td style="width: 15%;">
                                            <input type="number" v-model="cantidadArticulos" style="text-align: center;" v-on:change="llenarCantidadArticulos">
                                        </td>
									</tr>
                                </table>

								<div class='subpantalla' style='height:60vh; width:99.2%; margin-top:0px; overflow:hidden'>
                                    <table class='tablamv'>
                                        <thead>
                                            <tr style="text-align:Center;">
                                                <th class="titulosnew00" style="width:15%;">Codigo articulo</th>
                                                <th class="titulosnew00">Nombre Articulo</th>
                                                <th class="titulosnew00" style="width:15%;">Cantidad</th>
                                                <th class="titulosnew00" style="width:15%;">Valor</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(detalle, index) in detalleArticuloManual" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
												<td style="width:15%; font: 120% sans-serif; padding-left:5px; text-align:center;">
													<input type="text" v-model="codigoArticulos[index]" v-on:dblclick="despliegaArticulos(index)" style="text-align: center; width: 95%;" class="colordobleclik">
												</td>

												<td style="font: 120% sans-serif; padding-left:5px; text-align:center;">
													<input type="text" v-model="nombreArticulos[index]" style="text-align: center; width: 95%;">
												</td>

												<td style="width:15%; font: 120% sans-serif; padding-left:5px; text-align:center;">
													<input type="number" v-model="cantidad[index]" v-on:change="validaCantidad(index)" style="text-align: center; width: 95%;">
												</td>

												<td style="width:15%; font: 120% sans-serif; padding-left:5px; text-align:center;">
													<input type="number" v-model="valorArticulos[index]" v-on:change="validaValor(index)" style="text-align: center; width: 95%;">
												</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

					<div v-if="tipoMovimiento == '3'">
						<table class="inicio grande">
							<tr>
								<td class="titulos" colspan="8">.: Reversión de documento</td>
							</tr>

							<tr>
								<td class="tamano01" style="width: 8%;">Consecutivo entrada:</td>
								<td style="width: 10%;">   
									<input type="text" v-model="consecutivoRev" v-on:dblclick="traeFormulariosCreados" class="colordobleclik" readonly>
								</td>

								<td class="tamano01" style="width: 8%;">Fecha: </td>
								<td style="width: 10%;">
									<input type="text" name="fechaRev" id="fechaRev" onchange="" maxlength="10" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="text-align:center;" autocomplete="off" class="colordobleclik" ondblclick="displayCalendarFor('fechaRev');">
								</td>

								<td class="tamano01" style="width: 8%;">Descripcion</td>
								<td>
									<textarea v-model="descripcionRev" placeholder="Motivo de reversión" style="width: 100%;"></textarea>
								</td>
							</tr>

							<tr>
								<td class="tamano01" style="width: 8%;">RP:</td>
								<td style="width: 10%;">   
									<input type="text" v-model="rpRev" style="text-align: center;" readonly>
								</td>

								<td class="tamano01" style="width: 8%;">Valor:</td>
								<td style="width: 10%;">   
									<input type="text" v-model="formatonumero(valorRev)" style="text-align: right;" readonly>
								</td>
							</tr>
						</table>
					</div>

					<div id="cargando" v-if="loading" class="loading">
						<span>Cargando...</span>
					</div>

                    <div v-show="showRP">
						<transition name="modal">
							<div class="modal-mask">
								<div class="modal-wrapper">
									<div class="modal-container">
										<table class="inicio ancho">
											<tr>
												<td class="titulos" colspan="2" >Listado de registros presupuestales</td>
												<td class="cerrar" style="width:7%" @click="showRP = false">Cerrar</td>
											</tr>
											<tr>
												<td class="tamano01" style="width:3cm">RP:</td>
												<td>
													<input type="text" v-model="searchRP.keywordRP" v-on:keyup="searchMonitorRP" class="form-control" placeholder="Buscar numero RP" style="width:100%" />
												</td>
											</tr>
										</table>
										<table class='tablamv'>
											<thead>
												<tr style="text-align:center;">
													<th class="titulosnew02" >Resultados Busqueda</th>
												</tr>
												<tr style="text-align:center;">
													<th class="titulosnew00" style="width:10%;">Código RP</th>
													<th class="titulosnew00" style="width:12%;">Fecha</th>
                                                    <th class="titulosnew00">Detalle</th> 
                                                    <th class="titulosnew00" style="width:15%;">Valor</th> 
                                                    <th class="titulosnew00" style="width:15%;">Saldo Disponible</th> 
												</tr>
											</thead>
											<tbody>
												<tr v-for="(RP,index) in cabeceraRP" v-on:click="seleccionaRP(RP)" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
													<td style="font: 120% sans-serif; padding-left:10px; width:10%; text-align:center;">{{ RP[0] }}</td>
                                                    <td style="font: 120% sans-serif; padding-left:10px; width:12%; text-align:center;">{{ RP[1] }}</td>
													<td style="font: 120% sans-serif; padding-left:10px; text-align:center;">{{ RP[2] }}</td>
                                                    <td style="font: 120% sans-serif; padding-left:10px; width:15%; text-align:center;">{{ formatonumero(RP[3]) }}</td>
                                                    <td style="font: 120% sans-serif; padding-left:10px; width:15%; text-align:center;">{{ formatonumero(RP[4]) }}</td>
												</tr>
											</tbody>
										</table>
									</div>
								</div>
							</div>
						</transition>
					</div>

					<div v-show="showForm">
						<transition name="modal">
							<div class="modal-mask">
								<div class="modal-wrapper">
									<div class="modal-container">
										<table class="inicio ancho">
											<tr>
												<td class="titulos" colspan="2" >Listado de entrada por servicio</td>
												<td class="cerrar" style="width:7%" @click="showForm = false">Cerrar</td>
											</tr>
											<tr>
												<td class="tamano01" style="width:3cm">Entrada por servicio:</td>
												<td>
													<input type="text" v-model="searchCD.keywordCD" v-on:keyup="searchMonitoEntrada" class="form-control" placeholder="Buscar por consecutivo o detalle" style="width:100%" />
												</td>
											</tr>
										</table>
										<table class='tablamv'>
											<thead>
												<tr style="text-align:center;">
													<th class="titulosnew02" >Resultados Busqueda</th>
												</tr>
												<tr style="text-align:center;">
													<th class="titulosnew00" style="width:10%;">Consecutivo</th>
													<th class="titulosnew00" style="width:12%;">Fecha</th>
                                                    <th class="titulosnew00">Detalle</th> 
                                                    <th class="titulosnew00" style="width:15%;">RP</th> 
                                                    <th class="titulosnew00" style="width:15%;">Valor</th> 
												</tr>
											</thead>
											<tbody>
												<tr v-for="(detalle,index) in detallesEntradas" v-on:click="seleccionarEntradaServicio(detalle)" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
													<td style="font: 120% sans-serif; padding-left:10px; width:10%; text-align:center;">{{ detalle[0] }}</td>
                                                    <td style="font: 120% sans-serif; padding-left:10px; width:12%; text-align:center;">{{ detalle[1] }}</td>
													<td style="font: 120% sans-serif; padding-left:10px; text-align:center;">{{ detalle[2] }}</td>
                                                    <td style="font: 120% sans-serif; padding-left:10px; width:15%; text-align:center;">{{ detalle[3] }}</td>
                                                    <td style="font: 120% sans-serif; padding-left:10px; width:15%; text-align:center;">{{ formatonumero(detalle[4]) }}</td>
												</tr>
											</tbody>
										</table>
									</div>
								</div>
							</div>
						</transition>
					</div>

                    <div v-show="showDestinoCompra">
						<transition name="modal">
							<div class="modal-mask">
								<div class="modal-wrapper">
									<div class="modal-container">
										<table class="inicio ancho">
											<tr>
												<td class="titulos" colspan="2" >Destinos de Compra</td>
												<td class="cerrar" style="width:7%" @click="showDestinoCompra = false">Cerrar</td>
											</tr>
											<tr>
												<td class="tamano01" style="width:3cm">Destino Compra:</td>
												<td>
													<input type="text" v-model="searchDC.keywordDC" v-on:keyup="searchMonitorDC" class="form-control" placeholder="Buscar codigo o nombre destino compra" style="width:100%" />
												</td>
											</tr>
										</table>
										<table class='tablamv'>
											<thead>
												<tr style="text-align:center;">
													<th class="titulosnew02" >Resultados Busqueda</th>
												</tr>
												<tr style="text-align:center;">
													<th class="titulosnew00" style="width:10%;">Código</th>
													<th class="titulosnew00">Nombre</th>
												</tr>
											</thead>
											<tbody>
												<tr v-for="(DC,index) in destinosCompra" v-on:click="seleccionaDC(DC)" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
													<td style="font: 120% sans-serif; padding-left:10px; width:10%; text-align:center;">{{ DC[0] }}</td>
                                                    <td style="font: 120% sans-serif; padding-left:10px; text-align:center;">{{ DC[1] }}</td>
												</tr>
											</tbody>
										</table>
									</div>
								</div>
							</div>
						</transition>
					</div>

                    <div v-show="showCuentasDebito">
						<transition name="modal">
							<div class="modal-mask">
								<div class="modal-wrapper">
									<div class="modal-container">
										<table class="inicio ancho">
											<tr>
												<td class="titulos" colspan="2" >Listado de cuentas:</td>
												<td class="cerrar" style="width:7%" @click="showCuentasDebito = false">Cerrar</td>
											</tr>
											<tr>
												<td class="tamano01" style="width:3cm">Cuenta:</td>
												<td>
													<input type="text" v-model="searchDC.keywordDC" v-on:keyup="searchMonitorDC" class="form-control" placeholder="Buscar codigo o nombre destino compra" style="width:100%" />
												</td>
											</tr>
										</table>
										<table class='tablamv'>
											<thead>
												<tr style="text-align:center;">
													<th class="titulosnew02" >Resultados Busqueda</th>
												</tr>
												<tr style="text-align:center;">
													<th class="titulosnew00" style="width:15%;">Cuenta</th>
													<th class="titulosnew00">Nombre</th>
                                                    <th class="titulosnew00" style="width:15%;">Centro de costos</th>
												</tr>
											</thead>
											<tbody>
												<tr v-for="(CD,index) in cuentasDebito" v-on:click="seleccionCD(CD)" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
													<td style="font: 120% sans-serif; padding-left:10px; width:15%; text-align:center;">{{ CD[0] }}</td>
                                                    <td style="font: 120% sans-serif; padding-left:10px; text-align:center;">{{ CD[1] }}</td>
                                                    <td style="font: 120% sans-serif; padding-left:10px; width:15%; text-align:center;">{{ CD[2] }}</td>
												</tr>
											</tbody>
										</table>
									</div>
								</div>
							</div>
						</transition>
					</div>

					<div v-show="showArticulos">
						<transition name="modal">
							<div class="modal-mask">
								<div class="modal-wrapper">
									<div class="modal-container">
										<table class="inicio ancho">
											<tr>
												<td class="titulos" colspan="2" >Articulos</td>
												<td class="cerrar" style="width:7%" @click="showArticulos = false">Cerrar</td>
											</tr>
											<tr>
												<td class="tamano01" style="width:3cm">Articulo:</td>
												<td>
													<input type="text" v-model="searchArt.keywordArt" v-on:keyup="searchMonitoArticulo" class="form-control" placeholder="Buscar por código de articulo" style="width:100%" />
												</td>
											</tr>
										</table>
										<table class='tablamv'>
											<thead>
												<tr style="text-align:center;">
													<th class="titulosnew02" >Resultados Busqueda</th>
												</tr>
												<tr style="text-align:center;">
													<th class="titulosnew00" style="width:15%;">Código</th>
													<th class="titulosnew00">Nombre</th>
                                                    <th class="titulosnew00" style="width:15%;">Codigo unspsc</th> 
												</tr>
											</thead>
											<tbody>
												<tr v-for="(articulo,index) in articulos" v-on:click="seleccionaArticulo(articulo)" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
													<td style="font: 120% sans-serif; padding-left:10px; width:15%; text-align:center;">{{ articulo[0] }}</td>
                                                    <td style="font: 120% sans-serif; padding-left:10px;">{{ articulo[1] }}</td>
													<td style="font: 120% sans-serif; padding-left:10px; width:15%; text-align:center;">{{ articulo[2] }}</td>
												</tr>
											</tbody>
										</table>
									</div>
								</div>
							</div>
						</transition>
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