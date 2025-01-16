<?php

	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require 'comun.inc';
	require 'funciones.inc';
	session_start();
	if(empty($_SESSION)){
		header("location: index.php");
	}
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
		<title>:: IDEAL 10 - Presupuesto</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
            function cambiaFecha(){
                var fecha = document.getElementById('fc_1198971545').value;
                fecArray = fecha.split('/');
                document.getElementById('vigencia').value = fecArray[2];
            }
        </script>
	</head>
	<body>
		<section id="myapp" v-cloak>
			<div class="loading-container" v-show="isLoading" >
				<p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
			</div>
			<div class="main-container">
				<header>
					<table>
						<tr><script>barra_imagenes("ccpet");</script><?php cuadro_titulos();?></tr>
					</table>
				</header>
				<nav>
				<?php menu_desplegable("meci");?>
					<div class="bg-white group-btn p-1">
						<button type="button" @click="save" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Guardar</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path></svg>
						</button>
						<button type="button" onclick="location.href='ccp-registroContratoBuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Buscar</span>
							<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path></svg>
						</button>
						<button type="button" @click="mypop=window.open('ccp-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Nueva ventana</span>
							<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path></svg>
						</button>
						<button type="button" @click="mypop=window.open('ccp-registroContratoCrear.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span class="group-hover:text-white">Duplicar pantalla</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path></svg>
						</button>
					</div>
				</nav>
				<article>
					<!--TABS-->
					<div ref="rTabs" class="nav-tabs bg-white p-1">
						<div class="nav-item active" @click="showTab(1)">&nbsp&nbspInformación General&nbsp&nbsp</div>
						<div class="nav-item"  @click="showTab(2)">&nbsp&nbspAgregar Items&nbsp&nbsp</div>
					</div>
					<div ref="rTabsContent" class="nav-tabs-content bg-white">
						<div class="nav-content active"><!--Pestaña 1-->
							<h2 class="titulos m-0">Registro de Contratos</h2>
							<div class="w-100">
								<p class="m-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>
								<div class="d-flex w-100">
									<div class="form-control w-15">
										<label class="form-label" for="">Consecutivo<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" class="text-center" v-model="txtConsecutivo" disabled readonly>
									</div>
									<div class="form-control w-25">
										<label class="form-label" for="">Fecha<span class="text-danger fw-bolder">*</span></label>
										<input type="text" name="fecha" value="<?php echo $_POST['fecha']?>" onKeyUp="return tabular(event,this)" id="fc_1198971545" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" autocomplete="off" onchange="cambiaFecha()" readonly>
										<input type="hidden" id="vigencia" name="vigencia" >
									</div>
									<div class="form-control w-15">
										<label class="form-label" for="">Disponibilidad<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" class="colordobleclik" @dblclick="iniCDP" v-model="objDisponibilidad.codigo" >
									</div>
									<div class="form-control">
										<label class="form-label" for="">Objeto<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" class="colordobleclik" @dblclick="isModal2=true;" v-model="objDisponibilidad.objeto" >
									</div>
									<div class="form-control">
										<label class="form-label" for="">Contrato<span class="text-danger fw-bolder">*</span>:</label>
										<textarea class="resize-vertical" id="txtContrato" name="txtContrato"  style="max-height:25px" v-model="txtContrato"></textarea>
									</div>
								</div>
								<div class="d-flex w-100">
									<div class="form-control w-25">
										<label class="form-label" for="">Documento Tercero<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text"  class="colordobleclik" @dblclick="isModal=true;" @change="search('documento', 'objTercero')" v-model="objTercero.documento" readonly>
									</div>
									<div class="form-control">
										<label class="form-label" for="">Nombre Tercero<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" v-model="objTercero.nombre" disabled readonly>
									</div>
								</div>
								<div class="d-flex w-100">
									<div class="form-control w-15">
										<label class="form-label" for="">PAA<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" v-model="objDisponibilidad.codpaa" disabled readonly>
									</div>
									<div class="form-control w-15">
										<label class="form-label" for="">Modalidad<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" v-model="objDisponibilidad.modalidad" disabled readonly>
									</div>
									<div class="form-control w-15">
										<label class="form-label" for="">Tipo de Contrato<span class="text-danger fw-bolder">*</span>:</label>
										<select v-model="objDisponibilidad.tipoContrato" disabled>
											<option value="">...</option>
											<option value="1">Obra</option>
											<option value="2">Consultora servicio</option>
											<option value="3">Suministro y/o compraventa</option>
										</select>
									</div>
									<div class="form-control w-15">
										<label class="form-label" for="">Valor<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" v-model="objDisponibilidad.valor" disabled readonly>
									</div>
									<div class="form-control w-15">
										<label class="form-label" for="">Plazo<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" v-model="txtPlazo" disabled readonly>
									</div>
									<div class="form-control w-15">
										<label class="form-label" for="">garantias<span class="text-danger fw-bolder">*</span>:</label>
										<select id="labelselectTipopqr" v-model="txtGarantias" >
											<option value="S" selected>Si</option>
											<option value="N" selected>NO</option>
										</select>
									</div>
								</div>
								<div class="d-flex w-100">
									<div class="form-control">
										<label class="form-label" for="">Anexos<span class="text-danger fw-bolder">*</span>:</label>
										<textarea class="resize-vertical" id="txtAnexos" name="txtAnexos"  style="max-height:100px" v-model="txtAnexos"></textarea>
									</div>
								</div>
								<div class="d-flex w-100">
									<div class="form-control">
										<label class="form-label m-0" for="">Concepto<span class="text-danger fw-bolder">*</span>:</label>
										<textarea class="resize-vertical" id="txtConcepto" name="txtConcepto"  style="max-height:100px" v-model="txtConcepto"></textarea>
									</div>
								</div>
							</div>
						</div>
						<div class="nav-content"><!--Pestaña 2-->
							<h2 class="titulos m-0">Ingresar Items</h2>
							<div class="bg-white">
								<div class="d-flex w-100">
									<div class="form-control w-15">
										<label class="form-label" for="">Item<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" class="text-center" v-model="objItem.nombre">
									</div>
									<div class="form-control ">
										<label class="form-label" for="">Descripción<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text"  v-model="objItem.descripcion" >
									</div>
									<div class="form-control w-15">
										<label class="form-label" for="">Unidad<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" class="text-center" v-model="objItem.unidad">
									</div>
									<div class="form-control w-15">
										<label class="form-label" for="">Cantidad<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" class="text-center" v-model="objItem.cantidad" @change="calculaTotal()">
									</div>
									<div class="form-control w-15">
										<label class="form-label" for="">Valor Unitario<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" class="text-center" v-model="objItem.valorUnitario" @change="calculaTotal()">
									</div>
									<div class="form-control w-15">
										<label class="form-label" for="">Valor Total<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" class="text-center" v-model="objItem.valorTotal" disabled readonly>
									</div>
									<div class="form-control justify-between w-25">
										<label for=""></label>
										<button type="button" class="btn btn-primary" @click="agregarItem()">Agregar Item</button>
									</div>
								</div>
								<div class="table-responsive">
									<table class="table table-hover fw-normal">
										<thead>
											<tr class="text-center">
												<th>No</th>
												<th>nombre</th>
												<th>Descripción</th>
												<th>Unidad</th>
												<th>Cantidad</th>
												<th>Valor Unitario</th>
												<th>Valor Total</th>
												<th></th>
											</tr>
										</thead>
										<tbody>
											<tr v-for="(data,index) in listaItems" :key="index">
												<td class="text-center">{{index + 1}}</td>
												<td class="text-center">{{data.rNombre}}</td>
												<td>{{data.rDescripcion}}</td>
												<td class="text-center">{{data.rUnidad}}</td>
												<td class="text-center">{{data.rCantidad}}</td>
												<td class="text-center">{{data.rvUnitario}}</td> 
												<td class="text-center">{{data.rvTotal}}</td> 
												<td class="text-center">
													<button type="button" class="btn btn-danger btn-sm m-1" @click="deleteItem(index)">
														Eliminar
													</button>
												</td>  
											</tr>
										</tbody>
									</table>
								</div>
							</div>
						</div>
					</div>
				</article>
				<!-- MODALES -->
				<div v-show="isModal" class="modal">
					<div class="modal-dialog modal-lg" >
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">Buscar terceros</h5>
								<button type="button" @click="isModal=false;" class="btn btn-close"><div></div><div></div></button>
							</div>
							<div class="modal-body">
								<div class="d-flex flex-column">
									<div class="form-control m-0 mb-3">
										<input type="search" placeholder="Buscar" v-model="txtBuscar" @keyup="search()" id="labelInputName">
									</div>
									<div class="form-control m-0 mb-3">
										<label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultados}}</span></label>
									</div>
								</div>
								<div class="overflow-auto max-vh-50 overflow-x-hidden" >
									<table class="table table-hover fw-normal">
										<thead>
											<tr>
												<th>Item</th>
												<th>Nombre</th>
												<th>Documento</th>
											</tr>
										</thead>
										<tbody>
											<tr v-for="(data,index) in arrTercerosCopy" @dblclick="selectItem(data)" :key="index">
												<td>{{index+1}}</td>
												<td>{{data.nombre}}</td>
												<td>{{data.documento}}</td>
											</tr>
										</tbody>
									</table>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div v-show="isModal2" class="modal">
					<div class="modal-dialog modal-lg" >
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">Buscar Disponibilidad</h5>
								<button type="button" @click="isModal2=false;" class="btn btn-close"><div></div><div></div></button>
							</div>
							<div class="modal-body">
								<div class="d-flex flex-column">
									<div class="form-control m-0 mb-3">
										<input type="search" placeholder="Buscar" v-model="txtBuscar2" @keyup="search2()" id="labelInputName2">
									</div>
									<div class="form-control m-0 mb-3">
										<label class="form-label" for="labelInputName2">Resultados: <span class="fw-bold">{{txtResultados2}}</span></label>
									</div>
								</div>
								<div class="overflow-auto max-vh-50 overflow-x-hidden" >
									<table class="table table-hover fw-normal">
										<thead>
											<tr>
												<th>Item</th>
												<th>No CDP</th>
												<th>Objeto</th>
												<th>Cargo</th>
											</tr>
										</thead>
										<tbody>
											<tr v-for="(data,index) in arrDisponibilidadCopy" @dblclick="selectItem2(data)" :key="index">
												<td>{{index+1}}</td>
												<td>{{data.consvigencia}}</td>
												<td>{{data.objeto}}</td>
												<td>{{data.saldoCDP}}</td>
											</tr>
										</tbody>
									</table>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</section>
		<script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
		<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
		<script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="vue/presupuesto_ccp/registro_contratos/crear/ccp-registroContratoCrear.js?<?= date('d_m_Y_h_i_s');?>"></script>
	</body>
</html>
