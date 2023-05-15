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
								<img src="imagenes/add2.png" v-on:click="location.href=''" class="mgbt1" title="Nuevo">
								<img src="imagenes/guardad.png" title="Guardar" v-on:click="" class="mgbt1">
								<img src="imagenes/buscad.png" v-on:click="location.href=''" class="mgbt1" title="Buscar">
								<img src="imagenes/nv.png" onClick="mypop=window.open('ccp-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
								<img src="imagenes/iratras.png" v-on:click="location.href='ccp-ejecucionpresupuestal.php'" alt="Retroceder" class="mgbt">
								<img src="imagenes/excel.png" title="Excel" class="mgbt" v-on:click="excel">
							</td>
						</tr>
					</table>
				</nav>

				<article>
                    <div>
                        <table class="inicio">
                            <tr>
                                <td class="titulos" colspan="12">.: Ejecución presupuestal de ingresos</td>
                            	<td class="cerrar" style="width:4%" onClick="location.href='ccp-principal.php'">Cerrar</td>
                            </tr>

                            <tr>
                                <td>Sección presupuestal:</td>
                                <td style="width: 10%;">
                                    <select v-model="secPresu">
                                        <option value="">Todas</option>
                                        <option v-for="sec in seccionPresupuestal" v-bind:value="sec[0]">
                                            {{ sec[0] }} - {{ sec[1] }}
                                        </option>
                                    </select>
                                </td>

                                <td>Medio de pago:</td>
                                <td style="width: 10%;">
                                    <select v-model="medioPago" style="width:98%;">
                                        <option value="">Todos</option>
                                        <option value="CSF">CSF</option>
                                        <option value="SSF">SSF</option>
                                    </select>
                                </td>

                                <td>Vig del gasto:</td>
                                <td style="width: 10%;">
                                    <select v-model="vigGasto">
                                        <option value="">Todas</option>
                                        <option v-for="vg in vigenciaGasto" v-bind:value="vg[0]">
                                            {{ vg[0 ]}} - {{ vg[1] }}
                                        </option>
                                    </select>
                                </td>

								<td>Cuenta inicial: </td>
								<td style="width:10%;">
									<input type="text" v-model="cuentaIni" v-on:dblclick="despliegaModalCuenta('1')" class="colordobleclik" readonly>
								</td>

								<td>Cuenta final: </td>
								<td style="width:10%;">
									<input type="text" v-model="cuentaFin" v-on:dblclick="despliegaModalCuenta('2')" class="colordobleclik">
								</td>
                            </tr>

                            <tr>
                                <td style="width:3cm;">Fecha Inicial:</td>
                                <td style="width:10%;">
                                    <input type="text" name="fechaIni"  value="<?php echo $_POST['fechaIni']?>" onKeyUp="return tabular(event,this)" id="fechaIni" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaIni');" class="colordobleclik" autocomplete="off" onChange="" readonly>
                                </td>

                                <td style="width:3cm;">Fecha Final:</td>
                                <td style="width:10%;">
                                    <input type="text" name="fechaFin" value="<?php echo $_POST['fechaFin']?>" onKeyUp="return tabular(event,this)" id="fechaFin" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaFin');" class="colordobleclik" autocomplete="off" onChange="" readonly>
                                </td>
								<td>
                            		<button type="button" class="botonflechaverde" v-on:click="traeDatosFormulario">Generar</button>
                        		</td>
                            </tr>
                        </table>

						<div class='subpantalla' style='height:60vh; width:99.2%; margin-top:0px; overflow:hidden; resize: vertical;'>
                            <table class='tablamv'>
                                <thead>
                                    <tr style="text-align:Center;">
										<th class="titulosnew00" style="width:3%;">Vig. gasto</th>
										<th class="titulosnew00" style="width:3%;">Sec. Presupuestal</th>
                                        <th class="titulosnew00" style="width:5%;">Codigo</th>
                                        <th class="titulosnew00">Nombre</th>
										<th class="titulosnew00" style="width:5%;">Fuente</th>
										<th class="titulosnew00" style="width:8%;">Nombre Fuente</th>
										<th class="titulosnew00" style="width:3%;">Medio Pago</th>
										<th class="titulosnew00" style="width:3%;">CPC</th>
                                        <th class="titulosnew00" style="width:6%;">Presupuesto Inicial</th>
                                        <th class="titulosnew00" style="width:6%;">Adición</th>
                                        <th class="titulosnew00" style="width:6%;">Reducción</th>
										<th class="titulosnew00" style="width:6%;">Definitivo</th>
										<th class="titulosnew00" style="width:6%;">Superavit fiscal</th>
										<th class="titulosnew00" style="width:6%;">Recaudos anteriores</th>
										<th class="titulosnew00" style="width:6%;">Recaudos de consulta</th>
										<th class="titulosnew00" style="width:6%;">Total recaudos</th>
										<th class="titulosnew00" style="width:6%;">Saldo por recaudar</th>
                                        <th class="titulosnew00" style="width:6%;">En ejecucción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(det,index) in detalles" v-bind:class="det[0] === 'A' ? 'saludo2a' : 'saludo1a'" v-on:dblclick="auxiliarDetalle(det)">
										<td style="width:3%; text-align:center; ">{{ det[1] }}</td>
										<td style="width:3%; text-align:center;">{{ det[2] }}</td>
										<td style="width:5%; text-align:left;">{{ det[3] }}</td>
										<td style="text-align:left;">{{ det[4] }}</td>
										<td style="width:5%; text-align:left;">{{ det[5] }}</td>
										<td style="width:8%; text-align:left;">{{ det[18] }}</td>
										<td style="width:3%; text-align:left;">{{ det[6] }}</td>
										<td style="width:3%; text-align:left;">{{ det[7] }}</td>
										<td style="width:6%; text-align:right;">{{ formatonumero(det[8]) }}</td>
										<td style="width:6%; text-align:right;">{{ formatonumero(det[9]) }}</td>
										<td style="width:6%; text-align:right;">{{ formatonumero(det[10]) }}</td>
										<td style="width:6%; text-align:right;">{{ formatonumero(det[11]) }}</td>
										<td style="width:6%; text-align:right;">{{ formatonumero(det[12]) }}</td>
										<td style="width:6%; text-align:right;">{{ formatonumero(det[13]) }}</td>
										<td style="width:6%; text-align:right;">{{ formatonumero(det[14]) }}</td>
										<td style="width:6%; text-align:right;">{{ formatonumero(det[15]) }}</td>
										<td style="width:6%; text-align:right;">{{ formatonumero(det[16]) }}</td>
										<td style="width:6%; text-align:right;">{{ det[17] }}</td>

										<input type='hidden' name='tipo[]' v-model="det[0]">
										<input type='hidden' name='vigGasto[]' v-model="det[1]">
										<input type='hidden' name='secPresupuestal[]' v-model="det[2]">
										<input type='hidden' name='codigoCuenta[]' v-model="det[3]">
										<input type='hidden' name='nombreCuenta[]' v-model="det[4]">
										<input type='hidden' name='fuente[]' v-model="det[5]">
										<input type='hidden' name='nombreFuente[]' v-model="det[18]">
										<input type='hidden' name='medioPago[]' v-model="det[6]">
										<input type='hidden' name='cpc[]' v-model="det[7]">
										<input type='hidden' name='presuIni[]' v-model="det[8]">
										<input type='hidden' name='adicion[]' v-model="det[9]">
										<input type='hidden' name='reduccion[]' v-model="det[10]">
										<input type='hidden' name='definitivo[]' v-model="det[11]">
										<input type='hidden' name='superavit[]' v-model="det[12]">
										<input type='hidden' name='reservas[]' v-model="det[13]">
										<input type='hidden' name='recaudoConsulta[]' v-model="det[14]">
										<input type='hidden' name='totalRecaudos[]' v-model="det[15]">
										<input type='hidden' name='saldoRecaudar[]' v-model="det[16]">
										<input type='hidden' name='enEjecucion[]' v-model="det[17]">

                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

					<div v-show="showCuentas">
						<transition name="modal">
							<div class="modal-mask">
								<div class="modal-wrapper">
									<div class="modal-container">
										<table class="inicio ancho">
											<tr>
												<td class="titulos" colspan="2" >Cuentas de ingresos presupuestal</td>
												<td class="cerrar" style="width:7%" @click="showCuentas = false">Cerrar</td>
											</tr>
											<tr>
												<td class="tamano01" style="width:3cm">Cuenta:</td>
												<td>
													<input type="text" v-model="searchCuenta.keywordCuenta" v-on:keyup="searchMonitorCuenta" placeholder="Buscar por nombre o código de cuenta de ingresos" style="width:100%" />
												</td>
											</tr>
										</table>
										<table class='tablamv'>
											<thead>
												<tr style="text-align:center;">
													<th class="titulosnew02">Resultados Busqueda</th>
												</tr>
												<tr style="text-align:center;">
													<th class="titulosnew00" style="width: 20%;">Código cuenta</th>
													<th class="titulosnew00">Nombre</th>
													<th class="titulosnew00" style="width: 10%;">Tipo</th>
												</tr>
											</thead>
											<tbody>
												<tr v-for="(cuenta,index) in cuentas" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" v-on:click="seleccionaCuenta(cuenta[0])">
													<td style="width:20%; text-align:left;"> {{ cuenta[0] }} </td>
													<td style="text-align:left;"> {{ cuenta[1] }} </td>
													<td style="width:10%; text-align:center;"> {{ cuenta[2] }} </td>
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
		<script src="presupuesto_ccpet/ejecucionIngresos/ccp-ejecuPresuIngresos.js?"></script>
        
	</body>
</html>