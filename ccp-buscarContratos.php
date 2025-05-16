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
		<title>:: IDEAL 10 - Contratos</title>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        <link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <style>

            .titulo-form{
                background-color: #559CFC;
                height: 30px;
                margin: 1px;
                padding: 2px 4px;
                color: white;
            }

            .fondo-form{
                background-color: #F6F6F6;
                margin-bottom: 0px;
                /* margin-top: 10px; */
                /* padding-top: 4px; */
            }

            input[type=number]::-webkit-inner-spin-button,
			input[type=number]::-webkit-outer-spin-button {
				-webkit-appearance: none;
				margin: 0;
			}
			input[type=number]{
				text-align:right;
				box-sizing: border-box;
				font: 120% sans-serif;
				width: 100% !important;
			}

            .c9 input[type="checkbox"]:not(:checked),
            .c9 input[type="checkbox"]:checked {
                position: absolute !important;
                left: -9999px !important;
            }
            .c9 input[type="checkbox"]:not(:checked) +  #t9,
            .c9 input[type="checkbox"]:checked +  #t9 {
                position: relative !important;
                padding-left: 1.95em !important;
                cursor: pointer !important;
            }

            /* checkbox aspect */
            .c9 input[type="checkbox"]:not(:checked) +  #t9:before,
            .c9 input[type="checkbox"]:checked +  #t9:before {
                content: '' !important;
                position: absolute !important;
                left: 0 !important; top: -2 !important;
                width: 1.55em !important; height: 1.55em !important;
                border: 2px solid #ccc !important;
                background: #fff !important;
                border-radius: 4px !important;
                box-shadow: inset 0 1px 3px rgba(0,0,0,.1) !important;
            }
            /* checked mark aspect */
            .c9 input[type="checkbox"]:not(:checked) +  #t9:after,
            .c9 input[type="checkbox"]:checked + #t9:after {
                content: url(imagenes/tilde.png) !important;
                position: absolute !important;
                top: .1em; left: .3em !important;
                font-size: 1.3em !important;
                line-height: 0.8 !important;
                color: #09ad7e !important;
                transition: all .2s !important;
            }
            /* checked mark aspect changes */
            .c9 input[type="checkbox"]:not(:checked) +  #t9:after {
                opacity: 0 !important;
                transform: scale(0) !important;
            }
            .c9 input[type="checkbox"]:checked +  #t9:after {
                opacity: 1 !important;
                transform: scale(1) !important;
            }
            /* disabled checkbox */
            .c9 input[type="checkbox"]:disabled:not(:checked) +  #t9:before,
            .c9 input[type="checkbox"]:disabled:checked +  #t9:before {
                box-shadow: none !important;
                border-color: #bbb !important;
                background-color: #ddd !important;
            }
            .c9 input[type="checkbox"]:disabled:checked +  #t9:after {
                color: #999 !important;
            }
            .c9 input[type="checkbox"]:disabled +  #t9 {
                color: #aaa !important;
            }
            /* accessibility */
            .c9 input[type="checkbox"]:checked:focus + #t9:before,
            .c9 input[type="checkbox"]:not(:checked):focus + #t9:before {
                border: 2px dotted blue !important;
            }

            /* hover style just for information */
            .c9 #t9:hover:before {
                border: 2px solid #4778d9 !important;
            }
            #t9{
                background-color: white !important;
            }

            v-cloak{
                display : none;
            }
        </style>
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">

    </head>
    <body>
        <!-- <IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME> -->
        <header>
			<table>
				<tr><script>barra_imagenes("ccpet");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>
        <section id="myapp" v-cloak>
            <nav>
				<table>
					<tr><?php menu_desplegable("ccpet");?></tr>
					<!-- <tr>
						<td colspan="3" class="cinta">
							<img src="imagenes/add.png" onClick="location.href='ccp-buscarContratos.php'" class="mgbt" title="Nuevo">
							<img src="imagenes/guardad.png" title="Guardar"  class="mgbt1">
							<img src="imagenes/buscad.png" class="mgbt" title="Buscar">
							<img src="imagenes/nv.png" onClick="mypop=window.open('ccp-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
                            <img src="imagenes/excel.png" title="Excel" @click="downloadExl" class="mgbt">
                            <img src="imagenes/iratras.png" onClick="mypop=window.open('ccp-ejecucionpresupuestal.php','',''); mypop.focus();" title="Atr&aacute;s" class="mgbt">
						</td>
					</tr> -->
				</table>
			</nav>

            <div class="bg-white group-btn p-1">
                <button type="button" onclick="window.location.href='ccp-buscarContratos.php'"
                    class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Nuevo</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                    </svg>
                </button>
                <button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()"
                    class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span class="group-hover:text-white">Agenda</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 -960 960 960">
                        <path
                            d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z">
                        </path>
                    </svg>
                </button>
                <button type="button" onclick="window.open('ccp-principal');"
                    class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Nueva ventana</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 -960 960 960">
                        <path
                            d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                        </path>
                    </svg>
                </button>

                <button type="button" @click="downloadExl"
                    class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                    <span>Exportar Excel</span>
                    <svg class="fill-black group-hover:fill-white w-4 h-4" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 384 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. -->
                        <path
                            d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z">
                        </path>
                    </svg>
                </button>
                
                <button type="button" onClick="location.href='ccp-ejecucionpresupuestal.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                    <span>Atras</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                    </svg>
                </button>
            </div>

            <article>

                <table class="inicio ancho">
                    <tr>
                        <td class="titulos" colspan="10" >Buscar contratos</td>
                        <td class="cerrar" style="width:7%" onClick="location.href='ccp-principal.php'">Cerrar</td>
                    </tr>
                    <tr>
                        <td class="tamano01" style="width:3.5cm;">N&uacute;m. contrato:</td>
                        <td style="width:10%;">
                            <input type="text" name="numContrato" v-model = "numContrato" id="numContrato" placeholder="Num del contrato">
                        </td>
                        <td class="tamano01" style="width:2.5cm;">Fecha Inicial:</td>
                        <td style="width:10%;">
                            <input type="text" name="fecha"  value="<?php echo $_POST['fecha']?>" onKeyUp="return tabular(event,this)" id="fc_1198971545" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" autocomplete="off" onChange="" readonly>
                        </td>
                        <td class="tamano01" style="width:2.5cm;" >Fecha Final:</td>
                        <td style="width:10%;">
                            <input type="text" name="fecha2" value="<?php echo $_POST['fecha2']?>" onKeyUp="return tabular(event,this)" id="fc_1198971546" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971546');" class="colordobleclik" autocomplete="off" onChange="" readonly>
                        </td>
                        <td class="tamano01" style="width:2cm">Acumulado:</td>
                        <td style="width:5%">
                            <input type="checkbox"  id="checkbox" v-model="checked" v:on:change="reiniciarVariable">
                            <label for="checkbox" id="t9" >
                            </label>
                        </td>
                        <td colspan="2" style="padding-bottom:0px">
                            <em class="botonflechaverde" @click="buscarContratos">Buscar</em>
                        </td>
                        <td></td>
                    </tr>
                </table>

                <div class='subpantalla' style='height:66vh; width:99.2%; margin-top:0px;'>
                    <table class='tablamv1' id="tableId">
                        <thead v-if="!checked">
                            <tr style="text-align:Center;">
                                <th class="titulosnew00" style="width:10%;">Contrato</th>
                                <th class="titulosnew00" >RP</th>
                                <th class="titulosnew00" >Vigencia</th>
                                <th class="titulosnew00" >CDP</th>
                                <th class="titulosnew00" >Concepto</th>
                                <th class="titulosnew00" >Fecha rp</th>
                                <th class="titulosnew00" >Tercero</th>
                                <th class="titulosnew00" >Rubro</th>
                                <th class="titulosnew00" >Fuente</th>
                                <th class="titulosnew00" >CPC</th>
                                <th class="titulosnew00" >Medio pago</th>
                                <th class="titulosnew00" >Vigencia gasto</th>
                                <th class="titulosnew00" >BPIM</th>
                                <th class="titulosnew00" >Program&aacute;tico</th>
                                <th class="titulosnew00" >Secci&oacute;n</th>
                                <th class="titulosnew00" >Valor Rp</th>
                                <th class="titulosnew00" >Pagos</th>
                                <th class="titulosnew00" >Saldo por ejecutar</th>
                            </tr>
                        </thead>
                        <thead v-else>
                            <tr style="text-align:Center;">
                                <th class="titulosnew00" style="width:10%;">Contrato</th>
                                <th class="titulosnew00" >RP</th>
                                <th class="titulosnew00" >Vigencia</th>
                                <th class="titulosnew00" >CDP</th>
                                <th class="titulosnew00" >Concepto</th>
                                <th class="titulosnew00" >Fecha rp</th>
                                <th class="titulosnew00" >Tercero</th>
                                <th class="titulosnew00" >Valor Rp</th>
                                <th class="titulosnew00" >Pagos</th>
                                <th class="titulosnew00" >Saldo por ejecutar</th>
                            </tr>
                        </thead>
                        <tbody v-if="!checked">

                            <tr v-if="!existeInformacion">
                                <td colspan="18">
                                    <div style="text-align: center; color:turquoise; font-size:large" class="h4 text-primary text-center">
                                        Utilice los filtros para buscar informaci&oacute;n.
                                    </div>
                                </td>
                            </tr>
                            <tr v-for="(detalle, index) in detalles" v-bind:class="index % 2 ? 'contenidonew00' : 'contenidonew01'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
                                <td  style=" font: 120% sans-serif; padding-left:5px; text-align:center;">{{ detalle[0] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px; text-align:center;">{{ detalle[1] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;">{{ detalle[2] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[3] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[4] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[5] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[6] }} - {{ detalle[7] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[8] }} - {{ detalle[9] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[10] }} - {{ detalle[11] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[12] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[13] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[14] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[15] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[16] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[17] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ formatonumero(detalle[18]) }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ formatonumero(detalle[19]) }}</td>
                                <td style=" font: 120% sans-serif; padding-left:5px;text-align:center;">{{ formatonumero(detalle[20]) }}</td>
                            </tr>
                        </tbody>
                        <tbody v-else>

                            <tr v-show="!existeInformacion">
                                <td colspan="18">
                                    <div style="text-align: center; color:turquoise; font-size:large" class="h4 text-primary text-center">
                                        Utilice los filtros para buscar informaci&oacute;n.
                                    </div>
                                </td>
                            </tr>
                            <tr v-for="(detalle, index) in detalles" v-bind:class="index % 2 ? 'contenidonew00' : 'contenidonew01'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
                                <td  style=" font: 120% sans-serif; padding-left:5px; text-align:center;">{{ detalle[0] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px; text-align:center;">{{ detalle[1] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;">{{ detalle[2] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[3] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[4] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[5] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[6] }} - {{ detalle[7] }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ formatonumero(detalle[8]) }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ formatonumero(detalle[9]) }}</td>
                                <td style=" font: 120% sans-serif; padding-left:5px;text-align:center;">{{ formatonumero(detalle[10]) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div id="cargando" v-if="loading" class="loading">
                    <span>Cargando...</span>
                </div>
            </article>
        </section>
        <!-- <script type="module" src="./ejemplo.js"></script> -->
        <!-- <script src="Librerias/vue3/dist/vue.global.js"></script> -->
        <script src="xlsx/dist/xlsx.min.js"></script>
        <script src="file-saver/dist/FileSaver.min.js"></script>
        <script type="module" src="./presupuesto_ccpet/contrato/ccp-buscarContratos.js"></script>
		<!-- <script src="Librerias/vue/axios.min.js"></script> -->
        <script src="Librerias/vue/axios.min.js"></script>
        <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>

    </body>
</html>
