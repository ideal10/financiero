<?php
    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require 'comun.inc';
	require 'funciones.inc';

	session_start();
    date_default_timezone_set("America/Bogota");

?>


<html lang="es">
    <head>
        <meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
        <title>:: IDEAL 10 - Presupuesto</title>
        <link href="favicon.ico" rel="shortcut icon"/>
        <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <script type="text/javascript" src="css/programas.js"></script>
		<script type="text/javascript" src="css/calendario.js"></script>
		<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js"></script>

        <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" integrity="sha384-9aIt2nRpC12Uk9gS9baDl411NQApFmC26EwAOH8WgZl5MYYxFfc+NcPb1dKGj7Sk" crossorigin="anonymous">

        <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
        <script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>

        <script>
            function cambiaFecha(){
                var fecha = document.getElementById('fecha').value;
                fecArray = fecha.split('/');
                document.getElementById('vigencia').value = fecArray[2];
            }
        </script>

        <style>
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

            .c10 input[type="checkbox"]:not(:checked),
            .c10 input[type="checkbox"]:checked {
                position: absolute !important;
                left: -9999px !important;
            }
            .c10 input[type="checkbox"]:not(:checked) +  #t10,
            .c10 input[type="checkbox"]:checked +  #t10 {
                position: relative !important;
                padding-left: 1.95em !important;
                cursor: pointer !important;
            }

            /* checkbox aspect */
            .c10 input[type="checkbox"]:not(:checked) +  #t10:before,
            .c10 input[type="checkbox"]:checked +  #t10:before {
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
            .c10 input[type="checkbox"]:not(:checked) +  #t10:after,
            .c10 input[type="checkbox"]:checked + #t10:after {
                content: url(imagenes/tilde.png) !important;
                position: absolute !important;
                top: .1em; left: .3em !important;
                font-size: 1.3em !important;
                line-height: 0.8 !important;
                color: #09ad7e !important;
                transition: all .2s !important;
            }
            /* checked mark aspect changes */
            .c10 input[type="checkbox"]:not(:checked) +  #t10:after {
                opacity: 0 !important;
                transform: scale(0) !important;
            }
            .c10 input[type="checkbox"]:checked +  #t10:after {
                opacity: 1 !important;
                transform: scale(1) !important;
            }
            /* disabled checkbox */
            .c10 input[type="checkbox"]:disabled:not(:checked) +  #t10:before,
            .c10 input[type="checkbox"]:disabled:checked +  #t10:before {
                box-shadow: none !important;
                border-color: #bbb !important;
                background-color: #ddd !important;
            }
            .c10 input[type="checkbox"]:disabled:checked +  #t10:after {
                color: #999 !important;
            }
            .c10 input[type="checkbox"]:disabled +  #t10 {
                color: #aaa !important;
            }
            /* accessibility */
            .c10 input[type="checkbox"]:checked:focus + #t10:before,
            .c10 input[type="checkbox"]:not(:checked):focus + #t10:before {
                border: 2px dotted blue !important;
            }

            /* hover style just for information */
            .c10 #t10:hover:before {
                border: 2px solid #4778d9 !important;
            }
            #t10{
                background-color: white !important;
            }

            .background_active_color{
				background: #16a085;
			}
			.background_active{
				/* font: 115% sans-serif !important; */
    			/*font-weight: 700 !important;*/
				/*font-family: "Constantia", serif !important;*/
				font-family: calibri !important;
				font-weight: bold !important;
				font-size:20px !important;
			}
			.background_active_1{
				/* font: 115% sans-serif !important; */
    			/*font-weight: 700 !important;*/
				/*font-family: "Constantia", serif !important;*/
				font-family: helvética !important;
				font-size:20px !important;
			}
			.inicio--no-shadow{
				box-shadow: none;
			}
			.btn-delete{
				background: red; 	
				color: white;
				border-radius: 5px;
				border: none;
				font-size: 13px;
			}
			.btn-delete:hover, .btn-delete:focus{
				background: white; 	
				color: red;
			}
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
			.modal-body{
				max-height: 500px;
				overflow-y: scroll;
			}
			.modal-intermetio{
				margin: 0 15px;
				font-family: helvética !important;
				font-size: 26px !important;
				padding: 10px 0;
			}
			.modal-intermedio-agregar{
				text-align:right;
				padding: 4px;
				margin-top: 6px;
				margin-right: 20px
			}
			.modal-body_1{
				padding-top: 15px;
				height: 40px;
			}
			.loader-table{
				/* background-color: #dff9fb;
				opacity: .5; */
				display: flex;
				align-items: center;
				justify-content: center;
				height: 75%;
			}
			.spinner{
				border: 4px solid rgba(0, 0, 0, 0.2);
				border-left-color: #39C;
				border-radius: 50%;
				width: 50px;
				height: 50px;
				animation: spin .9s linear infinite;
			}
			@keyframes spin {
				to { transform: rotate(360deg); }
			}
			.modal-container1
			{
				width: 50%;
				margin: 0px auto;
				padding: 20px 30px;
				text-align: left;
				background:linear-gradient(#99bbcc, #B6CEDA);
				border-radius: 10px;
				box-shadow: 0 2px 8px rgba(0, 0, 0, .33);
				transition: all .3s ease;
			}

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

        </style>

    </head>
    <body>
        <IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
        <span id="todastablas2"></span>
        <div class="subpantalla" style="height:640px; width:99.6%; overflow:hidden;">
            <div id="myapp" style="height:inherit;" v-cloak>
                <div id="cargando" v-if="loading" class="loading">
					<span>Cargando...</span>
				</div>
                <div class="row">
                    <table>
                        <tr><script>barra_imagenes("ccpet");</script><?php cuadro_titulos();?></tr>
                        <tr><?php menu_desplegable("ccpet");?></tr>
                        <tr>
                            <td colspan="3" class="cinta" style="padding-left: 30px; padding-top: 5px;">
                                <a href="ccp-cdpbasico.php" class="mgbt"><img src="imagenes/add.png"/></a>
                                <a v-on:Click="guardarCdp" class="mgbt"><img src="imagenes/guarda.png" title="Guardar"/></a>
                                <a href="ccp-buscarcdp.php" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>
                                <a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
                                <a onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
                                <a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a">
                                <a href="ccp-gestioncdp.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="row">
					<div class="col-12">
						<h6 style="padding-left:30px; padding-top:1px; padding-bottom:1px; background-color: #559CFC; color:white">.: Certificado de Disponibilidad Presupuestal</h6>
					</div>
				</div>

                <div class="row" style="margin: -6px 0px 2px 0px">
                    <div class="col-12">
						<div class="row" style="border-radius:2px; background-color: #F6F6F6; ">
							<div class="col-md-2" style="display: grid; align-content:center;">
								<label for="" style="margin-bottom: 0; ">Tipo de movimiento:</label>
							</div>
							<div class="col-md-2" style="padding: 4px">
                                <select v-model="tipoMovimiento" class="form-control select" v-on:change="seleccionarFormulario()" style = "font-size: 8px !important; margin-top:1px; height: calc(1.5em + 0.8rem + 0.5px);">
                                    <option v-for="tipoDeMovimiento in tiposDeMovimiento" v-bind:value = "tipoDeMovimiento[0]">
                                        {{ tipoDeMovimiento[0] }} - {{ tipoDeMovimiento[1] }}
                                    </option>
                                </select>
                            </div>
						</div>
					</div>
                </div>

                <div v-show="mostrarCrearCdp">
                    <div class="row">
                        <div class="col-12">
                            <h6 style=" background-color: #559CFC;"></h6>
                        </div>
                    </div>

                    <div class="row" style="margin: -6px 0px 2px 0px">
                        <div class="col-12">

                            <div class="row" style="border-radius:2px; background-color: #F6F6F6; ">

                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">Consecutivo:</label>
                                </div>
                                <div class="col-md-1" style="padding: 1px">
                                    <input type="text" id="consecutivo" name="consecutivo" class="form-control" style = " text-align:center;" v-model="consecutivo" readonly>
                                </div>

                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">Fecha:</label>
                                </div>
                                <div class="col-md-2" style="padding: 1px">
                                    <div class="row">
                                        <div class="col-md-8" style="padding: 1px; margin-left: 15px;">
                                            <input type="text" id="fecha" name="fecha" class="form-control input" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" onchange="cambiaFecha();">
                                        </div>
                                        <div class="col-md-2" style="padding: 2px; padding-top: 8px">
                                            <a href="#" onClick="displayCalendarFor('fecha');" tabindex="3" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
                                        </div>
                                    </div>
                                    
                                </div>

                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">Vigencia:</label>
                                </div>
                                <div class="col-md-1" style="padding: 1px">
                                    <input type="text" id="vigencia" name="vigencia" class="form-control" style = "text-align:center;" readonly>
                                </div>
                            
                                

                            </div>

                            <div class="row" style="border-radius:2px; background-color: #F6F6F6; ">

                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">Solicita:</label>
                                </div>
                                <div class="col-md-3" style="padding: 1px">
                                    <input type="text" id="solicita" name="solicita" class="form-control" v-model = "solicita">
                                </div>

                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">Objeto:</label>
                                </div>
                                <div class="col-md-7" style="padding: 1px">
                                    <input type="text" id="objeto" name="objeto" class="form-control" v-model="objeto">
                                </div>


                            </div>

                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <h6 style="padding-left:30px; padding-top:4px; padding-bottom:1px; background-color: #559CFC; color:white">.: Cuenta CCPET y clasificadores complementarios.</h6>
                        </div>
                    </div>

                    <div class="row" style="margin: -6px 0px 2px 0px">
                        <div class="col-12">
                            <div class="row" style="border-radius:2px; background-color: #F6F6F6; ">

                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">Tipo de Gasto:</label>
                                </div>
                                <div class="col-md-2" style="padding: 1px">
                                    <select v-model="tipoGasto" class="form-control select" v-on:change="cambiaTipoDeGasto" style = "font-size: 10px; margin-top:4px;">
                                        <option v-for="tipoDeGasto in tiposDeGasto" v-bind:value = "tipoDeGasto[0]">
                                            {{ tipoDeGasto[1] }}
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-2" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">Secci&oacute;n Presupuestal: </label>
                                </div>
                                <div class="col-md-2" style="padding: 1px">
                                    <select v-model="selectUnidadEjecutora" v-on:change="parametrosCompletos" class="form-control select" style = "font-size: 10px; margin-top:4px">
                                        <option v-for="unidad in unidadesejecutoras" v-bind:value="unidad[0]">
                                            {{ unidad[0] }} - {{ unidad[1] }}
                                        </option>
                                    </select>
                                </div>
                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">Medio pago: </label>
                                </div>
                                <div class="col-md-1" style="padding: 1px">

                                    <select v-model="selectMedioPago" v-on:change="parametrosCompletos" class="form-control select" style = "font-size: 10px; margin-top:4px">
                                        <option v-for="option in optionsMediosPagos" v-bind:value="option.value">
                                            {{ option.text }}
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">Vig. del gasto: </label>
                                </div>
                                <div class="col-md-1" style="padding: 1px">
                                    <select v-model="selectVigenciaGasto" v-on:change="parametrosCompletos" class="form-control select" style = "font-size: 10px; margin-top:4px">
                                        <option v-for="vigenciaDeGasto in vigenciasdelgasto" v-bind:value="vigenciaDeGasto[0]">
                                            {{ vigenciaDeGasto[1] }} - {{ vigenciaDeGasto[2] }}
                                        </option>
                                    </select>
                                </div>

                            </div>
                        </div>
                    </div>

                    <div class="row" style="margin: -2px 0px 2px 0px">
                        <div class="col-12">
                            <div v-show = "mostrarFuncionamiento">
    
                                <div class="row" style="border-radius:2px; background-color: #F6F6F6; ">

                                    <div class="col-md-1" style="display: grid; align-content:center;">
                                        <label for="" style="margin-bottom: 0;">Cuenta:</label>
                                    </div>

                                    <div class="col-md-1" style="padding: 2px">
                                        <input type="text" id="cuenta" name="cuenta" style="font-size: 11px; padding: 0px 0px 0px 4px;" class="form-control colordobleclik" v-on:dblclick="ventanaCuenta" v-on:change = "buscarCta"  v-model="cuenta" autocomplete="off" style = "height: calc(1.5em + 0.4rem + 1px);">
                                    </div>
                                    <div class="col-md-5" style="padding: 2px">
                                        <input type="text" id="nombreCuenta" name="nombreCuenta" class="form-control" v-model='nombreCuenta' style = "height: calc(1.5em + 0.4rem + 1px);" readonly>
                                    </div>

                                    <div class="col-md-1" style="display: grid; align-content:center;">
                                        <label for="" style="margin-bottom: 0;">Fuente:</label>
                                    </div>

                                    <div class="col-md-1" style="padding: 2px">
                                        <input type="text" id="fuente" name="fuente" class="form-control colordobleclik" v-on:dblclick="ventanaFuente" v-on:change = "buscarFuente" v-model="fuente" style = "height: calc(1.5em + 0.4rem + 1px);" autocomplete="off">
                                    </div>
                                    <div class="col-md-3" style="padding: 2px">
                                        <input type="text" id="nombreFuente" name="nombreFuente" class="form-control" v-model='nombreFuente' style = "height: calc(1.5em + 0.4rem + 1px);" readonly>
                                    </div>
                                </div>
                            </div>

                            <div v-show = "mostrarInversion">
                                <div class="row" style="border-radius:2px; background-color: #F6F6F6; ">
                                    <div class="col-md-1" style="display: grid; align-content:center;">
                                        <label for="" style="margin-bottom: 0;">Proyecto:</label>
                                    </div>

                                    <div class="col-md-1" style="padding: 2px">
                                        <input type="text" id="codProyecto" name="codProyecto" style="font-size: 11px; padding: 0px 0px 0px 4px;" class="form-control colordobleclik" v-on:dblclick="ventanaProyecto" v-on:change = "buscarProyecto"  v-model="codProyecto" autocomplete="off" style = "height: calc(1.5em + 0.4rem + 1px);">
                                    </div>
                                    <div class="col-md-5" style="padding: 2px">
                                        <input type="text" id="nombreProyecto" name="nombreProyecto" class="form-control" v-model='nombreProyecto' style = "height: calc(1.5em + 0.4rem + 1px);" readonly>
                                    </div>

                                    <div class="col-md-1" style="display: grid; align-content:center;">
                                        <label for="" style="margin-bottom: 0;">Program&aacute;tico:</label>
                                    </div>

                                    <div class="col-md-1" style="padding: 2px">
                                        <input type="text" id="programatico" name="programatico" style="font-size: 11px; padding: 0px 0px 0px 4px;" class="form-control colordobleclik" v-on:dblclick="ventanaProgramatico" v-on:change = "buscarProgramatico"  v-model="programatico" autocomplete="off" style = "height: calc(1.5em + 0.4rem + 1px);">
                                    </div>
                                    <div class="col-md-3" style="padding: 2px">
                                        <input type="text" id="nombreProgramatico" name="nombreProgramatico" class="form-control" v-model='nombreProgramatico' style = "height: calc(1.5em + 0.4rem + 1px);" readonly>
                                    </div>

                                </div>

                                <div class="row" style="border-radius:2px; background-color: #F6F6F6; ">

                                    

                                    <div class="col-md-1" style="display: grid; align-content:center;">
                                        <label for="" style="margin-bottom: 0;">Fuente:</label>
                                    </div>

                                    <div class="col-md-1" style="padding: 2px">
                                        <input type="text" id="fuente" name="fuente" class="form-control colordobleclik" v-on:dblclick="ventanaFuente" v-on:change = "buscarFuente" v-model="fuente" style = "height: calc(1.5em + 0.4rem + 1px);" autocomplete="off">
                                    </div>
                                    <div class="col-md-3" style="padding: 2px">
                                        <input type="text" id="nombreFuente" name="nombreFuente" class="form-control" v-model='nombreFuente' style = "height: calc(1.5em + 0.4rem + 1px);" readonly>
                                    </div>

                                    <div class="col-md-1" style="display: grid; align-content:center;">
                                        <label for="" style="margin-bottom: 0;">Valor:</label>
                                    </div>
                                    
                                    <div class="col-md-1" style="padding: 1px">
                                        <input type="text" id="valor" name="valor" class="form-control" style = "height: calc(1.5em + 0.4rem + 1px); text-align:right; font-size: 14px;" v-model="valor">
                                    </div>

                                    <div class="col-md-1" style="display: grid; align-content:center;">
                                        <label for="" style="margin-bottom: 0;">Saldo:</label>
                                    </div>
                                    <div class="col-md-1" style="padding: 1px">
                                        <input type="hidden" id="saldo" name="saldo" class="form-control" style = "height: calc(1.5em + 0.4rem + 1px);  text-align:right; font-size: 14px;" v-model="saldo" readonly>
                                        <span class="saldo">{{ formatonumero(saldo) }}</span>
                                    </div>

                                    

                                    <div class="col-md-3" style="display: grid; align-content:center; font-style: italic; color: #9D9E9D;">
                                        <label for="" style="margin-bottom: 0;">Los siguientes clasificadores no afectan el saldo:</label>
                                    </div>
                                </div>

                            </div>

                        </div>
                    </div>

                    <div class="row" style="margin: -2px 0px 2px 0px">
                        <div class="col-12">
                            <div class="row" style="border-radius:2px; background-color: #F6F6F6; ">

                                
                                <!-- <div class="col-md-1" style="padding: 1px">
                                    <input type="text" id="totalCdp" name="totalCdp" class="form-control" style = "height: calc(1.5em + 0.4rem + 1px);  text-align:right; font-size: 14px; color: #9D9E9D;" v-model="totalCdp" readonly>
                                </div> -->
                                <!-- <div class="col-md-5" > -->
                                    
                                        <div v-show = "mostrarFuncionamiento" class="col-md-1" style="display: grid; align-content:center;">
                                            <label for="" style="margin-bottom: 0;">Valor:</label>
                                        </div>
                                        
                                        <div v-show = "mostrarFuncionamiento" class="col-md-1" style="padding: 1px">
                                            <input type="text" id="valor" name="valor" class="form-control" style = "height: calc(1.5em + 0.4rem + 1px); text-align:right; font-size: 14px;" v-model="valor">
                                        </div>

                                        <div v-show = "mostrarFuncionamiento" class="col-md-1" style="display: grid; align-content:center;">
                                            <label for="" style="margin-bottom: 0;">Saldo:</label>
                                        </div>
                                        <div v-show = "mostrarFuncionamiento" class="col-md-1" style="padding: 1px">
                                            <input type="hidden" id="saldo" name="saldo" class="form-control" style = "height: calc(1.5em + 0.4rem + 1px);  text-align:right; font-size: 14px;" v-model="saldo" readonly>
                                            <span class="saldo">{{ formatonumero(saldo) }}</span>
                                        </div>

                                        

                                        <div v-show = "mostrarFuncionamiento" class="col-md-3" style="display: grid; align-content:center; font-style: italic; color: #9D9E9D;">
                                            <label for="" style="margin-bottom: 0;">Los siguientes clasificadores no afectan el saldo:</label>
                                        </div>
                                    

                                    <div v-show = "cuentaConCpc != ''  && mostrarFuncionamiento" class="col-md-1" style="display: grid; align-content:center;">
                                        <label for="" style="margin-bottom: 0;">CPC:</label>
                                    </div>

                                    <div v-show = "cuentaConCpc != ''  && mostrarFuncionamiento" class="col-md-1" style="padding: 2px">
                                        <input type="text" id="codigoCpc" name="codigoCpc" class="form-control colordobleclik" v-on:dblclick="ventanaCodigoCpc" v-on:change = "buscarCodigoCpc" v-model="codigoCpc" style = "height: calc(1.5em + 0.4rem + 1px);" autocomplete="off">
                                    </div>
                                    <div v-show = "cuentaConCpc != '' && mostrarFuncionamiento" class="col-md-3" style="padding: 2px">
                                        <input type="text" id="nombreCodigoCpc" name="nombreCodigoCpc" class="form-control" v-model='nombreCodigoCpc' style = "height: calc(1.5em + 0.4rem + 1px);" readonly>
                                    </div>
                                <!-- </div> -->
                                
                            </div>

                            <div v-show = "mostrarInversion" class="row" style="border-radius:2px; background-color: #F6F6F6; ">

                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">Cuenta:</label>
                                </div>

                                <div class="col-md-1" style="padding: 2px">
                                    <input type="text" id="cuenta" name="cuenta" style="font-size: 11px; padding: 0px 0px 0px 4px;" class="form-control colordobleclik" v-on:dblclick="ventanaCuenta" v-on:change = "buscarCta"  v-model="cuenta" autocomplete="off" style = "height: calc(1.5em + 0.4rem + 1px);">
                                </div>
                                <div class="col-md-5" style="padding: 2px">
                                    <input type="text" id="nombreCuenta" name="nombreCuenta" class="form-control" v-model='nombreCuenta' style = "height: calc(1.5em + 0.4rem + 1px);" readonly>
                                </div>

                                <div v-show = "cuentaConCpc != ''  && mostrarInversion" class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">CPC:</label>
                                </div>

                                <div v-show = "cuentaConCpc != ''  && mostrarInversion" class="col-md-1" style="padding: 2px">
                                    <input type="text" id="codigoCpc" name="codigoCpc" class="form-control colordobleclik" v-on:dblclick="ventanaCodigoCpc" v-on:change = "buscarCodigoCpc" v-model="codigoCpc" style = "height: calc(1.5em + 0.4rem + 1px);" autocomplete="off">
                                </div>
                                <div v-show = "cuentaConCpc != '' && mostrarInversion" class="col-md-3" style="padding: 2px">
                                    <input type="text" id="nombreCodigoCpc" name="nombreCodigoCpc" class="form-control" v-model='nombreCodigoCpc' style = "height: calc(1.5em + 0.4rem + 1px);" readonly>
                                </div>

                            </div>

                            <div class="row" style="border-radius:2px; background-color: #F6F6F6; ">

                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">DIVIPOLA:</label>
                                </div>

                                <div class="col-md-1" style="padding: 2px">
                                    <input type="text" id="divipola" name="divipola" style="font-size: 11px; padding: 0px 0px 0px 4px;" class="form-control colordobleclik" v-on:dblclick="ventanaDivipola" v-on:change = "buscarDivipola"  v-model="divipola" autocomplete="off" style = "height: calc(1.5em + 0.4rem + 1px);">
                                </div>
                                <div class="col-md-3" style="padding: 2px">
                                    <input type="text" id="nombreDivipola" name="nombreDivipola" class="form-control" v-model='nombreDivipola' style = "height: calc(1.5em + 0.4rem + 1px);" readonly>
                                </div>

                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">CHIP:</label>
                                </div>

                                <div class="col-md-1" style="padding: 2px">
                                    <input type="text" id="chip" name="chip" class="form-control colordobleclik" v-on:dblclick="ventanaChip" v-on:change = "buscarChip" v-model="chip" style = "height: calc(1.5em + 0.4rem + 1px);" autocomplete="off">
                                </div>
                                <div class="col-md-3" style="padding: 2px">
                                    <input type="text" id="nombreChip" name="nombreChip" class="form-control" v-model='nombreChip' style = "height: calc(1.5em + 0.4rem + 1px);" readonly>
                                </div>

                                <div class="col-md-2">
                                    <button type="button" class="btn btn-success btn-sm" v-on:click="agregarDetalle">Agregar Detalle</button>
                                </div>

                            </div>
                        </div>
                    </div>


                    <div class="row" style="margin: 10px -5px 0px; height:190px; width:99.6%; overflow-x:hidden;" >
                        <div class="col-12">
                            <table>
                                <thead>
                                    <tr>
                                        <td width="10%" class='titulos' style="font: 110% sans-serif; padding-left:2px; border-radius: 5px 0 0 0;">Tipo de gasto</td>
                                        <td width="10%" class='titulos' style="font: 110% sans-serif; ">Sec. Presupuestal</td>
                                        <td width="7%" class='titulos' style="font: 110% sans-serif; ">Medio pago</td>
                                        <td width="10%" class='titulos' style="font: 110% sans-serif; ">Vig. del gasto</td>
                                        <td width="10%" class='titulos' style="font: 110% sans-serif; ">Proyecto</td>
                                        <td width="10%" class='titulos' style="font: 110% sans-serif; ">Program&aacute;tico</td>
                                        <td width="20%" class='titulos' style="font: 110% sans-serif; ">Cuenta</td>
                                        <td width="15%" class='titulos' style="font: 110% sans-serif; ">Fuente</td>
                                        <td width="10%" class='titulos' style="font: 110% sans-serif; ">CPC</td>
                                        <td width="10%" class='titulos' style="font: 110% sans-serif; ">Divipola</td>
                                        <td width="10%" class='titulos' style="font: 110% sans-serif; ">CHIP</td>
                                        <td width="15%" class='titulos' style="font: 110% sans-serif; ">Valor</td>
                                        <td width="8%" class='titulos' style="font: 110% sans-serif; padding-right:5px;">Quitar</td>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                        $co ='zebra1';
                                        $co2='zebra2';
                                    ?>
                                    <tr v-for="detalle in detalles"  class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; height: 10px; cursor: pointer !important; style=\"cursor: hand\";'>
                                        <td style="font: 110% sans-serif; padding-left:10px">{{ detalle[0] }}</td>
                                        <td style="font: 110% sans-serif; padding-left:10px">{{ detalle[2] }}</td>
                                        <td style="font: 110% sans-serif; padding-left:10px">{{ detalle[3] }}</td>
                                        <td style="font: 110% sans-serif; padding-left:10px">{{ detalle[4] }} - {{ detalle[5] }}</td>
                                        <td style="font: 110% sans-serif; padding-left:10px">{{ detalle[6] }} - {{ detalle[7] }}</td>
                                        <td style="font: 110% sans-serif; padding-left:10px">{{ detalle[8] }} - {{ detalle[9] }}</td>
                                        <td style="font: 110% sans-serif; padding-left:10px">{{ detalle[10] }} - {{ detalle[11] }}</td>
                                        <td style="font: 110% sans-serif; padding-left:10px">{{ detalle[12] }}</td>
                                        <td style="font: 110% sans-serif; padding-left:10px">{{ detalle[14] }}</td>
                                        <td style="font: 110% sans-serif; padding-left:10px">{{ detalle[16] }}</td>
                                        <td style="font: 110% sans-serif; padding-left:10px">{{ detalle[17] }}</td>
                                        <td style="font: 110% sans-serif; padding-left:10px">{{ formatonumero(detalle[18]) }}</td>
                                        <td>
                                            <button type="button" class="btn btn-danger" v-on:click="eliminarDetalle(detalle)">Eliminar</button>
                                        </td>
                                        <?php
                                        $aux=$co;
                                        $co=$co2;
                                        $co2=$aux;
                                        ?>
                                    </tr>
                                </tbody>
                                <tfoot>
                                <tr class='saludo1'>
                                    <td colspan = '11' style='font-size:14px; text-align: center; color:gray !important; ' class='saludo1'>TOTAL:</td>   
                                    <td align="right" style='font-size:12px;'>  {{ formatonumero(totalCdp) }}</td>
                                    <td></td>
                                </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>


                    <div v-show="showModal_cuentas">
                        <transition name="modal">
                            <div class="modal-mask">
                                <div class="modal-wrapper">
                                    <div class="modal-dialog modal-lg" style = "max-width: 1200px !important;" role="document">
                                        <div class="modal-content"  style = "width: 1200px !important;" scrollable>
                                            <div class="modal-header">
                                                <h5 class="modal-title">Cuentas CCPET</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true" @click="showModal_cuentas = false">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <div style="margin: 2px 0 0 0;">
                                                    <div class="row" style="margin: 4px; border-radius:4px; background-color: #F6F6F6; ">
                                                        <div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                            <label for="">Cuenta:</label>
                                                        </div>
                                                        
                                                        <div class="col-md-6 col-md-offset-6" style="padding: 4px">
                                                            <input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo de la cuenta" style="font: sans-serif; " v-on:keyup="searchMonitorCuenta" v-model="searchCuenta.keywordCuenta">
                                                        </div>
                                                    </div>
                                                    <table>
                                                        <thead>
                                                            <tr>
                                                                <td width="20%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">Cuenta</td>
                                                                <td class='titulos' style="font: 120% sans-serif; ">Nombre</td>
                                                                <td width="20%" class='titulos' style="font: 120% sans-serif; ">Tipo</td>

                                                            </tr>
                                                        </thead>
                                                    </table>
                                                </div>
                                                <div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
                                                    <table class='inicio inicio--no-shadow'>
                                                        <tbody>
                                                            <?php
                                                                $co ='zebra1';
                                                                $co2='zebra2';
                                                            ?>
                                                            <tr v-for="cuenta in cuentasCcpet" v-on:click="seleccionarCuenta(cuenta)" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ cuenta[1] }}</td>
                                                                <td  style="font: 120% sans-serif; padding-left:10px">{{ cuenta[2] }}</td>
                                                                <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ cuenta[6] }}</td>
                                                                <?php
                                                                $aux=$co;
                                                                $co=$co2;
                                                                $co2=$aux;
                                                                ?>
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

                    <div v-show="showModal_proyectos">
                        <transition name="modal">
                            <div class="modal-mask">
                                <div class="modal-wrapper">
                                    <div class="modal-dialog modal-lg" style = "max-width: 1200px !important;" role="document">
                                        <div class="modal-content"  style = "width: 1200px !important;" scrollable>
                                            <div class="modal-header">
                                                <h5 class="modal-title">Proyectos de inversion </h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true" @click="showModal_proyectos = false">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <div style="margin: 2px 0 0 0;">
                                                    <div class="row" style="margin: 4px; border-radius:4px; background-color: #F6F6F6; ">
                                                        <div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                            <label for="">Proyecto:</label>
                                                        </div>
                                                        
                                                        <div class="col-md-6 col-md-offset-6" style="padding: 4px">
                                                            <input type="text" class="form-control" placeholder="Buscar por nombre o BPIM" style="font: sans-serif; " v-on:keyup="searchMonitorProyecto" v-model="searchProyecto.keywordProyecto">
                                                        </div>
                                                    </div>
                                                    <table>
                                                        <thead>
                                                            <tr>
                                                                <td width="20%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">BPIM</td>
                                                                <td class='titulos' style="font: 120% sans-serif; ">Nombre</td>
                                                            </tr>
                                                        </thead>
                                                    </table>
                                                </div>
                                                <div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
                                                    <table class='inicio inicio--no-shadow'>
                                                        <tbody>
                                                            <?php
                                                                $co ='zebra1';
                                                                $co2='zebra2';
                                                            ?>
                                                            <tr v-for="proyecto in proyectos" v-on:click="seleccionarProyecto(proyecto)" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ proyecto[2] }}</td>
                                                                <td  style="font: 120% sans-serif; padding-left:10px">{{ proyecto[4] }}</td>
                                                                <?php
                                                                $aux=$co;
                                                                $co=$co2;
                                                                $co2=$aux;
                                                                ?>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" @click="showModal_proyectos = false">Cerrar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </transition>
                    </div>

                    <div v-show="showModal_programatico">
                        <transition name="modal">
                            <div class="modal-mask">
                                <div class="modal-wrapper">
                                    <div class="modal-dialog modal-lg" style = "max-width: 1200px !important;" role="document">
                                        <div class="modal-content"  style = "width: 1200px !important;" scrollable>
                                            <div class="modal-header">
                                                <h5 class="modal-title">Program&aacute;tico </h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true" @click="showModal_programatico = false">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <div style="margin: 2px 0 0 0;">
                                                    <div class="row" style="margin: 4px; border-radius:4px; background-color: #F6F6F6; ">
                                                        
                                                    </div>
                                                    <table>
                                                        <thead>
                                                            <tr>
                                                                <td width="20%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">Program&aacute;tico</td>
                                                                <td class='titulos' style="font: 120% sans-serif; ">Nombre</td>
                                                            </tr>
                                                        </thead>
                                                    </table>
                                                </div>
                                                <div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
                                                    <table class='inicio inicio--no-shadow'>
                                                        <tbody>
                                                            <?php
                                                                $co ='zebra1';
                                                                $co2='zebra2';
                                                            ?>
                                                            <tr v-for="programatico in programaticos" v-on:click="seleccionarProgramatico(programatico)" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ programatico[0] }}</td>
                                                                <td  style="font: 120% sans-serif; padding-left:10px">{{ programatico[1] }}</td>
                                                                <?php
                                                                $aux=$co;
                                                                $co=$co2;
                                                                $co2=$aux;
                                                                ?>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" @click="showModal_programatico = false">Cerrar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </transition>
                    </div>


                    <div v-show="showModal_fuentes">
                        <transition name="modal">
                            <div class="modal-mask">
                                <div class="modal-wrapper">
                                    <div class="modal-dialog modal-lg" style = "max-width: 1200px !important;" role="document">
                                        <div class="modal-content"  style = "width: 1200px !important;" scrollable>
                                            <div class="modal-header">
                                                <h5 class="modal-title">Fuentes CUIPO</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true" @click="showModal_fuentes = false">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <div style="margin: 2px 0 0 0;">
                                                    <div class="row" style="margin: 4px; border-radius:4px; background-color: #F6F6F6; ">
                                                        <div class="col-md-3" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                            <label for="">C&oacute;digo o nombre:</label>
                                                        </div>
                                                        
                                                        <div class="col-md-6 col-md-offset-6" style="padding: 4px">
                                                            <input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo de la fuente" style="font: sans-serif; " v-on:keyup="searchMonitorFuente" v-model="searchFuente.keywordFuente">
                                                        </div>
                                                    </div>
                                                    <table>
                                                        <thead>
                                                            <tr>
                                                                <td width="20%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">Fuente</td>
                                                                <td class='titulos' style="font: 120% sans-serif; ">Nombre</td>

                                                            </tr>
                                                        </thead>
                                                    </table>
                                                </div>
                                                <div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
                                                    <table class='inicio inicio--no-shadow'>
                                                        <tbody>
                                                            <?php
                                                                $co ='zebra1';
                                                                $co2='zebra2';
                                                            ?>
                                                            <tr v-for="fuente in fuentesCuipo" v-on:click="seleccionarFuente(fuente)" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ fuente[0] }}</td>
                                                                <td  style="font: 120% sans-serif; padding-left:10px">{{ fuente[1] }}</td>
                                                                <?php
                                                                $aux=$co;
                                                                $co=$co2;
                                                                $co2=$aux;
                                                                ?>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" @click="showModal_fuentes = false">Cerrar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </transition>
                    </div>

                    <div v-show="showModal_divipola">
                        <transition name="modal">
                            <div class="modal-mask">
                                <div class="modal-wrapper">
                                    <div class="modal-dialog modal-lg" style = "max-width: 1200px !important;" role="document">
                                        <div class="modal-content"  style = "width: 1200px !important;" scrollable>
                                            <div class="modal-header">
                                                <h5 class="modal-title">DIVIPOLA</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true" @click="showModal_divipola = false">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <div style="margin: 2px 0 0 0;">
                                                    <div class="row" style="margin: 4px; border-radius:4px; background-color: #F6F6F6; ">
                                                        <div class="col-md-3" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                            <label for="">C&oacute;digo o nombre:</label>
                                                        </div>
                                                        
                                                        <div class="col-md-6 col-md-offset-6" style="padding: 4px">
                                                            <input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo divipola" style="font: sans-serif; " v-on:keyup="searchMonitorDivipola" v-model="searchDivipola.keywordDivipola">
                                                        </div>
                                                    </div>
                                                    <table>
                                                        <thead>
                                                            <tr>
                                                                <td width="20%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">C&oacute;digo</td>
                                                                <td class='titulos' style="font: 120% sans-serif; ">Nombre</td>

                                                            </tr>
                                                        </thead>
                                                    </table>
                                                </div>
                                                <div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
                                                    <table class='inicio inicio--no-shadow'>
                                                        <tbody>
                                                            <?php
                                                                $co ='zebra1';
                                                                $co2='zebra2';
                                                            ?>
                                                            <tr v-for="divipola in divipolas" v-on:click="seleccionarDivipola(divipola)" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ divipola[0] }}</td>
                                                                <td  style="font: 120% sans-serif; padding-left:10px">{{ divipola[1] }}</td>
                                                                <?php
                                                                $aux=$co;
                                                                $co=$co2;
                                                                $co2=$aux;
                                                                ?>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" @click="showModal_divipola = false">Cerrar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </transition>
                    </div>

                    <div v-show="showModal_chips">
                        <transition name="modal">
                            <div class="modal-mask">
                                <div class="modal-wrapper">
                                    <div class="modal-dialog modal-lg" style = "max-width: 1200px !important;" role="document">
                                        <div class="modal-content"  style = "width: 1200px !important;" scrollable>
                                            <div class="modal-header">
                                                <h5 class="modal-title">CHIP</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true" @click="showModal_chips = false">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <div style="margin: 2px 0 0 0;">
                                                    <div class="row" style="margin: 4px; border-radius:4px; background-color: #F6F6F6; ">
                                                        <div class="col-md-3" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                            <label for="">C&oacute;digo o nombre:</label>
                                                        </div>
                                                        
                                                        <div class="col-md-6 col-md-offset-6" style="padding: 4px">
                                                            <input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo CHIP" style="font: sans-serif; " v-on:keyup="searchMonitorChip" v-model="searchChip.keywordChip">
                                                        </div>
                                                    </div>
                                                    <table>
                                                        <thead>
                                                            <tr>
                                                                <td width="20%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">C&oacute;digo</td>
                                                                <td class='titulos' style="font: 120% sans-serif; ">Nombre</td>

                                                            </tr>
                                                        </thead>
                                                    </table>
                                                </div>
                                                <div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
                                                    <table class='inicio inicio--no-shadow'>
                                                        <tbody>
                                                            <?php
                                                                $co ='zebra1';
                                                                $co2='zebra2';
                                                            ?>
                                                            <tr v-for="chip in chips" v-on:click="seleccionarChip(chip)" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ chip[0] }}</td>
                                                                <td  style="font: 120% sans-serif; padding-left:10px">{{ chip[1] }}</td>
                                                                <?php
                                                                $aux=$co;
                                                                $co=$co2;
                                                                $co2=$aux;
                                                                ?>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" @click="showModal_chips = false">Cerrar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </transition>
                    </div>

                    <div v-show="showModal_bienes_transportables">
                        <transition name="modal">
                            <div class="modal-mask">
                                <div class="modal-wrapper">
                                    <div class="modal-dialog modal-lg" style = "max-width: 1200px !important;" role="document">
                                        <div class="modal-content"  style = "width: 1200px !important;" scrollable>
                                            <span id="start_page"> </span>
                                            <div class="modal-header">
                                                <div class="row">
                                                    <div class="col-12">
                                                        <h5 class="modal-title">Clasificador Bienes transportables Sec. 0-4</h5>
                                                    </div> 
                                                </div>
                                                
                                                
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true" @click="showModal_bienes_transportables = false">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <div v-show="mostrarDivision">
                                                    <div class="row" style="margin: 2px 0 0 0; border-radius: 5px !important; border-radius:4px; background-color: #E1E2E2; ">
                                                        <div class="col-md-3" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                            <label for="">Buscar Producto:</label>
                                                        </div>
                                                        
                                                        <div class="col-md-6" style="padding: 4px">
                                                            <input type="text" class="form-control" style="height: auto; border-radius:2px;" placeholder="Ej: 1800001" v-on:keyup.enter="buscarGeneral"  v-model="searchGeneral.keywordGeneral">
                                                        </div>
                                                        <div class="col-md-2 col-sm-4 col-md-offset-1" style="padding: 4px">
                                                            <button type="submit" class="btn btn-dark" value="Buscar" style="height: auto; border-radius:5px;" v-on:click="buscarGeneral">Buscar</button>
                                                        </div>
                                                    </div>
                                                    <div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
                                                        <table class='inicio inicio--no-shadow'>
                                                            <tbody>
                                                                <?php
                                                                    $co ='zebra1';
                                                                    $co2='zebra2';
                                                                ?>
                                                                <tr v-for="division in divisiones" v-on:click="buscarGrupo(division)" v-bind:class="division[0] === division_p ? 'background_active_color' : ''" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                    <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ division[0] }}</td>
                                                                    <td width="80%" style="font: 120% sans-serif; padding-left:10px">{{ division[1] }}</td>

                                                                    <?php
                                                                    $aux=$co;
                                                                    $co=$co2;
                                                                    $co2=$aux;
                                                                    ?>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                                <div v-show="mostrarGrupo">
                                                    <div style="margin: 2px 0 0 0;">
                                                        <div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
                                                            <div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                                <label for="">Grupos:</label>
                                                            </div>
                                                            
                                                            <div class="col-md-6 col-md-offset-6" style="padding: 4px">
                                                                <input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo de grupo" v-on:keyup="searchMonitorGrupos" v-model="searchGrupo.keywordGrupo">
                                                            </div>
                                                        </div>
                                                        <table>
                                                            <thead>
                                                                <tr>
                                                                    <td width="20%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">C&oacute;digo</td>
                                                                    <td width="80%" class='titulos' style="font: 120% sans-serif; ">Nombre</td>
                                                                </tr>
                                                            </thead>
                                                        </table>
                                                    </div>
                                                    <div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
                                                        <table class='inicio inicio--no-shadow'>
                                                            <tbody>
                                                                <?php
                                                                    $co ='zebra1';
                                                                    $co2='zebra2';
                                                                ?>
                                                                <tr v-for="grupo in grupos" v-on:click="buscarClase(grupo)"  v-bind:class="grupo[0] === grupo_p ? 'background_active_color' : ''" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                    <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ grupo[0] }}</td>
                                                                    <td width="80%" style="font: 120% sans-serif; padding-left:10px">{{ grupo[1] }}</td>

                                                                    <?php
                                                                    $aux=$co;
                                                                    $co=$co2;
                                                                    $co2=$aux;
                                                                    ?>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                                <div v-show="mostrarClase">
                                                    <div style="margin: 2px 0 0 0;">
                                                        <div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
                                                            <div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                                <label for="">Clases:</label>
                                                            </div>
                                                            
                                                            <div class="col-md-6 col-md-offset-6" style="padding: 4px">
                                                                <input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo de clase" v-on:keyup="searchMonitorClases" v-model="searchClase.keywordClase">
                                                            </div>
                                                        </div>
                                                        <table>
                                                            <thead>
                                                                <tr>
                                                                    <td width="20%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">C&oacute;digo</td>
                                                                    <td width="80%" class='titulos' style="font: 120% sans-serif; ">Nombre</td>
                                                                </tr>
                                                            </thead>
                                                        </table>
                                                    </div>
                                                    <div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
                                                        <table class='inicio inicio--no-shadow'>
                                                            <tbody>
                                                                <?php
                                                                    $co ='zebra1';
                                                                    $co2='zebra2';
                                                                ?>
                                                                <tr v-for="clase in clases" v-on:click="buscarSubclase(clase)"  v-bind:class="clase[0] === clase_p ? 'background_active_color' : ''" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                    <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ clase[0] }}</td>
                                                                    <td width="80%" style="font: 120% sans-serif; padding-left:10px">{{ clase[1] }}</td>

                                                                    <?php
                                                                    $aux=$co;
                                                                    $co=$co2;
                                                                    $co2=$aux;
                                                                    ?>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                                <div v-show="mostrarSubClase">
                                                    <div style="margin: 2px 0 0 0;">
                                                        <div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
                                                            <div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                                <label for="">Subclase:</label>
                                                            </div>
                                                            
                                                            <div class="col-md-6 col-md-offset-6" style="padding: 4px">
                                                                <input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo de subclase" v-on:keyup="searchMonitorSubClases" v-model="searchSubClase.keywordSubClase">
                                                            </div>
                                                        </div>
                                                        <table>
                                                            <thead>
                                                                <tr>
                                                                    <td width="20%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">C&oacute;digo</td>
                                                                    <td width="30%" class='titulos' style="font: 120% sans-serif; ">Nombre</td>
                                                                    <td width="15%" class='titulos' style="font: 120% sans-serif; ">CIIU Rev. 4 A.C. </td>
                                                                    <td width="25%" class='titulos' style="font: 120% sans-serif; ">Sistema Armonizado 2012</td>
                                                                    <td width="10%" class='titulos' style="font: 120% sans-serif; ">CPC 2 A.C.</td>
                                                                </tr>
                                                            </thead>
                                                        </table>
                                                    </div>
                                                    <div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
                                                        <table class='inicio inicio--no-shadow'>
                                                            <tbody>
                                                                <?php
                                                                    $co ='zebra1';
                                                                    $co2='zebra2';
                                                                ?>
                                                                <tr v-for="subclase in subClases" v-on:click="seleccionarSublaseProducto(subclase)"  v-bind:class="subclase[0] === subClase_p ? 'background_active_color' : ''" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                    <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ subclase[0] }}</td>
                                                                    <td width="30%" style="font: 120% sans-serif; padding-left:10px">{{ subclase[1] }}</td>
                                                                    <td width="15%" style="font: 120% sans-serif; padding-left:10px">{{ subclase[2] }}</td>
                                                                    <td width="25%" style="font: 120% sans-serif; padding-left:10px">{{ subclase[3] }}</td>
                                                                    <td width="10%" style="font: 120% sans-serif; padding-left:10px">{{ subclase[4] }}</td>

                                                                    <?php
                                                                    $aux=$co;
                                                                    $co=$co2;
                                                                    $co2=$aux;
                                                                    ?>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                                <div v-show="mostrarSubClaseProducto">
                                                    <div style="margin: 2px 0 0 0;">
                                                        <div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
                                                            <div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                                <label for="">Producto:</label>
                                                            </div>
                                                        </div>
                                                        <table>
                                                            <thead>
                                                                <tr>
                                                                    <td width="20%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">Subclase</td>
                                                                    <td width="60%" class='titulos' style="font: 120% sans-serif; ">Titulo</td>
                                                                    <td width="20%" class='titulos' style="font: 120% sans-serif; ">Ud </td>
                                                                </tr>
                                                            </thead>
                                                        </table>
                                                    </div>
                                                    <div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 100px; overflow: scroll; overflow-x: hidden; background: white; ">
                                                        <table class='inicio inicio--no-shadow'>
                                                            <tbody>
                                                                <tr v-for="subclase in subClases_captura" v-on:click="seleccionarBienes(subclase)"  
                                                                v-on:dblclick="seleccionarCpc"
                                                                v-bind:class="subclase[0] === subClase_p ? 'background_active_color' : ''" style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                    <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ subclase[0] }}</td>
                                                                    <td width="60%" style="font: 120% sans-serif; padding-left:10px">{{ subclase[1] }}</td>
                                                                    <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ subclase[2] }}</td>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                                <span id="end_page"> </span>
                                            </div>
                                            
                                            
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-primary" v-on:click="seleccionarCpc">Seleccionar Producto</button>
                                                <button type="button" class="btn btn-secondary" @click="showModal_bienes_transportables = false">Cerrar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </transition>
                    </div>

                    <div v-show="showModal_servicios">
                        <transition name="modal">
                            <div class="modal-mask">
                                <div class="modal-wrapper">
                                    <div class="modal-dialog modal-lg" style = "max-width: 1200px !important;" role="document">
                                        <div class="modal-content"  style = "width: 1200px !important;" scrollable>
                                            <div class="modal-header">
                                                <div class="row">
                                                    <div class="col-12">
                                                        <h5 class="modal-title">Clasificador Servicios Sec. 5-9</h5>
                                                    </div> 
                                                </div>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true" @click="showModal_servicios = false">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                
                                                <div v-show="mostrarDivisionServicios">
                                                    <div style="margin: 2px 0 0 0;">
                                                        <div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
                                                            <div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                                <label for="">Divisi&oacute;n:</label>
                                                            </div>
                                                            
                                                            <div class="col-md-6 col-md-offset-6" style="padding: 4px">
                                                                <input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo de divisi&oacute;n" v-on:keyup.enter="buscarGeneral2" v-model="searchGeneral2.keywordGeneral">
                                                            </div>
                                                            <div class="col-md-2 col-sm-4 col-md-offset-1" style="padding: 4px">
                                                                <button type="submit" class="btn btn-dark" value="Buscar" style="height: auto; border-radius:5px;" v-on:click="buscarGeneral2">Buscar</button>
                                                            </div>
                                                        </div>
                                                        <table>
                                                            <thead>
                                                                <tr>
                                                                    <td width="20%" class='titulos' style="font: 120% sans-serif; border-radius: 5px 0 0 0;">C&oacute;digo</td>
                                                                    <td width="80%" class='titulos' style="font: 120% sans-serif;">Nombre</td>
                                                                </tr>
                                                            </thead>
                                                        </table>
                                                    </div>
                                                    <div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
                                                        <table class='inicio inicio--no-shadow'>
                                                            <tbody>
                                                                <?php
                                                                    $co ='zebra1';
                                                                    $co2='zebra2';
                                                                ?>
                                                                <tr v-for="division in divisionesServicios" v-on:click="buscarGrupoServicios(division)" v-bind:class="division[0] === divisionServicios_p ? 'background_active_color' : ''" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                    <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ division[0] }}</td>
                                                                    <td width="80%" style="font: 120% sans-serif; padding-left:10px">{{ division[1] }}</td>

                                                                    <?php
                                                                    $aux=$co;
                                                                    $co=$co2;
                                                                    $co2=$aux;
                                                                    ?>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                                <div v-show="mostrarGrupoServicios">
                                                    <div style="margin: 2px 0 0 0;">
                                                        <div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
                                                            <div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                                <label for="">Grupos:</label>
                                                            </div>
                                                            
                                                            <div class="col-md-6 col-md-offset-6" style="padding: 4px">
                                                                <input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo de grupo" v-on:keyup="searchMonitorGrupos" v-model="searchGrupoServicios.keywordGrupoServicios">
                                                            </div>
                                                        </div>
                                                        <table>
                                                            <thead>
                                                                <tr>
                                                                    <td width="20%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">C&oacute;digo</td>
                                                                    <td width="80%" class='titulos' style="font: 120% sans-serif; ">Nombre</td>
                                                                </tr>
                                                            </thead>
                                                        </table>
                                                    </div>
                                                    <div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
                                                        <table class='inicio inicio--no-shadow'>
                                                            <tbody>
                                                                <?php
                                                                    $co ='zebra1';
                                                                    $co2='zebra2';
                                                                ?>
                                                                <tr v-for="grupo in gruposServicios" v-on:click="buscarClaseServicios(grupo)"  v-bind:class="grupo[0] === grupoServicios_p ? 'background_active_color' : ''" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                    <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ grupo[0] }}</td>
                                                                    <td width="80%" style="font: 120% sans-serif; padding-left:10px">{{ grupo[1] }}</td>

                                                                    <?php
                                                                    $aux=$co;
                                                                    $co=$co2;
                                                                    $co2=$aux;
                                                                    ?>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                                <div v-show="mostrarClaseServicios">
                                                    <div style="margin: 2px 0 0 0;">
                                                        <div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
                                                            <div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                                <label for="">Clases:</label>
                                                            </div>
                                                            
                                                            <div class="col-md-6 col-md-offset-6" style="padding: 4px">
                                                                <input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo de clase" v-on:keyup="searchMonitorClases" v-model="searchClaseServicios.keywordClaseServicios">
                                                            </div>
                                                        </div>
                                                        <table>
                                                            <thead>
                                                                <tr>
                                                                    <td width="20%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">C&oacute;digo</td>
                                                                    <td width="80%" class='titulos' style="font: 120% sans-serif; ">Nombre</td>
                                                                </tr>
                                                            </thead>
                                                        </table>
                                                    </div>
                                                    <div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
                                                        <table class='inicio inicio--no-shadow'>
                                                            <tbody>
                                                                <?php
                                                                    $co ='zebra1';
                                                                    $co2='zebra2';
                                                                ?>
                                                                <tr v-for="clase in clasesServicios" v-on:click="buscarSubclaseServicios(clase)"  v-bind:class="clase[0] === claseServicios_p ? 'background_active_color' : ''" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                    <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ clase[0] }}</td>
                                                                    <td width="80%" style="font: 120% sans-serif; padding-left:10px">{{ clase[1] }}</td>

                                                                    <?php
                                                                    $aux=$co;
                                                                    $co=$co2;
                                                                    $co2=$aux;
                                                                    ?>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                                <div v-show="mostrarSubClaseServicios">
                                                    <div style="margin: 2px 0 0 0;">
                                                        <div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
                                                            <div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                                <label for="">Subclase:</label>
                                                            </div>
                                                            
                                                            <div class="col-md-6 col-md-offset-6" style="padding: 4px">
                                                                <input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo de subclase" v-on:keyup="searchMonitorSubClases" v-model="searchSubClase.keywordSubClase">
                                                            </div>
                                                        </div>
                                                        <table>
                                                            <thead>
                                                                <tr>
                                                                    <td width="20%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">C&oacute;digo</td>
                                                                    <td width="30%" class='titulos' style="font: 120% sans-serif; ">Nombre</td>
                                                                    <td width="15%" class='titulos' style="font: 120% sans-serif; ">CIIU Rev. 4 A.C. </td>
                                                                    <td width="25%" class='titulos' style="font: 120% sans-serif; ">Sistema Armonizado 2012</td>
                                                                    <td width="10%" class='titulos' style="font: 120% sans-serif; ">CPC 2 A.C.</td>
                                                                </tr>
                                                            </thead>
                                                        </table>
                                                    </div>
                                                    <div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
                                                        <table class='inicio inicio--no-shadow'>
                                                            <tbody>
                                                                <?php
                                                                    $co ='zebra1';
                                                                    $co2='zebra2';
                                                                ?>
                                                                <tr v-for="subclase in subClasesServicios" v-on:click="seleccionarServicios(subclase)"  
                                                                v-on:dblclick="seleccionarServicioCpc"
                                                                v-bind:class="subclase[0] === subClaseServicios_p ? 'background_active_color' : ''" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                    <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ subclase[0] }}</td>
                                                                    <td width="30%" style="font: 120% sans-serif; padding-left:10px">{{ subclase[1] }}</td>
                                                                    <td width="15%" style="font: 120% sans-serif; padding-left:10px">{{ subclase[2] }}</td>
                                                                    <td width="25%" style="font: 120% sans-serif; padding-left:10px">{{ subclase[3] }}</td>
                                                                    <td width="10%" style="font: 120% sans-serif; padding-left:10px">{{ subclase[4] }}</td>

                                                                    <?php
                                                                    $aux=$co;
                                                                    $co=$co2;
                                                                    $co2=$aux;
                                                                    ?>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                                <span id="end_page_servicios"> </span>
                                            </div>
                                            
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-primary" v-on:click="seleccionarServicioCpc">Seleccionar servicio</button>
                                                <button type="button" class="btn btn-secondary" @click="showModal_servicios = false">Cerrar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </transition>
                    </div>

                </div>

                <div v-show = "mostrarReversionCdp">
                    <article>
                        <table class="inicio ancho">
                            <tr>
                                <td class="titulos" colspan="7" >Reversar documento CDP</td>
                                <td class="cerrar" style="width:7%" onClick="location.href='ccp-principal.php'">Cerrar</td>
                            </tr>

                            <tr>
                                <td class = "textoNewR"  style = "width: 8%;">
                                    <label class="labelR">
                                        Fecha Rev:
                                    </label>
                                </td>
                                <td  style = "width: 10%;">
                                    <input type="text" style = "width: 80%;" name="fechaRev" value="<?php echo $_POST['fechaRev']?>" onKeyUp="return tabular(event,this)" id="fc_1198971545" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" autocomplete="off" onChange="" readonly>
                                </td>

                                <td class="textoNewR" style = "width: 8%;">
                                    <label class="labelR">N° CDP:</label>
                                </td>
                                <td  style = "width: 10%;">
                                    <input type="text"  style = "width: 80%;" class="colordobleclik" v-model = "numCdpRev" @dblclick="ventanaCdpRev" @change="validarCdpRev">
                                </td>
                                
                                <td class = "textoNewR"  style = "width: 8%;">
                                    <label class="labelR">
                                        Descripci&oacute;n:
                                    </label> 
                                </td>
                                <td>
                                    <input type="text" style = "width: 100%;" v-model = "descripcionRev">
                                </td>
                            </tr>

                            <tr>
                                <td class="textoNewR">
                                    <label class="labelR">
                                        Fecha CDP:
                                    </label>
                                </td>
                                <td>
                                    <input type="text" v-model = "fechaCdp" style = "width: 80%" readonly>
                                </td>
                                <td class="textoNewR">
                                    <label class="labelR">
                                        Solicita:
                                    </label>
                                </td>
                                <td colspan="3">
                                    <input type="text" v-model = "solicitaCdp" style = "width: 100%;" readonly>
                                </td>
                            </tr>

                            <tr>
                                <td class="textoNewR">
                                    <label class="labelR">
                                        Objeto:
                                    </label>
                                </td>
                                <td colspan = "5">
                                    <input type="text" v-model = "objetoCdp" style = "width: 100%;" readonly>
                                </td>
                            </tr>
                        </table>

                        <div class='subpantalla' style='height:56vh; margin-top:0px; overflow:hidden'>
                            <table class='tablamvR' id="tableId">
                                <thead>
                                    <tr style="text-align:Center;">
                                        <th class="titulosnew00" style="width:7%;">Tipo de gasto</th>
                                        <th class="titulosnew00" style="width:8%;">Sec. Presupuestal</th>
                                        <th class="titulosnew00" style="width:7%;">Medio pago</th>
                                        <th class="titulosnew00" style="width:7%;">Vig. del gasto</th>
                                        <th class="titulosnew00" style="width:7%;">Proyecto</th>
                                        <th class="titulosnew00" style="width:7%;">Programático</th>
                                        <th class="titulosnew00">Cuenta</th>
                                        <th class="titulosnew00" style="width:15%;">CPC</th>
                                        <th class="titulosnew00" style="width:8%;">Divipola</th>
                                        <th class="titulosnew00" style="width:8%;">CHIP</th>
                                        <th class="titulosnew00" style="width:8%;">Saldo</th>
                                        <th style="width:1%;"></th> 
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(row,index) in detallesRev" :key="index" v-bind:class="[index % 2 ? 'contenidonew00' : 'contenidonew01']">
                                        <td style="width:7%;">{{ row[18] }}</td>
                                        <td style="width:8%;">{{ row[17] }}</td>
                                        <td style="width:7%;">{{ row[12] }}</td>
                                        <td style="width:7%;">{{ row[14] }}</td>
                                        <td style="width:7%;">{{ row[16] }}</td>
                                        <td style="width:7%;">{{ row[11] }}</td>
                                        <td>{{ row[3] }}</td>
                                        <td style="width:15%;">{{ row[4] }}</td>
                                        <td style="width:8%;">{{ row[19] }}</td>
                                        <td style="width:8%;">{{ row[20] }}</td>
                                        <td style="width:8%; text-align: right;">{{ formatonumero(valorRev[index]) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </article>

                    <div v-show="showModal_cdps_rev">
                        <transition name="modal">
                            <div class="modal-mask">
                                <div class="modal-wrapper">
                                    <div class="modal-dialog modal-lg" style = "max-width: 1200px !important;" role="document">
                                        <div class="modal-content"  style = "width: 1200px !important;" scrollable>
                                            <div class="modal-header">
                                                <h5 class="modal-title">Cdps con saldo</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true" @click="showModal_cdps_rev = false">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <div style="margin: 2px 0 0 0;">
                                                    <div class="row" style="margin: 4px; border-radius:4px; background-color: #F6F6F6; ">
                                                        <!-- <div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                            <label for="">Cdp:</label>
                                                        </div>
                                                        
                                                        <div class="col-md-6 col-md-offset-6" style="padding: 4px">
                                                            <input type="text" class="form-control" placeholder="Buscar por objeto o numero de CDP" style="font: sans-serif; " v-on:keyup="searchMonitorCdpRev" v-model="searchCdpRev.keywordCdpRev">
                                                        </div> -->
                                                    </div>
                                                    <table>
                                                        <thead>
                                                            <tr>
                                                                <td width="10%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">CDP</td>
                                                                <td class='titulos' style="font: 120% sans-serif; ">Objeto</td>
                                                                <td width="15%" class='titulos' style="font: 120% sans-serif; ">Saldo</td>
                                                            </tr>
                                                        </thead>
                                                    </table>
                                                </div>
                                                <div style="margin: 2px 0 0 0; border-radius: 0 0 0 6px; height: 200px; overflow: scroll; overflow-x: hidden; background: white; ">
                                                    <table class='inicio inicio--no-shadow'>
                                                        <tbody>
                                                            <?php
                                                                $co ='zebra1';
                                                                $co2='zebra2';
                                                            ?>
                                                            <tr v-for="cdp in cdps_rev" v-on:click="seleccionarCdpRev(cdp)" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                <td width="10%" style="font: 120% sans-serif; padding-left:10px">{{ cdp[0] }}</td>
                                                                <td  style="font: 120% sans-serif; padding-left:10px">{{ cdp[2] }}</td>
                                                                
                                                                <td width="15%" style="font: 120% sans-serif; padding-left:10px">{{ formatonumero(cdp[3]) }}</td>
                                                                <?php
                                                                $aux=$co;
                                                                $co=$co2;
                                                                $co2=$aux;
                                                                ?>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" @click="showModal_cdps_rev = false">Cerrar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </transition>
                    </div>

                </div>

            </div>
        </div>
        <!-- <script>
            import VueSweetalert2 from 'node_modules/vue-sweetalert2';
        </script> -->
        <!-- <script src="node_modules/sweetalert2.all.min.js"></script> -->
        <!-- <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script> -->
        <!-- <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script> -->

        <!-- <script src="https://unpkg.com/vue-swal"></script> -->
        
        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script src="vue/presupuesto_ccp/ccp-cdpbasico.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
        <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">

    </body>
</html> 