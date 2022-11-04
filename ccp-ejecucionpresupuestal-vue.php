<?php

    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require 'comun.inc';
	require 'funciones.inc';

	session_start();
    date_default_timezone_set("America/Bogota");

?>


<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
    <head>
        <meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
        <title>:: IDEAL 10 - Presupuesto</title>

        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <link href="css/css3.css" rel="stylesheet" type="text/css" />
        <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="css/tabs2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <script src="css/programas.js"></script>
        <script type="text/javascript" src="css/programas.js"></script>
		<script type="text/javascript" src="css/calendario.js"></script>
		<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js"></script>

        <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" integrity="sha384-9aIt2nRpC12Uk9gS9baDl411NQApFmC26EwAOH8WgZl5MYYxFfc+NcPb1dKGj7Sk" crossorigin="anonymous">

        <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
        <script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>

        <script>
            function ocultarTabla(){
                app.mostrarEjecucion = false;
            }
        </script>
        <style>
            [v-cloak]{
                display : none;
            }

            label{
                font-size:13px;
            }

            input{
                height: calc(1em + 0.6rem + 0.5px) !important; 
                font-size: 14px !important; 
                margin-top: 4px !important;
            }

            .captura{
                font-weight: normal;
                cursor: pointer !important;
            }

            .captura:hover{
                background: linear-gradient(#40f3ff , #40b3ff 70%, #40f3ff );
            }

            .colorFila{
                background-color: #F0FFFD !important;
            }

            .colorFila1{
                background-color: #FFF02A !important;
            }
            

            .agregado{
                font-weight: 700;
            }

            .ancho{
                width: 60px;
            }

            .dobleclickCelda:hover{
                color: brown;
            }

        </style>
        <?php titlepag();?>
    </head>
    <body>
        <IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
        <span id="todastablas2"></span>
        <div class="subpantalla" style="height:640px; width:99.6%; overflow:hidden;">
            <div id="myapp" style="height:inherit;" v-cloak>

                <div class="row">
                    <table>
                        <tr><script>barra_imagenes("ccpet");</script><?php cuadro_titulos();?></tr>
                        <tr><?php menu_desplegable("ccpet");?></tr>
                        <tr>
                            <td colspan="3" class="cinta" style="padding-left: 30px; padding-top: 5px;">
                                <a href="ccp-ejecucionpresupuestal-vue.php" class="mgbt"><img src="imagenes/add.png"/></a>
                                <a v-on:Click="" class="mgbt"><img src="imagenes/guarda.png" title="Guardar"/></a>
                                <a href="#" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>
                                <a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
                                <a onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
                                <a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a">
                                <a href="ccp-ejecucionpresupuestal.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
                                <img src="imagenes/excel.png" title="Excel" v-on:click="downloadExl" class="mgbt">
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="subpantalla" style="height:520px; width:99.6%; overflow:hidden;">
            
                    <div class="row">
                        <div class="col-12">
                            <h5 style="padding-left:30px; padding-top:5px; padding-bottom:5px; background-color: #0FB0D4">Ejecucion presupuestal:</h5>
                        </div>
                    </div>
                    <div class="row" style="margin: 1px 10px 0px;">
                        <div class="col-12">
                            <div class="row" style="border-radius:2px; background-color: #E1E2E2;">
                                <div class="col-md-2" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">Secci&oacute;n Presupuestal: </label>
                                </div>
                                <div class="col-md-2" style="padding: 4px">
                                    <select v-model="selectSeccion" v-on:change="cambiaCriteriosBusqueda" class="form-control select" style = "font-size: 10px; margin-top:4px">
                                        <option value="-1">Todas</option>
                                        <option v-for="seccion in seccionesPresupuestales" v-bind:value="seccion[0]">
                                            {{ seccion[0] }} - {{ seccion[1] }}
                                        </option>
                                    </select>
                                </div>
                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">Medio pago: </label>
                                </div>
                                <div class="col-md-1" style="padding: 4px">

                                    <select v-model="selectMedioPago" v-on:change="cambiaCriteriosBusqueda" class="form-control select" style = "font-size: 10px; margin-top:4px">
                                        <option v-for="option in optionsMediosPagos" v-bind:value="option.value">
                                            {{ option.text }}
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-2" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0; ">Vigencia del gasto: </label>
                                </div>
                                <div class="col-md-2" style="padding: 4px">
                                    <select v-model="selectVigenciaGasto" v-on:change="cambiaCriteriosBusqueda" class="form-control select" style = "font-size: 10px; margin-top:4px">
                                        <option value="-1">Todas</option>
                                        <option v-for="vigenciaDeGasto in vigenciasdelgasto" v-bind:value="vigenciaDeGasto[0]">
                                            {{ vigenciaDeGasto[1] }} - {{ vigenciaDeGasto[2] }}
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">Vigencia: </label>
                                </div>
                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <select v-model="vigencia" style="width:100%" v-on:Change="cambiaCriteriosBusqueda" class="form-control" style = "font-size: 10px; margin-top:4px">
                                        
                                        <option v-for="year in years" :value="year[0]">{{ year[0] }}</option>
                                    </select>
                                </div>

                            </div>

                            <div class="row" style="border-radius:2px; background-color: #E1E2E2; ">
                                <div class="col-md-2" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">Fecha inicial:</label>
                                </div>
                                <div class="col-md-2" style="padding: 1px">
                                    <div class="row">
                                        <div class="col-md-8" style="padding: 1px; margin-left: 15px;">
                                            
                                            <input type="text" name="fechaini" onKeyUp="return tabular(event,this)" id="fc_1198971545" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971545'); ocultarTabla()" class="colordobleclik" autocomplete="off" onChange="" readonly>

                                        </div>
                                    </div>
                                    
                                </div>

                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">Fecha Final:</label>
                                </div>
                                <div class="col-md-2" style="padding: 1px">
                                    <div class="row">
                                        <div class="col-md-8" style="padding: 1px; margin-left: 15px;">
                                            
                                            <input type="text" name="fechaini" onKeyUp="return tabular(event,this)" id="fc_1198971546" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971546'); ocultarTabla()" class="colordobleclik" autocomplete="off" onChange="" readonly>
                                        
                                        </div>
                                    </div>
                                    
                                </div>
                                <div class="col-md-2">
                                    <button type="button" class="btn btn-success btn-sm" v-on:click="generarEjecucion">Generar</button>
                                </div>

                            </div>
                        </div>
                    </div>
                    <div v-show="mostrarEjecucion" style="height: 364px; overflow: scroll;">
                        <table id="tableId" class="table table-striped table-bordered table-hover" style="min-width: 100%;" >
                            <thead class="thead-dark sticky-top">
                                <tr>
                                    <th>Vig. gasto</th>
                                    <th>Sec. Presupuestal</th>
                                    <th>C&oacute;digo</th>
                                    <th>Nombre</th>
                                    <th>Tipo</th>
                                    <th>Fuente</th>
                                    <th>CSF</th>
                                    <th>Inicial</th>
                                    <th>Adici&oacute;n</th>
                                    <th>Reducci&oacute;n</th>
                                    <th>Credito</th>
                                    <th>Contracredito</th>
                                    <th>Definitivo</th>
                                    <th>Disponibilidad</th>
                                    <th>Compromisos</th>
                                    <th>Oblicaci&oacute;n</th>
                                    <th>Egreso</th>
                                    <th>Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                
                                <tr v-for="(row,index) in arbol" :key="index" v-bind:class="[row[2] === 'C' ? 'captura' : 'agregado', row[17] < 0 ? 'colorFila1' : (row[13] < row[14] ? 'colorFila1' : (row[14] < row[15] ? 'colorFila1' : (row[15] < row[16] ? 'colorFila1' : 'colorFila')))]">
                                    <td >{{ row[5] }} </td>
                                    <td >{{ row[4] }}</td>
                                    <td >{{ row[0] }}</td>
                                    <td >{{ row[1] }}</td>
                                    <td >{{ row[2] }}</td>
                                    <td >{{ row[3] }}</td>
                                    <td >{{ row[6] }}</td>
                                    <td >{{ row[7] }}</td>
                                    <td >{{ row[8] }}</td>
                                    <td >{{ row[9] }}</td>
                                    <td >{{ row[10] }}</td>
                                    <td >{{ row[11] }}</td>
                                    <td >{{ row[12] }}</td>
                                    <td v-on:dblclick="auxiliarPorComprobante('disponibilidad')" v-bind:class="row[2] === 'C' ? 'dobleclickCelda' : ''" title="Doble click, genera auxiliar">{{ row[13] }}</td>
                                    <td v-bind:class="row[2] === 'C' ? 'dobleclickCelda' : ''" title="Doble click, genera auxiliar">{{ row[14] }}</td>
                                    <td v-bind:class="row[2] === 'C' ? 'dobleclickCelda' : ''" title="Doble click, genera auxiliar">{{ row[15] }}</td>
                                    <td v-bind:class="row[2] === 'C' ? 'dobleclickCelda' : ''" title="Doble click, genera auxiliar">{{ row[16] }}</td>
                                    <td >{{ row[17] }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <button @click = "downloadExl"> Exportar </button>
                <div id="cargando" v-if="loading" class="loading">
					<span>Cargando...</span>
				</div>
            </div>
        </div>

        <script src="Librerias/vue/vue.min.js"></script>
        <script src="Librerias/vue/axios.min.js"></script>
		<script src="xlsx/dist/xlsx.min.js"></script>
		<script src="file-saver/dist/FileSaver.min.js"></script>
		<script src="vue/presupuesto_ccp/ccp-ejecucionpresupuestal-vue.js"></script>
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
        <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
    
        
    </body>
</html> 