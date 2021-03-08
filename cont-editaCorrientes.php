<?php
	require 'comun.inc';
	require 'funciones.inc';
	session_start();
	$linkbd=conectar_bd();
    $linkbdV2=conectar_v7();
	cargarcodigopag($_GET[codpag],$_SESSION['nivel']);
	header('Cache-control: private'); // Arregla IE 6
	date_default_timezone_set('America/Bogota');
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Contabilidad</title>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <link href="css/css3.css" rel="stylesheet" type="text/css" />
        <script type="text/javascript" src="css/programas.js"></script>
		<script type="text/javascript" src="css/calendario.js"></script>
		<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js"></script>

        <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" integrity="sha384-9aIt2nRpC12Uk9gS9baDl411NQApFmC26EwAOH8WgZl5MYYxFfc+NcPb1dKGj7Sk" crossorigin="anonymous">

        <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
        <script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>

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

            .selectAltura {
                display:block;
                height:50px;
                width:200px;
            }

        </style>

		<?php titlepag();?>
    </head>
    <body>
        <div class="subpantalla" style="height:640px; width:99.6%; overflow:hidden;">
            <div id="myapp" style="height:inherit;">
            
                <div class="row">
                    <table>
                        <tr><script>barra_imagenes("cont");</script><?php cuadro_titulos();?></tr>
                        <tr><?php menu_desplegable("cont");?></tr>
                        <tr>
                            <td colspan="3" class="cinta" style="padding-left: 30px; padding-top: 5px;" >
                                <a href="cont-creaCorrientes.php" class="mgbt"><img src="imagenes/add.png" title="Nuevo"/></a>
                                <a href="#"  v-on:Click="guardar()" class="mgbt"><img src="imagenes/guarda.png" title="Guardar"/></a>
                                <a href="cont-buscaCorrientes.php" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>
                                <a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
                                <a href="#" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva Ventana"></a>
                                <a href="cont-buscaCorrientes.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="row">
					<div class="col-12">
						<h5 style="padding-left:30px; padding-top:5px; padding-bottom:5px; background-color: #559CFC">Gastos de Transferencias Corrientes</h5>
					</div>
				</div>
                
                <div class="row" style="margin: 1px 10px 0px">
					<div class="col-12">
						<div class="row" style="border-radius:2px; background-color: #E1E2E2; ">
							<div class="col-md-1" style="display: grid; align-content:center;">
								<label for="" style="margin-bottom: 0; font-weight: bold">Codigo:</label>
							</div>
							<div class="col-md-1" style="padding: 4px">
                                <a href="#" v-on:click="changePage( paginaActual - 1)" ><img src="imagenes/back.png"></a>
                                <input type="text" id="numero" name="numero" class="form-control" v-model="codigoMostrar" style="display: inline; width: 60%;" disabled>
                                <a href="#" v-on:click="changePage( paginaActual + 1)" ><img src="imagenes/next.png"></a> 
                                <input type="hidden" v-model="paginaActual"/>
							</div>
                            <div class="col-md-1" style="display: grid; align-content:center;">
								<label for="" style="margin-bottom: 0; font-weight: bold">Nombre: </label>
							</div>
							<div class="col-md-7" style="padding: 4px">
                                <input type="text" id="nombreMostrar" name="nombreMostrar" class="form-control" v-model='nombreMostrar'>
							</div>

                            <div class="col-md-1" style="display: grid; align-content:center;">
								<label for="" style="margin-bottom: 0; font-weight: bold">Tipo: </label>
							</div>
							<div class="col-md-1" style="display: grid; align-content:center;">
                                <input name="tipo" v-model="tipo" class="form-control" type = "text" disabled>
                                <input name="tipogf" v-model="tipogf"  type="hidden">
							</div>
						</div>
					</div>
				</div>
                <div class="row" style="margin: 1px 10px 0px">
                    <div class="col-12">
                        <div class="row" style="border-radius:2px; background-color: #E1E2E2; ">
                            <div class="col-md-3" style="padding: 10px">
                                <div class="form-check form-check-inline" style = "margin-left:5px; margin-bottom: 0;">
                                    <label for="" style="font-weight: bold; margin-bottom: 0;" >Correlacion: </label>

                                    <input class="form-check-input" type="radio" name="inlineRadioOptions" id="inlineRadio1" style="margin-left:20px;" v-on:click="checkCorrelacion($event)" v-model="correlacion" value="principal">

                                    <label class="form-check-label" for="inlineRadio1">Principal</label>
                                
                                    <input class="form-check-input" type="radio" name="inlineRadioOptions" id="inlineRadio2" style="margin-left:20px;" v-on:click="checkCorrelacion($event)" v-model="correlacion" value="asociado">

                                    <label class="form-check-label" for="inlineRadio2">Asociado</label>

                                    <input class="form-check-input" type="hidden" name="inlineRadioOptions" id="inlineRadio3" style="margin-left:20px;" v-model="correlacion" value="">
                                </div>
                            </div>

                            <div v-if="correlacion == 'asociado'" class="col-md-3" style="padding: 4px">
                                <select v-model="conceptoContableHermano" v-on:click="console.log(app.conceptoContableHermano);" class="form-control select">
                                    <option v-for="concepto in conceptos" v-bind:value="concepto[0]">
                                        {{ concepto[1] }}
                                    </option>
                                </select>
							</div>
                            
                        </div>
                    </div>
                </div>
                
                
                <ul class="nav nav-pills mb-3" id="pills-tab" role="tablist" style="margin: 10px 0px 0px 10px">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" v-bind:class="{ active: isActiveCred }" id="pills-home-tab" data-bs-toggle="pill" data-bs-target="#pills-home" type="button" role="tab" aria-controls="pills-home" aria-selected="false" v-on:click="mostarCuentaCred">Agregar cuenta credito</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" v-bind:class="{ active: isActiveDeb }" id="pills-profile-tab" data-bs-toggle="pill" data-bs-target="#pills-profile" type="button" role="tab" aria-controls="pills-profile" aria-selected="true" v-on:click="mostarCuentaDeb">Agregar cuenta debito</button>
                    </li>
                </ul>

                <div v-show="isActiveCred">
                    <div class="row" style="margin: 1px 10px 0px">
                        <div class="col-12">
                            <div class="row" style="border-radius:2px; background-color: #E1E2E2; ">
                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0; font-weight: bold">Fecha:</label>
                                </div>
                                <div class="col-md-2" style="padding: 4px">
                                    <div class="row">
                                        <div class="col-md-8" style="padding: 4px">
                                            <input type="text" id="fecha" name="fecha" class="form-control input" title="DD/MM/YYYY" placeholder="DD/MM/YYYY">
                                        </div>
                                        <div class="col-md-4" style="padding: 4px; padding-top: 15px">
                                            <a href="#" onClick="displayCalendarFor('fecha');" tabindex="3" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
                                        </div>
                                    </div>
                                    
                                </div>
                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0; font-weight: bold">Cuenta Credito:</label>
                                </div>
                                <div class="col-md-1" style="padding: 4px">
                                    <input type="text" id="cuenta" name="cuenta" class="form-control colordobleclik" v-on:dblclick="despliegamodal2" v-on:blur = "buscarCta" v-model="cuenta" autocomplete="off">
                                </div>
                                <div class="col-md-7" style="padding: 4px">
                                    <input type="text" id="nombreCuenta" name="nombreCuenta" class="form-control" v-model='nombreCuenta' readonly>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row" style="margin: 1px 10px 0px">
                        <div class="col-12">
                            <div class="row" style="border-radius:2px; background-color: #E1E2E2; ">
                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0; font-weight: bold">Tipo:</label>
                                </div>
                                <div class="col-md-2" style="padding: 4px">
                                    <input type="text" v-model="debcred" class="form-control" readonly>
                                    <!-- <select v-model="debcred" class="form-control select">
                                        <option   v-for="option in debcredOpciones">
                                            {{ option }}
                                        </option>
                                    </select> -->
                                </div>
                                <div class="col-md-2" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0; font-weight: bold">Centro Costo:</label>
                                </div>
                                <div class="col-md-2" style="padding: 4px">
                                    <select v-model="cc" class="form-control select">
                                        <option v-for="centroCosto in centroCostos" v-bind:value = "centroCosto[0]">
                                            {{ centroCosto[0] }} - {{ centroCosto[1] }}
                                        </option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button type="button" class="btn btn-primary" style="margin-top:5px" v-on:click="agregarDetalle">Agregar</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row" style="margin: 10px -5px 0px; height:200px; width:99.6%; overflow-x:hidden;" >
                        <div class="col-12">
                            <table>
                                <thead>
                                    <tr>
                                        <td width="15%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">Fecha</td>
                                        <td width="15%" class='titulos' style="font: 120% sans-serif; ">Cuenta</td>
                                        <td width="30%" class='titulos' style="font: 120% sans-serif; ">Nombre</td>
                                        <td width="15%" class='titulos' style="font: 120% sans-serif; ">Centro Costo</td>
                                        <td width="15%" class='titulos' style="font: 120% sans-serif; ">Tipo</td>
                                        <td width="10%" class='titulos' style="font: 120% sans-serif; ">Quitar</td>
                                    </tr>
                                </thead>
                                    <tbody>
                                        <?php
                                            $co ='zebra1';
                                            $co2='zebra2';
                                        ?>
                                        <tr v-for="detalle in detallesFuncionamiento"  class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                            <td style="font: 120% sans-serif; padding-left:10px">{{ detalle[0] }}</td>
                                            <td style="font: 120% sans-serif; padding-left:10px">{{ detalle[1] }}</td>
                                            <td style="font: 120% sans-serif; padding-left:10px">{{ detalle[2] }}</td>
                                            <td style="font: 120% sans-serif; padding-left:10px">{{ detalle[3] }}</td>
                                            <td style="font: 120% sans-serif; padding-left:10px">{{ detalle[4] }}</td>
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
                                                <h5 class="modal-title">Cuentas</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true" @click="showModal_cuentas = false">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <div style="margin: 2px 0 0 0;">
                                                    <div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
                                                        <div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                            <label for="">Cuenta:</label>
                                                        </div>
                                                        
                                                        <div class="col-md-6 col-md-offset-6" style="padding: 4px">
                                                            
                                                            <input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo de la cuenta"  v-on:keyup="searchMonitorCuenta" v-model="searchCuenta.keywordCuenta">
                                                            
                                                        </div>
                                                    </div>
                                                    <table>
                                                        <thead>
                                                            <tr>
                                                                <td width="20%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">Cuenta</td>
                                                                <td width="40%" class='titulos' style="font: 120% sans-serif; ">Nombre</td>
                                                                <td width="20%" class='titulos' style="font: 120% sans-serif; ">Naturaleza</td>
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
                                                            <tr v-for="cuenta in cuentasContables" v-on:click="seleccionarCuenta(cuenta)" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ cuenta[0] }}</td>
                                                                <td width="40%" style="font: 120% sans-serif; padding-left:10px">{{ cuenta[1] }}</td>
                                                                <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ cuenta[2] }}</td>
                                                                <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ cuenta[5] }}</td>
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
                </div>


                <!-- Cuenta Debito -->
                <div v-show="isActiveDeb">
                    <div class="row" style="margin: -5px 10px 0px 10px">
                        <div class="col-12">
                            <div class="row" style="border-radius:2px; background-color: #E1E2E2; ">
                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0; font-weight: bold">Fecha:</label>
                                </div>
                                <div class="col-md-2" style="padding: 4px">
                                    <div class="row">
                                        <div class="col-md-8" style="padding: 4px">
                                            <input type="text" id="fecha2" name="fecha2" class="form-control input" title="DD/MM/YYYY" placeholder="DD/MM/YYYY">
                                        </div>
                                        <div class="col-md-4" style="padding: 4px; padding-top: 15px">
                                            <a href="#" onClick="displayCalendarFor('fecha2');" tabindex="3" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0; font-weight: bold">Cuenta Credito:</label>
                                </div>
                                <div class="col-md-2" style="padding: 4px">
                                    <select v-model="cuentaAsociada" class="form-control select">
                                        <option value=""></option>
                                        <option v-for="cuentaCredito in cuentasCredito" >
                                            {{ cuentaCredito }}
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0; font-weight: bold">Cuenta Debito:</label>
                                </div>
                                <div class="col-md-1" style="padding: 4px">
                                    <input type="text" id="cuenta2" name="cuenta2" class="form-control colordobleclik" v-on:dblclick="despliegamodalDebito" v-on:blur = "buscarCta2" v-model="cuentaDebito" autocomplete="off">
                                </div>
                                <div class="col-md-4" style="padding: 4px">
                                    <input type="text" id="nombreCuenta2" name="nombreCuenta2" class="form-control" v-model='nombreCuentaDebito' readonly>
                                </div>

                            </div>
                        </div>
                    </div>

                    <div class="row" style="margin: 1px 10px 0px">
                        <div class="col-12">
                            <div class="row" style="border-radius:2px; background-color: #E1E2E2; ">
                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0; font-weight: bold">Tipo:</label>
                                </div>
                                <div class="col-md-2" style="padding: 4px">
                                    <input type="text" v-model="debcred2" class="form-control" readonly>
                                    <!-- <select v-model="debcred2" class="form-control select">
                                        <option v-for="option in debcredOpciones">
                                            {{ option }}
                                        </option>
                                    </select> -->
                                </div>
                                <div class="col-md-2" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0; font-weight: bold">Centro Costo:</label>
                                </div>
                                <div class="col-md-2" style="padding: 4px">
                                    <select v-model="cc2" class="form-control select">
                                        <option v-for="centroCosto in centroCostos" v-bind:value = "centroCosto[0]">
                                            {{ centroCosto[0] }} - {{ centroCosto[1] }}
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-2">
                                    <button type="button" class="btn btn-primary" style="margin-top:5px" v-on:click="agregarDetalle2">Agregar</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row" style="margin: 10px -5px 0px; height:200px; width:99.6%; overflow-x:hidden;" >
                        <div class="col-12">
                            <table>
                                <thead>
                                    <tr>
                                        <td width="12.5%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">Fecha</td>
                                        <td width="12.5%" class='titulos' style="font: 120% sans-serif; ">Cuenta</td>
                                        <td width="12.5%" class='titulos' style="font: 120% sans-serif; ">Nombre</td>
                                        <td width="12.5%" class='titulos' style="font: 120% sans-serif; ">Centro Costo</td>
                                        <td width="12.5%" class='titulos' style="font: 120% sans-serif; ">Tipo</td>
                                        <td width="12.5%" class='titulos' style="font: 120% sans-serif; ">Cuenta Credito</td>
                                        <td width="12.5%" class='titulos' style="font: 120% sans-serif; ">Nombre Cuenta Credito</td>
                                        <td width="12.5%" class='titulos' style="font: 120% sans-serif; ">Quitar</td>
                                    </tr>
                                </thead>
                                    <tbody>
                                        <?php
                                            $co ='zebra1';
                                            $co2='zebra2';
                                        ?>
                                        <tr v-for="detalle2 in detallesFuncionamiento2"  class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                            <td style="font: 120% sans-serif; padding-left:10px">{{ detalle2[0] }}</td>
                                            <td style="font: 120% sans-serif; padding-left:10px">{{ detalle2[1] }}</td>
                                            <td style="font: 120% sans-serif; padding-left:10px">{{ detalle2[2] }}</td>
                                            <td style="font: 120% sans-serif; padding-left:10px">{{ detalle2[3] }}</td>
                                            <td style="font: 120% sans-serif; padding-left:10px">{{ detalle2[4] }}</td>
                                            <td style="font: 120% sans-serif; padding-left:10px">{{ detalle2[5] }}</td>
                                            <td style="font: 120% sans-serif; padding-left:10px">{{ detalle2[6] }}</td>
                                            <td>
                                                <button type="button" class="btn btn-danger" v-on:click="eliminarDetalle2(detalle2)">Eliminar</button>
                                            </td>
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

                    <div v-show="showModal_cuentas_debito">
                        <transition name="modal">
                            <div class="modal-mask">
                                <div class="modal-wrapper">
                                    <div class="modal-dialog modal-lg" style = "max-width: 1200px !important;" role="document">
                                        <div class="modal-content"  style = "width: 1200px !important;" scrollable>
                                            <div class="modal-header">
                                                <h5 class="modal-title">Cuentas</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true" @click="showModal_cuentas_debito = false">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <div style="margin: 2px 0 0 0;">
                                                    <div class="row" style="margin: 4px; border-radius:4px; background-color: #E1E2E2; ">
                                                        <div class="col-md-2" style="padding: 12px 0px 0px 30px; font: 140% sans-serif;">
                                                            <label for="">Cuenta:</label>
                                                        </div>
                                                        
                                                        <div class="col-md-6 col-md-offset-6" style="padding: 4px">
                                                            <input type="text" class="form-control" placeholder="Buscar por nombre o c&oacute;digo de la cuenta" v-on:keyup="searchMonitorCuenta" v-model="searchCuenta.keywordCuenta">
                                                        </div>
                                                    </div>
                                                    <table>
                                                        <thead>
                                                            <tr>
                                                                <td width="20%" class='titulos' style="font: 120% sans-serif; padding-left:10px; border-radius: 5px 0 0 0;">Cuenta</td>
                                                                <td width="40%" class='titulos' style="font: 120% sans-serif; ">Nombre</td>
                                                                <td width="20%" class='titulos' style="font: 120% sans-serif; ">Naturaleza</td>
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
                                                            <tr v-for="cuentadebito in cuentasContablesDebito" v-on:click="seleccionarCuentaDebito(cuentadebito)" class='<?php echo $co; ?>' style='text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
                                                                <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ cuentadebito[0] }}</td>
                                                                <td width="40%" style="font: 120% sans-serif; padding-left:10px">{{ cuentadebito[1] }}</td>
                                                                <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ cuentadebito[2] }}</td>
                                                                <td width="20%" style="font: 120% sans-serif; padding-left:10px">{{ cuentadebito[5] }}</td>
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
                                                <button type="button" class="btn btn-secondary" @click="showModal_cuentas_debito  = false">Cerrar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </transition>
                    </div>
                </div>
                <input type="hidden" v-model="idcodigo" :value="idcodigo=<?php echo $_GET['is']; ?>"/>
                
            </div>      
                 
        </div>

        <script src="https://unpkg.com/vue"></script>
        <script src="https://unpkg.com/vue-resource"></script>      
        <script src="https://cdn.jsdelivr.net/npm/vue"></script>       
        <script src="https://cdnjs.cloudflare.com/ajax/libs/axios/0.19.2/axios.min.js"></script>                         
        <script src="vue/cont-editaCorrientes.js"></script>

    </body>
</html>
