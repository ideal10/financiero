<?php
		require 'comun.inc';
		require 'funciones.inc';
		session_start();
		cargarcodigopag($_GET['codpag'],$_SESSION['nivel']);
		header('Cache-control: private'); // Arregla IE 6
		header("Cache-control: no-cache, no-store, must-revalidate");
		header("Content-Type: text/html;charset=utf8");
		date_default_timezone_set('America/Bogota');
		titlepag();
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html; charset=utf8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Almacen</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="vue/vue.js"></script>
		<script type="text/javascript" src="css/programas.js"></script>        

		<!-- sweetalert2 -->
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">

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
		<form name="form2" method="post" action="">
			<div class="subpantalla" style="height:640px; width:99.6%; overflow:hidden;height: 95%;">
			<div id="myapp" style="height:inherit;" v-cloak>
				<div>
					<table>
						<tr>
							<script>barra_imagenes("inve");</script>
							<?php cuadro_titulos();?>
						</tr>

						<tr>
							<?php menu_desplegable("inve");?>
						</tr>

						<tr>
							<td colspan="3" class="cinta">
								<a href="#" class="mgbt"><img src="imagenes/add2.png"/></a>
								<a class="mgbt"><img src="imagenes/guardad.png" title="Guardar"/></a>
								<a href="#" class="mgbt"><img src="imagenes/buscad.png" title="Buscar"/></a>
								<a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
								<a onclick="mypop=window.open('inve-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
								<a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
								<img src="imagenes/excel.png" title="Excel" class="mgbt" v-on:click="excel">
							</td>
						</tr>
					</table>
				</div>

                <table class="inicio grande">
					<tr>
						<td class="titulos" colspan="10">.: Disponibilidad de inventario</td>
					</tr>

					<tr>
                        <td class="tamano01" style="width: 10%;">Bodega: </td>
                        <td style="width: 15%;">
                            <select name="bodega" id="bodega" v-model="bodega" class="centrarSelect" style="width: 98%;">
								<option class="aumentarOption" v-for="bodega in bodegas" v-bind:value = "bodega[0]">
                                    {{ bodega[1] }}
                                </option>
                            </select>
                        </td>

                        <td class="tamano01" style="width: 10%;">Centro Costo: </td>
                        <td style="width: 10%;">
                            <select name="cc" id="cc" v-model="cc" class="centrarSelect" style="width: 98%;">
								<option class="aumentarOption" v-for="centro in centroCostos" v-bind:value = "centro[0]">
								{{ centro[0] }} - {{ centro[1] }}
                                </option>
                            </select>
                        </td>

                        <td colspan='2'><em class='botonflechaverde' v-on:click="ventanaArticulo" style='float:rigth;'>Ver disponibilidad</em></td>
                    </tr>
				</table>

				<div id="cargando" v-if="loading" class="loading">
					<span>Cargando...</span>
				</div>

                <div class="subpantalla" style="height: 65%;">
					<table>
						<thead>
							<tr>
								<td class="titulos" colspan="20" height="25">Detalles </td>
							</tr>

							<tr class="titulos2">
                                <td width="10%">Codigo </td>
                                <td>Nombre </td>
                                <td width="20%">Grupo inventario </td>
                                <td width="10%">Disponible </td>
								<td width="10%">Valor Unitario </td>
                                <td width="10%">Unidad </td>
                                <td width="5%">Bodega </td>
                                <td width="5%">CC </td>
							</tr>
						</thead>
						

						<tbody>
                            <tr v-for="(articulo,index) in listadoArticulos" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; '>
                                <td width="10%">{{ articulo[0] }}</td>
                                <td>{{ articulo[1] }}</td>
                                <td width="20%">{{ articulo[2] }}</td>
								<td width="10%">{{ articulo[3] }}</td>
                                <td width="10%">{{ formatonumero(articulo[7]) }}</td>
                                <td width="10%">{{ articulo[4] }}</td>
                                <td width="5%" >{{ articulo[5] }}</td>
                                <td width="5%" >{{ articulo[6] }}</td>

								<input type='hidden' name='codigoArticulo[]' v-model="articulo[0]">	
								<input type='hidden' name='nombre[]' v-model="articulo[1]">
								<input type='hidden' name='grupoInve[]' v-model="articulo[2]">
								<input type='hidden' name='disponible[]' v-model="articulo[3]">
								<input type='hidden' name='valorUni[]' v-model="articulo[7]">
								<input type='hidden' name='unidad[]' v-model="articulo[4]">
								<input type='hidden' name='bodega[]' v-model="articulo[5]">
								<input type='hidden' name='cc[]' v-model="articulo[6]">
                            </tr>
						</tbody>
					</table>
				</div>
				</div>	
			</div>
		</form>
		
		<script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script src="vue/inve-salidaDirecta.js?<?php echo date('d_m_Y_h_i_s');?>"></script>	
	</body>
</html>