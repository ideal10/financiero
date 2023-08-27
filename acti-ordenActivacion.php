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
								<img src="imagenes/guarda.png" v-on:click="" title="Guardar"  class="mgbt">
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
								<td class="textonew01" style="width:3.5cm;">.: Tipo movimiento:</td>
                            	<td>
                                    <select class="centrarOption" style="width: 25%;" v-model="movimiento">
                                        <option v-bind:value="1">Entrada</option>
                                        <option v-bind:value="3">Reversion entrada</option>
                                    </select>
                                </td>
							</tr>
						</table>
					</div>

                    <div v-if="movimiento == 1">
                        <table class="inicio">
                            <tr>
                                <td class="titulos" colspan="12">.: Gestión de activo</td>
                            </tr>
                            
                            <tr>
                                <td class="textonew01" style="width:3.5cm;">.: Orden:</td>
                                <td>
                                    <input type="text" v-model="codigoOrden" style="text-align: center;" readonly>
                                </td>

                                <td class="textonew01" style="width:3.5cm;">.: Fecha:</td>
                                <td>
                                    <input type="text" name="fechaRegistro"  value="<?php echo $_POST['fechaRegistro']?>" onKeyUp="return tabular(event,this)" id="fechaRegistro" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaRegistro');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                                </td>

                                <td class="textonew01" style="width:3.5cm;">.: Origen:</td>
                                <td style="width: 10%;">
                                    <select v-model="origen" style="width: 99%;">
                                        <option value="">Seleccionar origen</option>
                                        <option v-for="orig in origenes" v-bind:value="orig[0]">
                                            {{ orig[0] }} - {{ orig[1] }}
                                        </option>
                                    </select>
                                </td>

                                <td class="textonew01" style="width:3.5cm;">.: Documento: </td>
                                <td>
                                    <input type="text">
                                </td>

                                <td class="textonew01" style="width:3.5cm;">.: Valor: </td>
                                <td>
                                    <input type="text" v-model="valor" v-on:keyup="formatearNumero">
                                </td>
                            </tr>
                        </table>

                        <div class="tabsmeci" style='height:60vh; width:99.2%;'>
                            <div class="tab">
                                <input type="radio" id="tab-1" name="tabgroup1"  v-model="tabgroup1"  value="1" >
                                <label for="tab-1">Crear activo</label>
                                <div class="content" style="overflow:hidden;">
                                    <table class="inicio">
                                        <tr>
                                            <td class="titulos2" colspan="8">.: Información activo</td>
                                        </tr>

                                        <tr>
                                            <td class="textonew01" style="width:3.5cm;">.: Clase:</td>
                                            <td style="width: 11%;">
                                                <select v-model="clase" style="width: 90%" v-on:change="buscaGrupos(clase)">
                                                    <option value="">Seleccionar clase</option>
                                                    <option v-for="clas in clases" v-bind:value="clas[0]">
                                                        {{ clas[0] }} - {{ clas[1] }}
                                                    </option>
                                                </select>
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Grupo:</td>
                                            <td style="width: 11%;">
                                                <select v-model="grupo" style="width: 90%;" v-on:change="buscarTipos(clase, grupo)">
                                                    <option value="">Seleccionar grupo</option>
                                                    <option v-for="grup in grupos" v-bind:value="grup[0]">
                                                        {{ grup[0] }} - {{ grup[1] }}
                                                    </option>
                                                </select>
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Tipo:</td>
                                            <td style="width: 11%;">
                                                <select v-model="tipo" style="width: 90%;" v-on:change="formarPlaca(clase, grupo, tipo)">
                                                    <option value="">Seleccionar tipo</option>
                                                    <option v-for="tip in tipos" v-bind:value="tip[0]">
                                                        {{ tip[0] }} - {{ tip[1] }}
                                                    </option>
                                                </select>
                                            </td>
                                        </tr>

                                        <tr>
                                            <td class="textonew01" style="width:3.5cm;">.: Prototipo:</td>
                                            <td style="width: 11%;">
                                                <select v-model="prototipo" style="width: 90%;">
                                                    <option value="">Seleccionar prototipo</option>
                                                    <option v-for="proto in prototipos" v-bind:value="proto[0]">
                                                        {{ proto[0] }} - {{ proto[1] }}
                                                    </option>
                                                </select>
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Dependencia:</td>
                                            <td style="width: 11%;">
                                                <select v-model="dependencia" style="width: 90%;">
                                                    <option value="">Seleccionar dependencia</option>
                                                    <option v-for="depen in dependencias" v-bind:value="depen[0]">
                                                        {{ depen[0] }} - {{ depen[1] }}
                                                    </option>
                                                </select>
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Ubicación:</td>
                                            <td style="width: 11%;">
                                                <select v-model="ubicacion" style="width: 90%;">
                                                    <option value="">Seleccionar ubicación</option>
                                                    <option v-for="ubi in ubicaciones" v-bind:value="ubi[0]">
                                                        {{ ubi[0] }} - {{ ubi[1] }}
                                                    </option>
                                                </select>
                                            </td>
                                        </tr>

                                        <tr>
                                            <td class="textonew01" style="width:3.5cm;">.: Centro de costos:</td>
                                            <td style="width: 11%;">
                                                <select v-model="centroCosto" style="width: 90%;">
                                                    <option value="">Seleccionar centro de costos</option>
                                                    <option v-for="cc in centroCostos" v-bind:value="cc[0]">
                                                        {{ cc[0]}} - {{ cc[1] }}
                                                    </option>
                                                </select>
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Disposición de activo:</td>
                                            <td style="width: 11%;">
                                                <select v-model="disposicion" style="width: 90%;">
                                                    <option value="">Seleccionar disposicion</option>
                                                    <option v-for="dispo in disposiciones" v-bind:value="dispo[0]">
                                                        {{ dispo[0] }} - {{ dispo[1] }}
                                                    </option>
                                                </select>
                                            </td>
                                        </tr>

                                        <tr>
                                            <td class="textonew01" style="width:3.5cm;">.: Placa:</td>
                                            <td>
                                                <input type="text" v-model="placa" style="text-align:center;" readonly>
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Nombre activo:</td>
                                            <td colspan="2">
                                                <input type="text" v-model="nombreActivo" style="width: 99%">
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Valor activo:</td>
                                            <td>
                                                <input type="text" v-model="valorActivo">
                                            </td>
                                        </tr>

                                        <tr>
                                            <td class="textonew01" style="width:3.5cm;">.: Referencia:</td>
                                            <td>
                                                <input type="text" v-model="referencia">
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Modelo:</td>
                                            <td>
                                                <input type="text" v-model="modelo">
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Serial:</td>
                                            <td>
                                                <input type="text" v-model="serial">
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Estado:</td>
                                            <td style="width: 11%;">
                                                <select v-model="estadoActivo" style="width: 90%;">
                                                    <option value="">Seleccionar estado</option>
                                                    <option value="bueno">Bueno</option>
                                                    <option value="regular">Regular</option>
                                                    <option value="malo">Malo</option>
                                                </select>
                                            </td>
                                        </tr>

                                        <tr>
                                            <td class="textonew01" style="width:3.5cm;">.: Fecha compra:</td>
                                            <td>
                                                <input type="text" name="fechaCompra"  value="<?php echo $_POST['fechaCompra']?>" onKeyUp="return tabular(event,this)" id="fechaCompra" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaCompra');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Fecha activación:</td>
                                            <td>
                                                <input type="text" name="fechaActivacion"  value="<?php echo $_POST['fechaActivacion']?>" onKeyUp="return tabular(event,this)" id="fechaActivacion" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaActivacion');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Unidad de medida:</td>
                                            <td>
                                                <input type="text">
                                            </td>
                                        </tr>

                                        <tr>
                                            <td class="textonew01" style="width:3.5cm;">.: Depreciación en bloque:</td>
                                            <td>
                                                <input type="text">
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Depreciación individual:</td>
                                            <td>
                                                <input type="text">
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Saldo:</td>
                                            <td>
                                                <input type="text">
                                            </td>
                                        </tr>

                                        <tr>
                                            <td class="textonew01" style="width:3.5cm;">.: Foto:</td>
                                            <td>
                                                <input type="text">
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Ficha tecnica:</td>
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

                            <div class="tab">
                                <input type="radio" id="tab-2" name="tabgroup1"  v-model="tabgroup1"  value="2" >
                                <label for="tab-2">Activos agregados</label>
                                <div class="content" style="overflow:hidden;">
                                    <div class='subpantalla' style='height:54vh; width:100%; margin-top:0px;'>
                                        <table class=''>        
                                            <thead>
                                                <tr>
                                                    <th class="titulosnew00" style="width:6%;">Placa</th>
                                                    <th class="titulosnew00">Nombre</th>
                                                    <th class="titulosnew00" style="width:6%;">Clase</th>
                                                    <th class="titulosnew00" style="width:6%;">Grupo</th>
                                                    <th class="titulosnew00" style="width:6%;">Tipo</th>
                                                    <th class="titulosnew00" style="width:6%;">Prototipo</th>
                                                    <th class="titulosnew00" style="width:6%;">Dependencia</th>
                                                    <th class="titulosnew00" style="width:6%;">Ubicación</th>
                                                    <th class="titulosnew00" style="width:6%;">Valor</th>
                                                    <th class="titulosnew00" style="width:6%;">Referencia</th>
                                                    <th class="titulosnew00" style="width:6%;">Modelo</th>
                                                    <th class="titulosnew00" style="width:6%;">Serial</th>
                                                    <th class="titulosnew00" style="width:6%;">Estado</th>
                                                    <th class="titulosnew00" style="width:6%;">Fecha compra</th>
                                                    <th class="titulosnew00" style="width:6%;">Fecha activación</th>
                                                    <th class="titulosnew00" style="width:6%;">Unidad de medida</th>
                                                    <th class="titulosnew00" style="width:6%;">Depreciación en bloque</th>
                                                    <th class="titulosnew00" style="width:6%;">Depreciación individual</th>
                                                    <th class="titulosnew00" style="width:6%;">Saldo</th>
                                                    <th class="titulosnew00" style="width:6%;">Foto</th>
                                                    <th class="titulosnew00" style="width:6%;">Ficha tecnica</th>
                                                </tr>
                                            </thead>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="movimiento == 3">
                        <table class="inicio">
                            <tr>
                                <td class="titulos" colspan="12">.: Reversar orden de activación</td>
                            </tr>
                            
                            <tr>
                                <td class="textonew01" style="width:3.5cm;">.: Orden de activación:</td>
                                <td>
                                    <input type="text">
                                </td>

                                <td class="textonew01" style="width:3.5cm;">.: Fecha:</td>
                                <td>
                                    <input type="text" name="fechaReversion"  value="<?php echo $_POST['fechaReversion']?>" onKeyUp="return tabular(event,this)" id="fechaReversion" title="DD/MM/YYYY"    onDblClick="displayCalendarFor('fechaReversion');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                                </td>

                                <td class="textonew01" style="width:3.5cm;">.: Descripción: </td>
                                <td>
                                    <input type="text">
                                </td>

                                <td class="textonew01" style="width:3.5cm;">.: Valor: </td>
                                <td>
                                    <input type="text">
                                </td>
                            </tr>
                        </table>

                        <div class='subpantalla' style='height:54vh; width:100%; margin-top:0px;'>
                            <table class=''>        
                                <thead>
                                    <tr>
                                        <th class="titulosnew00" style="width:6%;">Placa</th>
                                        <th class="titulosnew00">Nombre</th>
                                        <th class="titulosnew00" style="width:6%;">Clase</th>
                                        <th class="titulosnew00" style="width:6%;">Grupo</th>
                                        <th class="titulosnew00" style="width:6%;">Tipo</th>
                                        <th class="titulosnew00" style="width:6%;">Prototipo</th>
                                        <th class="titulosnew00" style="width:6%;">Dependencia</th>
                                        <th class="titulosnew00" style="width:6%;">Ubicación</th>
                                        <th class="titulosnew00" style="width:6%;">Valor</th>
                                        <th class="titulosnew00" style="width:6%;">Referencia</th>
                                        <th class="titulosnew00" style="width:6%;">Modelo</th>
                                        <th class="titulosnew00" style="width:6%;">Serial</th>
                                        <th class="titulosnew00" style="width:6%;">Estado</th>
                                        <th class="titulosnew00" style="width:6%;">Fecha compra</th>
                                        <th class="titulosnew00" style="width:6%;">Fecha activación</th>
                                        <th class="titulosnew00" style="width:6%;">Unidad de medida</th>
                                        <th class="titulosnew00" style="width:6%;">Depreciación en bloque</th>
                                        <th class="titulosnew00" style="width:6%;">Depreciación individual</th>
                                        <th class="titulosnew00" style="width:6%;">Saldo</th>
                                        <th class="titulosnew00" style="width:6%;">Foto</th>
                                        <th class="titulosnew00" style="width:6%;">Ficha tecnica</th>
                                    </tr>
                                </thead>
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
		<script src="activos_fijos/ordenActivacion/crear/acti-ordenActivacion.js"></script>
        
	</body>
</html>