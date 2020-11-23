<?php
	require "comun.inc";
	require "funciones.inc"; 
	session_start();
	cargarcodigopag(@$_GET['codpag'], @$_SESSION['nivel']);
	header("Cache-control: private"); // Arregla IE 6 
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es"> 
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Ideal - Presupuesto</title>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <link href="css/css3.css" rel="stylesheet" type="text/css" />
        <script type="text/javascript" src="css/programas.js"></script>
		<link rel="stylesheet" href="bootstrap/css/bootstrap.css">
        <link rel="stylesheet" href="bootstrap/css/estilos.css">
		<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" integrity="sha384-9aIt2nRpC12Uk9gS9baDl411NQApFmC26EwAOH8WgZl5MYYxFfc+NcPb1dKGj7Sk" crossorigin="anonymous">

        <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
        <script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>
		
		<?php titlepag();?> 

		<style>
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
				max-height: 230px;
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
		</style>
    </head>
    <body>
        <IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
        <span id="todastablas2"></span>
        <table>
            <tr><script>barra_imagenes("ccpet");</script><?php cuadro_titulos();?></tr>	 
            <tr><?php menu_desplegable("ccpet");?></tr>
        	<tr>
          		<td colspan="3" class="cinta">
					<a><img src="imagenes/add.png" title="Nuevo" onClick="location.href='#'" class="mgbt"/></a>
					<a class="mgbt"><img src="imagenes/guardad.png"/></a>
					<a><img src="imagenes/busca.png" title="Buscar"  onClick="location.href='#'" class="mgbt"/></a>
					<a href="#" onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva Ventana"></a>
					<img src="imagenes/iratras.png" title="Atr&aacute;s" onClick="location.href='ccp-capturapresupuestoinicial.php'" class="mgbt"/>
				</td>
        	</tr>
		</table>
		<div class="subpantalla" style="height:520px; width:99.6%; overflow:hidden;">
			<div id="myapp" style="height:inherit;">
				<div class="row" style="margin: 10px 10px 0px">
					<div class="col-12">
						<div class="row" style="border-radius:2px; background-color: #E1E2E2; ">
							<div class="col-md-2" style="display: grid; align-content:center;">
								<label for="" style="margin-bottom: 0;">Buscar clasificador</label>
							</div>
							<div class="col-md-3" style="padding: 4px">
								<input v-on:keyup="searchMonitor" v-model="search.keyword" type="text" class="form-control" style="height: auto; border-radius:2px;" placeholder="Nombre de ingreso">
							</div>
						</div>
					</div>
				</div>
				<div class="row">
					<div class="col-12" v-show="mostrar_resultados_ingresos">
						<div style="margin: 5px 10px 0">
							<table>
								<thead>
									<tr>
										<td class='titulos' width="30%"  style="padding-left: 10px; font: 160% sans-serif; border-radius: 5px 0px 0px 0px;">C&oacute;digo</td>
										<td class='titulos' width="40%"  style="font: 160% sans-serif;">Nombre</td>
										<td class='titulos' width="30%" style="font: 160% sans-serif; border-radius: 0px 5px 0px 0px;">Tipo</td>
									</tr>
								</thead>
							</table>
						</div>
						<div style="margin: 0px 10px 10px; border-radius: 0 0 0 5px; max-height: 420px; overflow: scroll; overflow-x: hidden; background: white; ">
							<table class='inicio inicio--no-shadow' style='margin: 10px; border-radius: 4px;'>
								<tbody v-if="mostrar_resultados_ingresos">
									<?php
										$co ='zebra1';
										$co2='zebra2';
									?>
									<tr v-for="ingreso in ingresos" :class=" ingreso[2] == 'A' ? 'background_active' : 'background_active_1' " class='<?php echo $co; ?>' style="font: 130% sans-serif;">
										<td width="10%" style="padding-left: 10px; ">{{ ingreso[0] }}</td>
										<td width="30%" >{{ ingreso[1] }}</td>
										<td width="10%" >{{ ingreso[2] }}</td>
										<td width="20%" >  </td>
										<td width="30%" v-if="ingreso[2] == 'C' " v-on:dblclick="agregarPresupuesto(ingreso[0])" style='text-rendering: optimizeLegibility; cursor: pointer !important; text-align:center; background-color: FBE71B;  style=\"cursor: hand\"'>
											
											{{ valorIngresoCuenta[ingreso[0]] }}

										<td width="30%" v-else>  </td>
										
										<?php
										$aux=$co;
										$co=$co2;
										$co2=$aux;
										?>
									</tr>
								</tbody>
								<tbody v-else>
									<tr>
										<td width="20%"style="font: 120% sans-serif; padding-left:10px; text-align:center;" colspan="3">Sin resultados</td>
									</tr>
								</tbody>
							</table>
						</div>
					</div>
				</div>
				
				<div v-show="showModal">
					<transition name="modal">
						<div class="modal-mask">
							<div class="modal-wrapper">
								<div class="modal-dialog modal-lg" role="document">
									<div class="modal-content" scrollable>
										<div class="modal-header">
											<h5 class="modal-title">Clasificador CUIN</h5>
											<button type="button" class="close" data-dismiss="modal" aria-label="Close">
												<span aria-hidden="true" @click="showModal = false">&times;</span>
											</button>
										</div>
										<div class="modal-body">
											<!-- Default unchecked -->
											
											<!-- <span>Checked names: {{ checkedClasificadores | json }}</span> -->
											<div class="row" style="margin: 2px 0 0 0; border-radius:4px; background-color: #E1E2E2; ">
												<div class="col-md-4" style="padding: 12px 0px 0px 30px; font: 120% sans-serif;">
													<label for="">Buscar por nombre o nit</label>
												</div>
											
												<div class="col-md-6" style="padding: 4px">
													<input type="text" class="form-control" style="height: auto; border-radius:4px;" placeholder="Ej: Instituto de Casas Fiscales del Ejercito" v-on:keyup.enter="searchMonitorCuin"  v-model="searchCuin.keywordCuin">
												</div>
												<div class="col-md-2 col-sm-4 col-md-offset-1" style="padding: 4px">
													<button type="submit" class="btn btn-dark" value="Buscar" style="height: auto; border-radius:4px;" v-on:click="searchMonitorCuin">Buscar</button>
												</div>
											</div>
											<div v-if="!show_table_search" class="loader-table">
												<div class="spinner"></div>
											</div>
											<table v-if="show_table_search" class="table table-hover">
												<thead>
													<tr>
														<th>C&oacute;digo</th>
														<th>Nit</th>
														<th>Nombre</th>
														<th>C&oacute;didgo CUIN</th>
													</tr>
												</thead>
												<tbody>
													<tr v-for="cuin in resultsCuin" v-on:click="seleccionarCuin(cuin)" v-bind:class="cuin[2] === cuin_p ? 'background_active_color' : ''" style='font-weight: normal; text-rendering: optimizeLegibility; cursor: pointer !important; style=\"cursor: hand\"'>
														<td>{{ cuin[2] }}</td>
														<td>{{ cuin[3] }}</td>
														<td>{{ cuin[4] }}</td>
														<td>{{ cuin[13] }}</td>
													</tr>
												</tbody>
											</table>
										</div>
										<div class="modal-intermedio-agregar">
											<div class="row" style="margin-left: 15px;">
												<form class="form-inline">
													<div class="form-group">
														<label for="valorCuin">Valor:</label>
														<input type="number" v-model="valorCuin" class="form-control mx-sm-3">

														<button type="button" class="btn btn-primary" v-on:click="agregaCuin">Agregar CUIN</button>
														
													</div>
												</form>

												<form class="form-inline" style='padding-left:10px'>
													<div class="form-group">
															<label for="valorTotal">Valor Total:</label>
															<input type="number" v-model="valorTotal" class="form-control mx-sm-3" readonly>
													</div>
												</form>
												
											</div>
												
										</div>
										<div class="modal-intermetio">
											<div class="row">
												<div class="col-12" style="text-align:center; background: #E1E2E2;">
													<h5 class="modal-title">Cuentas CUIN seleccionadas</h5>
												</div>
											</div>
										</div>
										<div class="modal-body" style='height:140px; paddind: 0px'>
											<table v-if="show_table_search" class="table table-hover" >
												<thead>
													<tr>
														<th>C&oacute;digo</th>
														<th>Nit</th>
														<th>Nombre</th>
														<th>CUIN</th>
														<th>Valor</th>
														<th>Eliminar</th>
													</tr>
												</thead>
												<tbody>
													<tr v-for="cuenta in cuentasCuinAgr" style="font-weight: normal">
														<td>{{ cuenta[2] }}</td>
														<td>{{ cuenta[3] }}</td>
														<td>{{ cuenta[4] }}</td>
														<td>{{ cuenta[13] }}</td>
														<td>{{ cuenta[15] }}</td>
														<td>
															<button type="button" class="btn btn-danger" v-on:click="eliminarCuin(cuenta)">Eliminar</button>
														</td>
													</tr>
												</tbody>
											</table>
										</div>
										<div class="modal-footer">
											<button type="button" class="btn btn-primary" v-on:click="guardarCuin">Guardar y continuar</button>
											<button type="button" class="btn btn-secondary" @click="showModal = false">Cerrar</button>
										</div>
									</div>
								</div>
							</div>
						</div>
					</transition>
				</div>

				<span id="end_page"> </span>
			</div>	
		</div>
		
		<script src="https://cdn.jsdelivr.net/npm/vue"></script>
		<script src="https://cdnjs.cloudflare.com/ajax/libs/axios/0.19.2/axios.min.js"></script>
		<script src="vue/ccp-crearpresupuestoingresos.js"></script>
	</body>
</html>