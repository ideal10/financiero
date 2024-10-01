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
		<title>:: IDEAL 10 - Activos fijos</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
        <script type="text/javascript" src="css/programas.js"></script>
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        <!-- <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" integrity="sha384-9aIt2nRpC12Uk9gS9baDl411NQApFmC26EwAOH8WgZl5MYYxFfc+NcPb1dKGj7Sk" crossorigin="anonymous">

        <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
        <script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script> -->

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
            .checkbox-wrapper-31:hover .check {
                stroke-dashoffset: 0;
            }
        
            .checkbox-wrapper-31 {
                position: relative;
                display: inline-block;
                width: 40px;
                height: 40px;
            }
            .checkbox-wrapper-31 .background {
                fill: #ccc;
                transition: ease all 0.6s;
                -webkit-transition: ease all 0.6s;
            }
            .checkbox-wrapper-31 .stroke {
                fill: none;
                stroke: #fff;
                stroke-miterlimit: 10;
                stroke-width: 2px;
                stroke-dashoffset: 100;
                stroke-dasharray: 100;
                transition: ease all 0.6s;
                -webkit-transition: ease all 0.6s;
            }
            .checkbox-wrapper-31 .check {
                fill: none;
                stroke: #fff;
                stroke-linecap: round;
                stroke-linejoin: round;
                stroke-width: 2px;
                stroke-dashoffset: 22;
                stroke-dasharray: 22;
                transition: ease all 0.6s;
                -webkit-transition: ease all 0.6s;
            }
            .checkbox-wrapper-31 input[type=checkbox] {
                position: absolute;
                width: 100%;
                height: 100%;
                left: 0;
                top: 0;
                margin: 0;
                opacity: 0;
                -appearance: none;
            }
            .checkbox-wrapper-31 input[type=checkbox]:hover {
                cursor: pointer;
            }
            .checkbox-wrapper-31 input[type=checkbox]:checked + svg .background {
                fill: #6cbe45;
            }
            .checkbox-wrapper-31 input[type=checkbox]:checked + svg .stroke {
                stroke-dashoffset: 0;
            }
            .checkbox-wrapper-31 input[type=checkbox]:checked + svg .check {
                stroke-dashoffset: 0;
            }

            SELECT{
                font-size:11px;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji";
                font-weight:bold;
                outline:none;
                border-radius:3px;
                border:1px solid rgba(0,0,0, 0.2);
                color:222;
                /* background-color:#B2BFD9; */
            }
            option{
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji"; 
                font-size: 10px; 
                color: 333;
                /* background-color:#eee; */
                color:#222;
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
								<img src="imagenes/add.png" v-on:click="location.href='acti-ordenActivacion'" class="mgbt" title="Nuevo">
								<img src="imagenes/guarda.png" v-on:click="guardar" title="Guardar"  class="mgbt">
								<img src="imagenes/busca.png" v-on:click="location.href='acti-buscarOrdenesActivacion'" class="mgbt" title="Buscar">
								<img src="imagenes/nv.png" onClick="mypop=window.open('acti-principal','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
                                <a href="acti-gestiondelosactivos"><img src="imagenes/iratras.png" class="mgbt" alt="Atrás"></a>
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
                                    <select style="width: 25%; font-size: 10px; margin-top:4px" v-model="movimiento">
                                        <option v-bind:value="1">Entrada</option>
                                        <option v-bind:value="3">Reversion entrada</option>
                                    </select>
                                </td>
							</tr>
						</table>
					</div>

                    <div v-if="movimiento == 1">
                        <table class="inicio ancho">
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
                                <td>
                                    <select v-model="origen" style="font-size: 10px; margin-top:4px" v-on:change="cambioOrigen">
                                        <option value="">Seleccionar origen</option>
                                        <option v-for="orig in origenes" v-bind:value="orig[0]">
                                            {{ orig[0] }} - {{ orig[1] }}
                                        </option>
                                    </select>
                                </td>

                                <td v-if="origen != 7" class="textonew01" style="width:3.5cm;">.: Documento: </td>
                                <td v-if="origen != 7">
                                    <input type="text" v-model="documento" @dblclick="buscarDocumentos" class="colordobleclik" readonly>
                                </td>

                                <td v-if="origen != 7" class="textonew01" style="width:3.5cm;">.: Valor: </td>
                                <td v-if="origen != 7">
                                    <input type="text" v-model="formatonumero(valor)" readonly>
                                </td>
                            </tr>
                        </table>

                        <div class="tabsmeci" style='height:57vh; width:99.2%;'>
                            <div class="tab">
                                <input type="radio" id="tab-1" name="tabgroup1"  v-model="tabgroup1"  value="1" >
                                <label for="tab-1">Crear activo</label>
                                <div class="content" style="overflow:hidden;">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos2" colspan="8">Información de activo</td>
                                        </tr>

                                        <tr>
                                            <td class="textonew01" style="width:3.5cm;">.: Clase:</td>
                                            <td style="width: 11%;">
                                                <select v-model="clase" style="width: 90%; font-size: 10px; margin-top:4px" v-on:change="buscaGrupos(clase[0])">
                                                    <option value="">Seleccionar clase</option>
                                                    <option v-for="clas in clases" v-bind:value="clas">
                                                        {{ clas[0] }} - {{ clas[1] }}
                                                    </option>
                                                </select>
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Grupo:</td>
                                            <td style="width: 11%;">
                                                <select v-model="grupo" style="width: 90%; font-size: 10px; margin-top:4px" v-on:change="buscarTipos(clase[0], grupo[0])">
                                                    <option value="">Seleccionar grupo</option>
                                                    <option v-for="grup in grupos" v-bind:value="grup">
                                                        {{ grup[0] }} - {{ grup[1] }}
                                                    </option>
                                                </select>
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Tipo:</td>
                                            <td style="width: 11%;">
                                                <select v-model="tipo" style="width: 99%; font-size: 10px; margin-top:4px" v-on:change="formarPlaca(clase[0], grupo[0], tipo[0])">
                                                    <option value="">Seleccionar tipo</option>
                                                    <option v-for="tip in tipos" v-bind:value="tip">
                                                        {{ tip[0] }} - {{ tip[1] }}
                                                    </option>
                                                </select>
                                            </td>
                                        </tr>

                                        <tr>
                                            <td class="textonew01" style="width:3.5cm;">.: Prototipo:</td>
                                            <td>
                                                <input type="text" v-model="prototipo" v-on:dblclick="modalPrototipos=true;" class="colordobleclik text-left" style="width: 90%;" readonly>
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Dependencia:</td>
                                            <td style="width: 11%;">
                                                <input type="text" v-model="dependencia" v-on:dblclick="modalDependencias=true;" class="colordobleclik text-left" style="width: 90%;" readonly>
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Ubicación:</td>
                                            <td style="width: 11%;">
                                                <input type="text" v-model="ubicacion" v-on:dblclick="modalUbicaciones=true;" class="colordobleclik text-left" style="width: 90%;" readonly>
                                            </td>
                                        </tr>

                                        <tr>
                                            <td class="textonew01" style="width:3.5cm;">.: Centro de costos:</td>
                                            <td style="width: 11%;">
                                                <select v-model="centroCosto" style="width: 90%; font-size: 10px; margin-top:4px">
                                                    <option value="">Seleccionar centro de costos</option>
                                                    <option v-for="cc in centroCostos" v-bind:value="cc">
                                                        {{ cc[0]}} - {{ cc[1] }}
                                                    </option>
                                                </select>
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Disposición de activo:</td>
                                            <td style="width: 11%;">
                                                <select v-model="disposicion" style="width: 90%; font-size: 10px; margin-top:4px">
                                                    <option value="">Seleccionar disposicion</option>
                                                    <option v-for="dispo in disposiciones" v-bind:value="dispo">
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
                                                <input type="number" v-model="valorActivo">
                                            </td>
                                            <td>
                                                {{ formatonumero(valorActivo) }}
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
                                                <select v-model="estadoActivo" style="width: 90%; font-size: 10px; margin-top:4px">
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
                                                <input type="date" name="fechaCompra" id="fechaCompra" title="DD/MM/YYYY" autocomplete="off">
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Fecha activación:</td>
                                            <td>
                                                <input type="date" name="fechaActivacion" id="fechaActivacion" title="DD/MM/YYYY" autocomplete="off">
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Unidad de medida:</td>
                                            <td>
                                                <select v-model="unidadMedida" style="width: 90%; font-size: 10px; margin-top:4px">
                                                    <option value="">Seleccionar unidad</option>
                                                    <option v-for="uni in unidades" v-bind:value="uni">
                                                        {{ uni[0] }} - {{ uni[1] }}
                                                    </option>
                                                </select>
                                            </td>
                                        </tr>

                                        <tr>
                                            <td class="textonew01" style="width:3.5cm;">.: Depreciación en bloque:</td>
                                            <td style="text-align:center;">    
                                                <div class="checkbox-wrapper-31">
                                                    <input type="checkbox" v-model="depreacionBloque" />
                                                    <svg viewBox="0 0 35.6 35.6">
                                                        <circle class="background" cx="17.8" cy="17.8" r="17.8"></circle>
                                                        <circle class="stroke" cx="17.8" cy="17.8" r="14.37"></circle>
                                                        <polyline class="check" points="11.78 18.12 15.55 22.23 25.17 12.87"></polyline>
                                                    </svg>
                                                </div>        
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Depreciación individual:</td>
                                            <td>
                                                <input type="text" v-model="mesesDepreciados" :readonly="depreacionBloque == true" style = "text-align: center;">
                                            </td>   

                                            <td class="textonew01" style="width:3.5cm;">.: Responsable:</td>
                                            <td>
                                                <input type="text" v-model="cedula" @dblclick="despliegaModalResponsable" @change="buscarCedula(cedula)" class="colordobleclik">
                                            </td>
                                            <td colspan="2">
                                                <input type="text" v-model="responsable" style="width: 100%;" readonly>
                                            </td>
                                        </tr>

                                        <tr>
                                            <td class="textonew01" style="width:3.5cm;">.: Foto:</td>
                                            <td>
                                                <input type="file" id="foto" @change="obtenerFoto">
                                            </td>

                                            <td class="textonew01" style="width:3.5cm;">.: Ficha tecnica:</td>
                                            <td>
                                                <input type="file" id="ficha" @change="obtenerFicha">
                                            </td>

                                            <td>
                                                <input type="button" class="btn btn-primary" value="Agregar Activo" @click="agregarActivo">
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
                                                    <th class="titulosnew00">Placa</th>
                                                    <th class="titulosnew00">Nombre</th>
                                                    <th class="titulosnew00">Clase</th>
                                                    <th class="titulosnew00">Grupo</th>
                                                    <th class="titulosnew00">Tipo</th>
                                                    <th class="titulosnew00">Prototipo</th>
                                                    <th class="titulosnew00">Dependencia</th>
                                                    <th class="titulosnew00">Ubicación</th>
                                                    <th class="titulosnew00">CC</th>
                                                    <th class="titulosnew00">Disposición</th>        
                                                    <th class="titulosnew00">Valor</th>
                                                    <th class="titulosnew00">Referencia</th>
                                                    <th class="titulosnew00">Modelo</th>
                                                    <th class="titulosnew00">Serial</th>
                                                    <th class="titulosnew00">Estado</th>
                                                    <th class="titulosnew00">Fecha compra</th>
                                                    <th class="titulosnew00">Fecha activación</th>
                                                    <th class="titulosnew00">Unidad de medida</th>
                                                    <th class="titulosnew00">Depreciación en bloque</th>
                                                    <th class="titulosnew00">Depreciación individual</th>
                                                    <th class="titulosnew00">Responsable</th>
                                                    <th class="titulosnew00">Foto</th>
                                                    <th class="titulosnew00">Ficha tecnica</th>
                                                    <th class="titulosnew00">Eliminar</th>
                                                </tr>
                                            </thead>

                                            <tbody>
                                                <tr v-for="(activo,index) in activos" v-bind:class="(index % 2 ? 'saludo1a' : 'saludo2')" style="font: 100% sans-serif;">
                                                    <td style="text-align:center;">{{ activo[0] }}</td>
                                                    <td style="text-align:left;">{{ activo[1] }}</td>
                                                    <td style="text-align:center;">{{ activo[2] }}</td>
                                                    <td style="text-align:center;">{{ activo[3] }}</td>
                                                    <td style="text-align:center;">{{ activo[4] }}</td>
                                                    <td style="text-align:center;">{{ activo[5] }}</td>
                                                    <td style="text-align:center;">{{ activo[6] }}</td>
                                                    <td style="text-align:center;">{{ activo[7] }}</td>
                                                    <td style="text-align:center;">{{ activo[8] }}</td>
                                                    <td style="text-align:center;">{{ activo[9] }}</td>
                                                    <td style="text-align:center;">{{ formatonumero(activo[10]) }}</td>
                                                    <td style="text-align:center;">{{ activo[11] }}</td>
                                                    <td style="text-align:center;">{{ activo[12] }}</td>
                                                    <td style="text-align:center;">{{ activo[13] }}</td>
                                                    <td style="text-align:center;">{{ activo[14] }}</td>
                                                    <td style="text-align:center;">{{ activo[15] }}</td>
                                                    <td style="text-align:center;">{{ activo[16] }}</td>
                                                    <td style="text-align:center;">{{ activo[17] }}</td>
                                                    <td style="text-align:center;">{{ activo[18] }}</td>
                                                    <td style="text-align:center;">{{ activo[19] }}</td>
                                                    <td style="text-align:center;">{{ activo[20] }}</td>
                                                    <td style="text-align:center;"><img v-bind:src="img" width="40px" height="40px"></td>
                                                    <td style="text-align:center;"><img v-bind:src="img2" width="40px" height="40px"></td>
                                                    <td style="text-align:center;"><img src="imagenes/eliminar.png" width="40px" height="40px" @click="eliminarActivoAgregado(activo)"></td>
                                                </tr>
                                                <tr>
                                                    <td class="titulos2" style="text-align:rigth;" colspan="10">Total: </td>
                                                    <td style="text-align:center;">{{ formatonumero(totalActivos) }}</td>
                                                </tr>
                                            </tbody>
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
                                <td class="textonew01" style="width:3.5cm;">.: Fecha reversión:</td>
                                <td>
                                    <input type="text" name="fechaReversion"  value="<?php echo $_POST['fechaReversion']?>" onKeyUp="return tabular(event,this)" id="fechaReversion" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaReversion');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                                </td>

                                <td class="textonew01" style="width:3.5cm;">.: Orden de activación:</td>
                                <td>
                                    <input type="text" v-model="ordenRev" @dblclick="desplegarOrdenes" class="colordobleclik" readonly>
                                </td>

                                <td class="textonew01" style="width:3.5cm;">.: Fecha:</td>
                                <td>
                                    <input type="text" v-model="fechaRev" style="text-align: center;" readonly>
                                </td>

                                <td class="textonew01" style="width:3.5cm;">.: Origen: </td>
                                <td>
                                    <input type="text" v-model="origenRev" style="text-align: center;" readonly>
                                </td>

                                <td class="textonew01" style="width:3.5cm;">.: Documento: </td>
                                <td>
                                    <input type="text" v-model="documentoRev" style="text-align: center;" readonly>
                                </td>

                                <td class="textonew01" style="width:3.5cm;">.: Valor: </td>
                                <td>
                                    <input type="text" v-model="formatonumero(valorRev)" style="text-align: center;" readonly>
                                </td>
                            </tr>
                        </table>

                        <div class='subpantalla' style='height:54vh; width:100%; margin-top:0px;'>
                            <table class=''>        
                                <thead>
                                    <tr>
                                        <th class="titulosnew00">Placa</th>
                                        <th class="titulosnew00">Nombre</th>
                                        <th class="titulosnew00">Clase</th>
                                        <th class="titulosnew00">Grupo</th>
                                        <th class="titulosnew00">Tipo</th>
                                        <th class="titulosnew00">Prototipo</th>
                                        <th class="titulosnew00">Dependencia</th>
                                        <th class="titulosnew00">Ubicación</th>
                                        <th class="titulosnew00">Centro costo</th>
                                        <th class="titulosnew00">Disposición</th>
                                        <th class="titulosnew00">Valor</th>
                                        <th class="titulosnew00">Referencia</th>
                                        <th class="titulosnew00">Modelo</th>
                                        <th class="titulosnew00">Serial</th>
                                        <th class="titulosnew00">Estado</th>
                                        <th class="titulosnew00">Fecha compra</th>
                                        <th class="titulosnew00">Fecha activación</th>
                                        <th class="titulosnew00">Unidad de medida</th>
                                        <th class="titulosnew00">Depreciación en bloque</th>
                                        <th class="titulosnew00">Depreciación individual</th>
                                        <th class="titulosnew00">Foto</th>
                                        <th class="titulosnew00">Ficha tecnica</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <tr v-for="(activo,index) in ordenesDet" v-bind:class="(index % 2 ? 'saludo1a' : 'saludo2')" style="font: 100% sans-serif;" >
                                        <td style="text-align:center;">{{ activo[0] }}</td>
                                        <td style="text-align:center;">{{ activo[1] }}</td>
                                        <td style="text-align:center;">{{ activo[2] }}</td>
                                        <td style="text-align:center;">{{ activo[3] }}</td>
                                        <td style="text-align:center;">{{ activo[4] }}</td>
                                        <td style="text-align:center;">{{ activo[5] }}</td>
                                        <td style="text-align:center;">{{ activo[6] }}</td>
                                        <td style="text-align:center;">{{ activo[7] }}</td>
                                        <td style="text-align:center;">{{ activo[8] }}</td>
                                        <td style="text-align:center;">{{ activo[9] }}</td>
                                        <td style="text-align:center;">{{ formatonumero(activo[10]) }}</td>
                                        <td style="text-align:center;">{{ activo[11] }}</td>
                                        <td style="text-align:center;">{{ activo[12] }}</td>
                                        <td style="text-align:center;">{{ activo[13] }}</td>
                                        <td style="text-align:center;">{{ activo[14] }}</td>
                                        <td style="text-align:center;">{{ activo[15] }}</td>
                                        <td style="text-align:center;">{{ activo[16] }}</td>
                                        <td style="text-align:center;">{{ activo[17] }}</td>
                                        <td style="text-align:center;">{{ activo[18] }}</td>
                                        <td style="text-align:center;">{{ activo[19] }}</td>
                                        <td style="text-align:center;">
                                            <a v-bind:href="activo[20]" target="_blank">
                                                <img v-bind:src="activo[22]" width="40px" height="40px">
                                            </a>
                                        </td>
                                        <td style="text-align:center;">
                                            <a v-bind:href="activo[21]" target="_blank">
                                                <img v-bind:src="activo[23]" width="40px" height="40px">
                                            </a>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div v-show="modalPrototipos" class="modal">
                        <div class="modal-dialog modal-sm" >
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Listado de prototipos</h5>
                                    <button type="button" @click="modalPrototipos=false;" class="btn btn-close"><div></div><div></div></button>
                                </div>
                                <div class="modal-body">
                                    <div class="d-flex flex-column">
                                        <div class="form-control m-0 mb-3">
                                            <input type="search" v-model="txtSearchPro" @keyup="searchPrototipo()" placeholder="Busca por codigo o nombre">
                                        </div>
                                    </div>
                                    <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                                        <table class="table table-hover fw-normal">
                                            <thead>
                                                <tr>
                                                    <th>Codigo</th>
                                                    <th>Nombre</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="(data,index) in prototipos_copy" :key="index" @click="selectPrototipo(data)">
                                                    <td>{{data[0]}}</td>
                                                    <td>{{data[1]}}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-show="modalDependencias" class="modal">
                        <div class="modal-dialog modal-sm" >
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Listado de dependencias</h5>
                                    <button type="button" @click="modalDependencias=false;" class="btn btn-close"><div></div><div></div></button>
                                </div>
                                <div class="modal-body">
                                    <div class="d-flex flex-column">
                                        <div class="form-control m-0 mb-3">
                                            <input type="search" v-model="txtSearchDep" @keyup="searchDependencia()" placeholder="Busca por codigo o nombre">
                                        </div>
                                    </div>
                                    <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                                        <table class="table table-hover fw-normal">
                                            <thead>
                                                <tr>
                                                    <th>Codigo</th>
                                                    <th>Nombre</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="(data,index) in dependencias_copy" :key="index" @click="selectDepen(data)">
                                                    <td>{{data[0]}}</td>
                                                    <td>{{data[1]}}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-show="modalUbicaciones" class="modal">
                        <div class="modal-dialog modal-sm" >
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Listado de ubicaciones</h5>
                                    <button type="button" @click="modalUbicaciones=false;" class="btn btn-close"><div></div><div></div></button>
                                </div>
                                <div class="modal-body">
                                    <div class="d-flex flex-column">
                                        <div class="form-control m-0 mb-3">
                                            <input type="search" v-model="txtSearchUbi" @keyup="searchUbicancion()" placeholder="Busca por codigo o nombre">
                                        </div>
                                    </div>
                                    <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                                        <table class="table table-hover fw-normal">
                                            <thead>
                                                <tr>
                                                    <th>Codigo</th>
                                                    <th>Nombre</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="(data,index) in ubicaciones_copy" :key="index" @click="selectUbicacion(data)">
                                                    <td>{{data[0]}}</td>
                                                    <td>{{data[1]}}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-show="showDocumentos">
						<transition name="modal">
							<div class="modal-mask">
								<div class="modal-wrapper">
									<div class="modal-container">
										<table class="inicio ancho">
											<tr>
												<td class="titulos" colspan="2" >Documentos disponibles</td>
												<td class="cerrar" style="width:7%" @click="showDocumentos = false">Cerrar</td>
											</tr>
										</table>
										<table class='tablamv'>
											<thead>
												<tr style="text-align:center;">
													<th class="titulosnew00" style="width: 20%;">Consecutivo documento</th>
													<th class="titulosnew00">Descripción</th>
													<th class="titulosnew00" style="width: 10%;">Fecha</th>
                                                    <th class="titulosnew00" style="width: 20%;">Valor</th>
                                                    <th style="width: 1%;"></th>
												</tr>
											</thead>
											<tbody>
												<tr v-for="(document,index) in documentos" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" v-on:click="seleccionarDocumento(document)">
													<td style="width:20%; text-align:center;"> {{ document[0] }} </td>
													<td style="text-align:left;"> {{ document[1] }} </td>
													<td style="width:10%; text-align:center;"> {{ document[2] }} </td>
                                                    <td style="width:20%; text-align:right;"> {{ formatonumero(document[3]) }} </td>
												</tr>
											</tbody>
										</table>
									</div>
								</div>
							</div>
						</transition>
					</div>  

                    <div v-show="showModalResponsables">
						<transition name="modal">
							<div class="modal-mask">
								<div class="modal-wrapper">
									<div class="modal-container">
										<table class="inicio ancho">
											<tr>
												<td class="titulos" colspan="2" >Listado terceros</td>
												<td class="cerrar" style="width:7%" @click="showModalResponsables = false">Cerrar</td>
											</tr>

                                            <tr>
                                                <td class="textonew01" style="text-align:center;">Cedula:</td>
                                                <td>
                                                    <input type="text" v-model="searchCedula" v-on:keyup="filtroCedulaResponsable" placeholder="Buscar por número de cedula" style="width: 100%;">
                                                </td>
                                            </tr>
										</table>
										<table class='tablamv'>
											<thead>
												<tr style="text-align:center;">
													<th class="titulosnew00" style="width: 20%;">Documento</th>
													<th class="titulosnew00">Nombre o razón social</th>
                                                    <th style="width: 1%;"></th>
												</tr>
											</thead>
											<tbody>
												<tr v-for="(tercero,index) in terceros" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" v-on:click="seleccionaResponsable(tercero[0], tercero[1])">
													<td style="width:20%; text-align:center;"> {{ tercero[0] }} </td>
													<td style="text-align:left;"> {{ tercero[1] }} </td>
												</tr>
											</tbody>
										</table>
									</div>
								</div>
							</div>
						</transition>
					</div>  

                    <div v-show="showOrdenes">
						<transition name="modal">
							<div class="modal-mask">
								<div class="modal-wrapper">
									<div class="modal-container">
										<table class="inicio ancho">
											<tr>
												<td class="titulos" colspan="2" >Ordenes disponibles</td>
												<td class="cerrar" style="width:7%" @click="showOrdenes = false">Cerrar</td>
											</tr>
										</table>
										<table class='tablamv'>
											<thead>
												<tr style="text-align:center;">
													<th class="titulosnew00" style="width: 20%;">Codigo orden</th>
													<th class="titulosnew00" style="width: 20%;">Fecha</th>
													<th class="titulosnew00" style="width: 10%;">Origen</th>
                                                    <th class="titulosnew00" style="width: 10%;">Documento</th>
                                                    <th class="titulosnew00">Valor</th>
                                                    <th style="width: 1%;"></th>
												</tr>
											</thead>
											<tbody>
												<tr v-for="(orden,index) in ordenes" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" v-on:click="seleccionarOrden(orden)">
													<td style="width:20%; text-align:center;"> {{ orden[0] }} </td>
													<td style="width:20%; text-align:center;"> {{ orden[1] }} </td>
                                                    <td style="width:10%; text-align:center;"> {{ orden[2] }} </td>
													<td style="width:10%; text-align:center;"> {{ orden[3] }} </td>
                                                    <td style="text-align:center;"> {{ formatonumero(orden[4]) }} </td>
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
		<script type="module" src="activos_fijos/ordenActivacion/crear/acti-ordenActivacion.js"></script>
        
	</body>
</html>