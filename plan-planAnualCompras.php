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
		<title>:: IDEAL 10 - Planeación</title>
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
            [v-cloak]{
                display : none;
            }
        </style>
	</head>
	<body>
		<header>
			<table>
				<tr><script>barra_imagenes("plan");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>

		<form name="form2" method="post" action="">
			<section id="myapp" v-cloak>
				<nav>
					<table>
						<tr><?php menu_desplegable("plan");?></tr>
						<tr>
							<td colspan="3" class="cinta">
								<img src="imagenes/add.png" v-on:click="location.href='plan-planAnualCompras'" class="mgbt" title="Nuevo">
								<img src="imagenes/guarda.png" @click="guardar" title="Guardar"  class="mgbt">
								<img src="imagenes/busca.png" v-on:click="location.href='contra-plancomprasbuscar'" class="mgbt" title="Buscar">
								<img src="imagenes/nv.png" onClick="mypop=window.open('plan-principal','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
							</td>
						</tr>
					</table>
				</nav>

				<article>
                    <div>
                        <table class="inicio">
                            <tr>
                                <td class="titulos" colspan="8">.: Datos de plan de adquisición</td>
                            </tr>
                            
                            <tr>
                                <td class="textonew01" style="width:10%;">.: Fecha registro:</td>
                                <td style="width: 11%;">
                                    <input type="text" name="fechaReg"  value="<?php echo $_POST['fechaReg']?>" onKeyUp="return tabular(event,this)" id="fechaReg" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaReg');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                                </td>

                                <td class="textonew01" style="width:10%;">.: Fecha estimida inicio:</td>
                                <td style="width: 11%;">
                                    <input type="text" name="fechaIni"  value="<?php echo $_POST['fechaIni']?>" onKeyUp="return tabular(event,this)" id="fechaIni" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaIni');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                                </td>

                                <td class="textonew01" style="width:10%;">.: Duración contrato  (días / meses):</td>
                                <td style="width: 11%;">
                                    <input type="number" v-model="dias" style="text-align:center; width: 45%;">
                                    <input type="number" v-model="meses" style="text-align:center; width: 45%;">
                                </td>

                                <td class="textonew01" style="width:10%;">.: Modalidad selección:</td>
                                <td style="width: 11%;">
                                    <select v-model="modalidad" style="width: 100%;">
                                        <option value="">Seleccionar modalidad</option>
                                        <option v-for="moda in modalidades" v-bind:value="moda[0]">
                                            {{ moda[0] }} - {{ moda[1] }}
                                        </option>
                                    </select>
                                </td>
                            </tr>

                            <tr>
                                <td class="textonew01" style="width:10%;">.: Descripción:</td>
                                <td colspan="7">
                                    <textarea v-model="descripcion" style="width: 100%;"></textarea>
                                </td>
                            </tr>

                            <tr>
                                <td class="textonew01" style="width:10%;">.: Valor estimado:</td>
                                <td style="width: 11%; text-align:center;">
                                    <input type="number" v-model="valorEstimado" style="width: 99%; text-align:center;">
                                    {{ formatonumero(valorEstimado) }}
                                </td>

                                <td class="textonew01" style="width:10%;">.: Valor estimado <br> vigencia actual:</td>
                                <td style="width: 11%; text-align:center;">
                                    <input type="number" v-model="valorEstimadoVigActual" style="width: 99%; text-align:center;">
                                    {{ formatonumero(valorEstimadoVigActual) }}
                                </td>

                                <td class="textonew01" style="width:10%;">.: Requiere vigencias futuras:</td>
                                <td style="width: 11%;">
                                    <select v-model="requiereVigFuturas">
                                        <option value="">Seleccionar vigencia</option>
                                        <option value="S">Si</option>
                                        <option value="N">No</option>
                                    </select>
                                </td>

                                <td class="textonew01" style="width:10%;">.: Estado vigencias futuras:</td>
                                <td>
                                    <select v-model="estadoVigFuturas">
                                        <option value="">Seleccionar vigencias futuras</option>
                                        <option value="1">N/A</option>
                                        <option value="2">No solicitadas</option>
                                        <option value="3">Si solicitadas</option>
                                    </select>
                                </td>
                            </tr>

                            <tr>
                                <td class="textonew01" style="width:10%;">.: Contacto responsable:</td>
                                <td colspan="3">
                                    <input type="text" v-model="contactoResposable" style="width: 95%;">
                                </td>

                                <td class="textonew01" style="width:10%;">.: Cargo responsable:</td>
                                <td colspan="3">
                                    <input type="text" v-model="cargoResponsable" style="width: 95%;">
                                </td>
                            </tr>
                        </table>

                        <table class="inicio">
                            <tr>
                                <td class="titulos2" colspan="15">.: Agregar productos</td>
                            </tr>

                            <tr>
                                <td class="textonew01" style="width:10%;">.: Producto:</td>
                                <td style="width: 11%;">
                                    <input type="text" v-model="product" @dblclick="despliegaModalProduct" v-on:keyup.enter="searchCodProduct" v-on:change="searchCodProduct" class="colordobleclik" autocomplete="off">
                                </td>
                                <td colspan="2">
                                    <textarea v-model="productName" style="width: 99%;" readonly></textarea>
                                    <!-- <input type="text" v-model="productName" style="width: 99%;" readonly> -->
                                </td>

                                <!-- Clasificador de bienes transportables -->
                                <div v-show="showBienes">
                                    <td class="textonew01" v-show="showBienes" style="width:10%;">.: Clasificador bienes transportables:</td>
                                    <td style="width: 11%;">
                                        <input type="text" v-model="cpcBien" v-show="showBienes" @dblclick="despliegaModalBienes" v-on:keyup.enter="searchCodBienes" v-on:change="searchCodBienes" class="colordobleclik" autocomplete="off">
                                    </td>
                                    <td colspan="2">
                                        <textarea v-model="cpcBienName" v-show="showBienes" style="width: 99%;" readonly></textarea>
                                    </td>
                                </div>

                                <!-- Clasificador de servicios para entidad -->
                                <div v-show="showServicios">
                                    <td class="textonew01" v-show="showServicios" style="width:10%;">.: Clasificador servicios:</td>
                                    <td style="width: 11%;">
                                        <input type="text" v-model="cpcServicio" @dblclick="despliegaModalServicios" v-show="showServicios" v-on:keyup.enter="searchCodServicios" v-on:change="searchCodServicios" class="colordobleclik" autocomplete="off">
                                    </td>
                                    <td colspan="2">
                                        <textarea v-model="cpcServicioName" v-show="showServicios" style="width: 99%;" readonly></textarea>
                                    </td>
                                </div>

                                <td>
                                    <input type="button" class="btn btn-primary" @click="agregarProductos" value="Agregar producto">
                                </td>
                            </tr>
                        </table>

                        <div class='subpantalla' style='height:20vh; width:100%; margin-top:0px;  overflow-x:hidden'>
                            <table class='inicio'>        
                                <tbody>
                                    <tr>
                                        <th class="titulosnew00" style="width: 20%;">Código Producto</th>
                                        <th class="titulosnew00">Nombre</th>
                                        <th class="titulosnew00" style="width: 20%;">CPC</th>
                                        <th class="titulosnew00" style="width: 20%;">CPC Nombre</th>
                                        <th class="titulosnew00" style="width: 10%;">Eliminar</th>
                                    </tr>

                                    <tr v-for="(products,index) in groupProducts" v-bind:class="(index % 2 ? 'saludo1a' : 'saludo2')">
                                        <td style="text-align: center;">{{ products[0] }}</td>
                                        <td>{{ products[1] }}</td>
                                        <td style="text-align: center;">{{ products[2] }}</td>
                                        <td>{{ products[3] }}</td>
                                        <td style="text-align:center;"><img src="imagenes/eliminar.png" width="40px" height="40px" @click="eliminarProducto(products)"></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <table class="inicio">
                            <tr>
                                <td class="titulos2" colspan="15">.: Agregar fuentes</td>
                            </tr>

                            <tr>
                                <td class="textonew01" style="width:10%;">.: Fuente:</td>
                                <td style="width: 11%;">
                                    <input type="text" v-model="fuente" @dblclick="despliegaFuentes" v-on:keyup.enter="searchCodFuente" v-on:change="searchCodFuente" class="colordobleclik" autocomplete="off">
                                </td>
                                <td colspan="2">
                                    <textarea v-model="fuenteName" style="width: 99%;" readonly></textarea>
                                </td>

                                <td>
                                    <input type="button" class="btn btn-primary" @click="agregarFuente" value="Agregar fuente">
                                </td>
                            </tr>
                        </table>
 
                        <div class='subpantalla' style='height:15vh; width:100%; margin-top:0px; overflow-x:hidden'>
                            <table class=''>        
                                <thead>
                                    <tr>
                                        <th class="titulosnew00" style="width: 20%;">Código fuente</th>
                                        <th class="titulosnew00">Nombre</th>
                                        <th class="titulosnew00" style="width: 10%;">Eliminar</th>
                                    </tr>

                                    <tr v-for="(fuente,index) in groupFuentes" v-bind:class="(index % 2 ? 'saludo1a' : 'saludo2')">
                                        <td style="text-align: center;">{{ fuente[0] }}</td>
                                        <td>{{ fuente[1] }}</td>
                                        <td style="text-align:center;"><img src="imagenes/eliminar.png" width="40px" height="40px" @click="eliminarFuente(fuente)"></td>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>

                    <div v-show="showProductos">
						<transition name="modal">
							<div class="modal-mask">
								<div class="modal-wrapper">
									<div class="modal-container">
										<table class="inicio ancho">
											<tr>
												<td class="titulos" colspan="2" >Listado de productos UNSPSC</td>
												<td class="cerrar" style="width:7%" @click="showProductos = false">Cerrar</td>
											</tr>
                                            <tr>
                                                <td>
                                                    <input type="text" v-model="searchProducto" v-on:keyup.enter="filtroProduct" placeholder="Buscar por código o nombre" style="width: 100%;">
                                                </td>
                                                <td>
                                                    <input type="button" class="btn btn-primary" value="Buscar" @click="filtroProduct">
                                                </td>
                                            </tr>
										</table>
										<table class='tablamv'>
											<thead>
												<tr style="text-align:center;">
													<th class="titulosnew00" style="width: 20%;">Código UNSPSC</th>
													<th class="titulosnew00">Nombre</th>
                                                    <th style="width: 1%;"></th>
												</tr>
											</thead>
											<tbody>
                                            <tr v-if="productos == 0">
                                                <td colspan="7">
                                                    <div style="text-align: center; color:#222; font-size:large" class="h4 text-primary text-center">
                                                        Utilice el filtro para buscar productos.
                                                    </div>
                                                </td>
                                            </tr>
												<tr v-for="(product,index) in productos" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" v-on:click="selecProduct(product)">
													<td style="width:20%; text-align:center;"> {{ product[0] }} </td>
													<td style="text-align:left;"> {{ product[1] }} </td>
												</tr>
											</tbody>
										</table>
									</div>
								</div>
							</div>
						</transition>
					</div> 

                    <div v-show="showCpcBienes">
						<transition name="modal">
							<div class="modal-mask">
								<div class="modal-wrapper">
									<div class="modal-container">
										<table class="inicio ancho">
											<tr>
												<td class="titulos" colspan="2" >Clasificadores presupuestas bienes transportables del 0 - 4</td>
												<td class="cerrar" style="width:7%" @click="showCpcBienes = false">Cerrar</td>
											</tr>
                                            <tr>
                                                <td>
                                                    <input type="text" v-model="searchBienes" v-on:keyup="filtraBienesCpc" placeholder="Buscar por código o nombre" style="width: 100%;">
                                                </td>
                                            </tr>
										</table>
										<table class='tablamv'>
											<thead>
												<tr style="text-align:center;">
													<th class="titulosnew00" style="width: 20%;">Código</th>
													<th class="titulosnew00">Nombre</th>
                                                    <th style="width: 1%;"></th>
												</tr>
											</thead>
											<tbody>
												<tr v-for="(bienes,index) in clasificadoresBienes" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" v-on:click="selecCpcBien(bienes)">
													<td style="width:20%; text-align:center;"> {{ bienes[0] }} </td>
													<td style="text-align:left;"> {{ bienes[1] }} </td>
												</tr>
											</tbody>
										</table>
									</div>
								</div>
							</div>
						</transition>
					</div> 

                    <div v-show="showCpcServicios">
						<transition name="modal">
							<div class="modal-mask">
								<div class="modal-wrapper">
									<div class="modal-container">
										<table class="inicio ancho">
											<tr>
												<td class="titulos" colspan="2" >Clasificadores presupuestas de servicios del 5 - 9</td>
												<td class="cerrar" style="width:7%" @click="showCpcServicios = false">Cerrar</td>
											</tr>
                                            <tr>
                                                <td>
                                                    <input type="text" v-model="searchServicios" v-on:keyup="filtraServiciosCpc" placeholder="Buscar por código o nombre" style="width: 100%;">
                                                </td>
                                            </tr>
										</table>
										<table class='tablamv'>
											<thead>
												<tr style="text-align:center;">
													<th class="titulosnew00" style="width: 20%;">Código</th>
													<th class="titulosnew00">Nombre</th>
                                                    <th style="width: 1%;"></th>
												</tr>
											</thead>
											<tbody>
												<tr v-for="(servicios,index) in clasificadoresServicios" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" v-on:click="selecCpcServicio(servicios)">
													<td style="width:20%; text-align:center;"> {{ servicios[0] }} </td>
													<td style="text-align:left;"> {{ servicios[1] }} </td>
												</tr>
											</tbody>
										</table>
									</div>
								</div>
							</div>
						</transition>
					</div> 

                    <div v-show="showFuentes">
						<transition name="modal">
							<div class="modal-mask">
								<div class="modal-wrapper">
									<div class="modal-container">
										<table class="inicio ancho">
											<tr>
												<td class="titulos" colspan="2" >Fuentes CCPET</td>
												<td class="cerrar" style="width:7%" @click="showFuentes = false">Cerrar</td>
											</tr>
                                            <tr>
                                                <td>
                                                    <input type="text" v-model="searchFuente" v-on:keyup="filtraFuentes" placeholder="Buscar por código o nombre" style="width: 100%;">
                                                </td>
                                            </tr>
										</table>
										<table class='tablamv'>
											<thead>
												<tr style="text-align:center;">
													<th class="titulosnew00" style="width: 20%;">Código</th>
													<th class="titulosnew00">Nombre</th>
                                                    <th style="width: 1%;"></th>
												</tr>
											</thead>
											<tbody>
												<tr v-for="(fuente,index) in fuentes" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" v-on:click="selecFuente(fuente)">
													<td style="width:20%; text-align:center;"> {{ fuente[0] }} </td>
													<td style="text-align:left;"> {{ fuente[1] }} </td>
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
		<script type="module" src="planeacion/planCompras/crear/plan-planAnualCompras.js"></script>
        
	</body>
</html>