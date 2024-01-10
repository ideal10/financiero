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
		<title>:: IDEAL 10 - Activos Fijos</title>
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
								<img src="imagenes/add2.png" class="mgbt1" title="Nuevo">
								<img src="imagenes/guardad.png" title="Guardar" class="mgbt1">
								<img src="imagenes/buscad.png" v-on:click="location.href=''" class="mgbt1" title="Buscar">
								<img src="imagenes/nv.png" onClick="mypop=window.open('acti-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
								<img src="imagenes/excel.png" v-on:click="excel" title="Excel" class="mgbt">
							</td>
						</tr>
					</table>
				</nav>

				<article>
                    <div>
                        <table class="inicio">
                            <tr>
                                <td class="titulos" colspan="12">.: Reporte de activos</td>
								<td class="cerrar" style="width:4%" onClick="location.href='acti-principal.php'">Cerrar</td>
                            </tr>

                            <tr>
                                <td>Clase:</td>
                                <td style="width: 10%;">
                                    <select v-model="clase" style="width:98%;" v-on:change="buscarGrupo">
                                        <option value="">Todas</option>
                                        <option v-for="clas in clases" v-bind:value="clas[0]">
                                            {{ clas[0] }} - {{ clas[1] }}
                                        </option>
                                    </select>
                                </td>
                                
                                <td>Grupo:</td>
                                <td style="width: 10%;">
                                    <select v-model="grupo" style="width:98%;" v-on:change="buscarTipo">
                                        <option value="">Todos</option>
                                        <option v-for="grup in grupos" v-bind:value="grup[0]">
                                            {{ grup[0] }} - {{ grup[1] }}
                                        </option>
                                    </select>
                                </td>

                                <td>Tipo:</td>
                                <td style="width: 10%;">
                                    <select v-model="tipo" style="width:98%;">
                                        <option value="">Todos</option>
                                        <option v-for="tip in tipos" v-bind:value="tip[0]">
                                            {{ tip[0] }} - {{ tip[1] }}
                                        </option>
                                    </select>
                                </td>

                                <td>Placa inicial: </td>
								<td style="width: 10%;">
									<input type="text" v-model="placaInicial">
								</td>

								<td>Placa final: </td>
								<td>
									<input type="text" v-model="placaFinal">
								</td>
                            </tr>

                            <tr>
                                <td >Fecha Inicial:</td>
                                <td>
                                    <input type="text" name="fechaIni"  value="<?php echo $_POST['fechaIni']?>" onKeyUp="return tabular(event,this)" id="fechaIni" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaIni');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                                </td>

                                <td >Fecha Final:</td>
                                <td>
                                    <input type="text" name="fechaFin" value="<?php echo $_POST['fechaFin']?>" onKeyUp="return tabular(event,this)" id="fechaFin" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaFin');" class="colordobleclik" autocomplete="off" onChange="" readonly>
                                </td>

                                <td>
									<button type="button" class="botonflechaverde" v-on:click="buscarActivos">Generar reporte</button>
								</td>
                            </tr>
                        </table>

						<div class='subpantalla' style='height:64vh; width:99.2%; margin-top:0px; resize: vertical;'>
                            <table class=''>
                                <thead>
                                    <tr>
										<th class="titulosnew00" style="width:6%;">Placa</th>
										<th class="titulosnew00">Nombre</th>
										<th class="titulosnew00" style="width:6%;">Fecha creación</th>
										<th class="titulosnew00" style="width:6%;">Fecha compra</th>
										<th class="titulosnew00" style="width:6%;">Fecha <br> activación</th>
										<th class="titulosnew00" style="width:10%;">Clase</th>
										<th class="titulosnew00" style="width:10%;">Grupo</th>
										<th class="titulosnew00" style="width:10%;">Tipo</th>
										<th class="titulosnew00" style="width:10%;">Dependendencia</th>
										<th class="titulosnew00" style="width:10%;">Ubicación</th>
										<th class="titulosnew00" style="width:10%;">Responsable</th>
										<th class="titulosnew00" style="width:7%;">Valor activo</th>
										<th class="titulosnew00" style="width:7%;">Valor activo Modulo</th>
										<th class="titulosnew00" style="width:7%;">Valor depreciado</th>
										<th class="titulosnew00" style="width:7%;">Valor correción</th>
										<th class="titulosnew00" style="width:7%;">Valor por <br> depreciar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(activo,index) in activos" v-bind:class="(activo[0] == '' ? 'saludo2a' : 'saludo1a')" style="font: 100% sans-serif;" v-on:dblclick="fichaTecnica(activo)">
										<td style="width:6%; text-align:left;">{{ activo[0] }}</td>
										<td style="text-align:left;">{{ activo[1] }}</td>
										<td style="width:6%; text-align:center;">{{ activo[2] }}</td>
										<td style="width:6%; text-align:center;">{{ activo[3] }}</td>
										<td style="width:6%; text-align:center;">{{ activo[4] }}</td>
										<td style="width:10%; text-align:left;">{{ activo[5] }}</td>
										<td style="width:10%; text-align:left;">{{ activo[6] }}</td>
										<td style="width:10%; text-align:left;">{{ activo[7] }}</td>
										<td style="width:10%; text-align:left;">{{ activo[13] }}</td>
										<td style="width:10%; text-align:left;">{{ activo[14] }}</td>
										<td style="width:10%; text-align:left;">{{ activo[15] }}</td>
										<td style="width:7%; text-align:right;" v-bind:class="(activo[8] != activo[9] ? 'contenidonew04' : '')">{{formatonumero(activo[8])}}</td>
										<td style="width:7%; text-align:right;" v-bind:class="(activo[9] != activo[8] ? 'contenidonew04' : '')">{{formatonumero(activo[9])}}</td>
										<td style="width:7%; text-align:right;">{{formatonumero(activo[10])}}</td>
										<td style="width:7%; text-align:right;">{{formatonumero(activo[11])}}</td>
										<td style="width:7%; text-align:right;">{{formatonumero(activo[12])}}</td>

										<input type='hidden' name='placa[]' v-model="activo[0]">
										<input type='hidden' name='nombre[]' v-model="activo[1]">
										<input type='hidden' name='fechaCreacion[]' v-model="activo[2]">
										<input type='hidden' name='fechaCompra[]' v-model="activo[3]">
										<input type='hidden' name='fechaActivacion[]' v-model="activo[4]">
										<input type='hidden' name='clase[]' v-model="activo[5]">
										<input type='hidden' name='grupo[]' v-model="activo[6]">
										<input type='hidden' name='tipo[]' v-model="activo[7]">
										<input type='hidden' name='dependencia[]' v-model="activo[13]">
										<input type='hidden' name='ubicacion[]' v-model="activo[14]">
										<input type='hidden' name='responsable[]' v-model="activo[15]">
										<input type='hidden' name='valorActivo[]' v-model="activo[8]">
										<input type='hidden' name='valorActivoModulo[]' v-model="activo[9]">
										<input type='hidden' name='valorDepreciado[]' v-model="activo[10]">
										<input type='hidden' name='valorCorrecion[]' v-model="activo[11]">
										<input type='hidden' name='ValorXDepreciar[]' v-model="activo[12]">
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
		<script src="activos_fijos/reporte_activos/acti-reporteActivosFijos.js"></script>
        
	</body>
</html>