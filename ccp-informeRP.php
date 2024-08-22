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
        <link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        <script>

        </script>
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

				<article class="bg-white">
                    <h2 class="titulos m-0">Reporte RP</h2>
                    <div>
                        <div class="d-flex w-75">
                            <div class="form-control w-25">
                                <label class="form-label">Fecha inicial:</label>
                                <input type="text" name="fecha"  value="<?php echo $_POST['fechaIni']?>" onKeyUp="return tabular(event,this)" id="fechaIni" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaIni');" class="colordobleclik" autocomplete="off" onChange="" readonly>
                            </div>
                            <div class="form-control w-25">
                                <label class="form-label">Fecha final:</label>
                                <input type="text" name="fechaFin" value="<?php echo $_POST['fecha2']?>" onKeyUp="return tabular(event,this)" id="fechaFin" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaFin');" class="colordobleclik" autocomplete="off" onChange="" readonly>
                            </div>
                            <div class="d-flex">
                                <div class="form-control">
                                    <label class="form-label" for="">Filtro:</label>
                                    <div class="d-flex">
                                        <select id="labelSelectName2" v-model="selectFiltro">
                                            <option value="0" selected>Todo</option>
                                            <option value="1">Inversión</option>
                                            <option value="2">Servicio</option>
                                            <option value="3">Funcionamiento</option>
                                        </select>
                                        <button type="button" class="btn btn-primary" v-on:click="traeDatosFormulario">Buscar</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <h2 class="titulos m-0">Detalles informe</h2>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden p-2" >
                        <table class="table fw-normal">
                            <thead>
                                <tr>
                                    <th >Vigencia</th>
                                    <th >RP</th>
                                    <th >Fecha RP</th>
                                    <th >Contrato</th>
                                    <th >CDP</th>
                                    <th >Nit/CC</th>
                                    <th >Tercero</th>
                                    <th >Objeto</th>
                                    <th >Rubro</th>
                                    <th >Cuenta CCPET</th>
                                    <th >producto servicio</th>
                                    <th >fuente</th>
                                    <th >bpim</th>
                                    <th >indicador producto</th>
                                    <th >medio pago</th>
                                    <th >Vigencia gasto</th>
                                    <th >Valor</th>
                                    <!-- <th >Saldo</th> -->
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(det,index) in detalles">
                                    <td >{{ det[0] }}</td>
                                    <td >{{ det[1] }}</td>
                                    <td >{{ det[2] }}</td>
                                    <td >{{ det[3] }}</td>
                                    <td >{{ det[4] }}</td>
                                    <td class="text-nowrap">{{ det[5] }}</td>
                                    <td >{{ det[6] }}</td>
                                    <td >{{ det[7] }}</td>
                                    <td >{{ det[8] }}</td>
                                    <td >{{ det[9] }}</td>
                                    <td >{{ det[10] }}</td>
                                    <td >{{ det[11] }}</td>
                                    <td >{{ det[12] }}</td>
                                    <td >{{ det[13] }}</td>
                                    <td >{{ det[14] }}</td>
                                    <td >{{ det[15] }}</td>
                                    <td > {{ formatonumero(det[16]) }}</td>
                                   <!--  <td > {{ formatonumero(det[12]) }}</td> -->

                                    <input type='hidden' name='vigencia[]' v-model="det[0]">
                                    <input type='hidden' name='consvigencia[]' v-model="det[1]">
                                    <input type='hidden' name='fecha[]' v-model="det[2]">
                                    <input type='hidden' name='contrato[]' v-model="det[3]">
                                    <input type='hidden' name='cdp[]' v-model="det[4]">
                                    <input type='hidden' name='nitcc[]' v-model="det[5]">
                                    <input type='hidden' name='tercero[]' v-model="det[6]">
                                    <input type='hidden' name='objeto[]' v-model="det[7]">
                                    <input type='hidden' name='rubro[]' v-model="det[8]">
                                    <input type='hidden' name='cuenta[]' v-model="det[9]">
                                    <input type='hidden' name='productoServicio[]' v-model="det[10]">
                                    <input type='hidden' name='fuente[]' v-model="det[11]">
                                    <input type='hidden' name='bpim[]' v-model="det[12]">
                                    <input type='hidden' name='indicadorProducto[]' v-model="det[13]">
                                    <input type='hidden' name='medioPago[]' v-model="det[14]">
                                    <input type='hidden' name='vigenciaGasto[]' v-model="det[15]">
                                    <input type='hidden' name='valor[]' v-model="det[16]">
                                    <!-- <input type='hidden' name='saldo[]' v-model="det[12]"> -->
                                </tr>
                            </tbody>
                        </table>
                    </div>

					<div class="loading-container" v-show="loading" >
                        <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
                    </div>
				</article>
			</section>
		</form>

		<script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
		<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
		<script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script src="presupuesto_ccpet/reporteCDP/ccp-informeRP.js?"></script>

	</body>
</html>
