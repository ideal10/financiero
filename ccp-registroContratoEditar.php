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
		<link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
	</head>
	<body>
		<section id="myapp" v-cloak>
			<input type="hidden" value = "2" ref="pageType">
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
					<table>
						<tr><?php menu_desplegable("ccpet");?></tr>
					</table>
					<div class="bg-white group-btn p-1">
                        <button type="button" @click="window.location.href='ccp-registroContratoCrear.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Nuevo</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path></svg>
                        </button>
						<button type="button" @click="save" v-if="txtEstado == 'S'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
						<button type="button" @click="mypop=window.open('ccp-registroContratoEditar.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span class="group-hover:text-white">Duplicar pantalla</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path></svg>
						</button>
						<button type="button" @click="exportData();" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
                            <span>Exportar PDF</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!-- !Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. --><path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path></svg>
                        </button>
                        <button type="button" @click="window.location.href='ccp-registroContratoBuscar'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                            <span>Atras</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path></svg>
                        </button>
					</div>
				</nav>
				<article>
                    <h2 class="titulos m-0">Editar registro de contrato</h2>
					<!--TABS-->
					<div ref="rTabs" class="nav-tabs bg-white p-1">
						<div class="nav-item active" @click="showTab(1)">Información general</div>
						<div class="nav-item"  @click="showTab(2)">Items</div>
					</div>
					<div ref="rTabsContent" class="nav-tabs-content bg-white">
						<div class="nav-content active"><!--Pestaña 1-->
							<div class="w-100">
								<p class="m-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>
								<div class="d-flex w-100">
                                    <div class="form-control w-25">
                                        <label class="form-label" for="">Código:</label>
                                        <div class="d-flex">
                                            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                                            <input type="text"  style="text-align:center;" v-model="txtConsecutivo" @change="nextItem()">
                                            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
                                        </div>
                                    </div>
                                    <div class="form-control w-25">
                                        <label class="form-label">Estado:</label>
                                        <span :class="[txtEstado == 'S'  ? 'badge-success' : 'badge-danger']"class="badge">{{ txtEstado == "S" ? "Activo" : "Anulado" }}</span>
                                    </div>
									<div class="form-control w-25">
										<label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
										<input type="date" v-model="txtFecha">
									</div>
									<div class="form-control w-25">
										<label class="form-label" for="">Contrato<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" v-model="txtContrato"></textarea>
									</div>
									<div class="form-control w-25">
										<label class="form-label" for="">Disponibilidad<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" v-model="objCdp.codigo" disabled>
									</div>
									<div class="form-control">
										<label class="form-label" for="">Tercero<span class="text-danger fw-bolder">*</span>:</label>
										<div class="d-flex">
											<input type="number"  class="colordobleclik w-25" @dblclick="isModalTercero=true;" @change="search('cod_tercero')" v-model="objTercero.codigo">
											<input type="text" v-model="objTercero.nombre" disabled readonly>
										</div>
									</div>
								</div>
								<div class="d-flex">
									<div class="form-control">
										<label class="form-label" for="">Objeto:</label>
										<textarea type="text" rows="5" disabled class="resize-vertical" style="max-height:100px;" v-model="objCdp.objeto" ></textarea>
									</div>
								</div>
								<div class="d-flex w-100">
									<div class="form-control w-15">
										<label class="form-label" for="">PAA<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" v-model="objCdp.cod_plan" disabled readonly>
									</div>
									<div class="form-control w-25">
										<label class="form-label" for="">Modalidad<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" v-model="objCdp.nombre_modalidad" disabled readonly>
									</div>
									<div class="form-control w-15">
										<label class="form-label" for="">Tipo de Contrato<span class="text-danger fw-bolder">*</span>:</label>
										<select v-model="objCdp.tipo_contrato" disabled>
											<option value="">...</option>
											<option value="1">Obra</option>
											<option value="2">Consultora servicio</option>
											<option value="3">Suministro y/o compraventa</option>
											<option value="4">Prestación de servicios</option>
											<option value="5">Otros</option>
										</select>
									</div>
									<div class="form-control w-15">
										<label class="form-label" for="">Valor<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" class="text-right" :value="formatMoney(objCdp.valor)" disabled readonly>
									</div>
									<div class="form-control w-15">
										<label class="form-label" for="">Duración (Meses)<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" v-model="objCdp.plazo">
									</div>
									<div class="form-control w-15">
										<label class="form-label" for="">garantias<span class="text-danger fw-bolder">*</span>:</label>
										<select id="labelselectTipopqr" v-model="txtGarantias" >
											<option value="S">Si</option>
											<option value="N">NO</option>
										</select>
									</div>
								</div>
								<div class="d-flex w-100">
									<div class="form-control">
										<label class="form-label" for="">Observaciones y/o anexos:</label>
										<textarea class="resize-vertical"  rows="10" style="max-height:100px" v-model="txtAnexos"></textarea>
									</div>
								</div>
							</div>
						</div>
						<div class="nav-content"><!--Pestaña 2-->
							<h2 class="titulos m-0">Ingresar Items</h2>
							<div class="bg-white">
								<div class="d-flex w-100">
									<div class="form-control ">
										<label class="form-label" for="">Descripción<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text"  v-model="txtItemDescripcion" >
									</div>
									<div class="form-control w-50">
										<label class="form-label" for="">Unidad de Medida<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" class="text-center" v-model="txtItemUnidad">
									</div>
									<div class="form-control w-25">
										<label class="form-label" for="">Cantidad<span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" class="text-center" v-model="txtItemCantidad">
									</div>
									<div class="form-control w-25">
										<label class="form-label">Valor unitario <span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" class="text-right" :value="valorItem" @keyup="setValue(event);">
									</div>
									<div class="form-control w-25">
										<label class="form-label">Subtotal <span class="text-danger fw-bolder">*</span>:</label>
										<input type="text" class="text-right" :value="formatMoney(txtItemCantidad*txtItemValor)" disabled>
									</div>
									<div class="form-control justify-between w-25">
										<label for=""></label>
										<button type="button" class="btn btn-primary" @click="addItem()">Agregar Item</button>
									</div>
								</div>
								<div class="table-responsive">
									<table class="table table-hover fw-normal">
										<thead>
											<tr class="text-center">
												<th>No</th>
												<th>Descripción</th>
												<th>Unidad de Medida</th>
												<th>Valor Unitario</th>
												<th>Cantidad</th>
												<th>Subtotal</th>
												<th>
													<div class="d-flex justify-center">
														<button type="button" @click="delItem()" class="btn btn-danger">x</button>
													</div>
												</th>
											</tr>
										</thead>
										<tbody>
											<tr v-for="(data,index) in arrItems" :key="index">
												<td>{{index+1}}</td>
												<td>{{data.descripcion}}</td>
												<td class="text-center">{{data.unidad}}</td>
												<td class="text-right">{{formatMoney(data.valor)}}</td>
												<td class="text-center">{{data.cantidad}}</td>
												<td class="text-right">{{formatMoney(data.subtotal)}}</td>
												<td>
													<div class="d-flex justify-center">
														<button type="button" @click="delItem(index)" class="btn btn-danger">x</button>
													</div>
												</td>
											</tr>
										</tbody>
										<tfoot>
											<tr class="bg-secondary fw-bold text-right">
												<td colspan="5">Total</td>
												<td>{{formatMoney(txtItemTotal)}}</td>
											</tr>
										</tfoot>
									</table>
								</div>
							</div>
						</div>
					</div>
				</article>
				<!-- MODALES -->
				<div v-show="isModalTercero" class="modal">
					<div class="modal-dialog modal-lg" >
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">Buscar terceros</h5>
								<button type="button" @click="isModalTercero=false;" class="btn btn-close"><div></div><div></div></button>
							</div>
							<div class="modal-body">
								<div class="d-flex flex-column">
									<div class="form-control m-0 mb-3">
										<input type="search" placeholder="Buscar" v-model="txtSearchTercero" @keyup="search('modal_tercero')" id="labelInputName">
									</div>
									<div class="form-control m-0 mb-3">
										<label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultadosTercero}}</span></label>
									</div>
								</div>
								<div class="overflow-auto max-vh-50 overflow-x-hidden" >
									<table class="table table-hover fw-normal">
										<thead>
											<tr>
												<th>CC/NIT</th>
												<th>Nombre</th>
											</tr>
										</thead>
										<tbody>
											<tr v-for="(data,index) in arrTercerosCopy" @dblclick="selectItem('tercero',data)" :key="index">
												<td>{{data.codigo}}</td>
												<td>{{data.nombre}}</td>
											</tr>
										</tbody>
									</table>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div v-show="isModalCdp" class="modal">
					<div class="modal-dialog modal-lg" >
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">Buscar Disponibilidad</h5>
								<button type="button" @click="isModalCdp=false;" class="btn btn-close"><div></div><div></div></button>
							</div>
							<div class="modal-body">
								<div class="d-flex flex-column">
									<div class="form-control m-0 mb-3">
										<input type="search" placeholder="Buscar" v-model="txtSearchCdp" @keyup="search('modal_cdp')">
									</div>
									<div class="form-control m-0 mb-3">
										<label class="form-label" for="labelInputName2">Resultados: <span class="fw-bold">{{txtResultadosCdp}}</span></label>
									</div>
								</div>
								<div class="overflow-auto max-vh-50 overflow-x-hidden" >
									<table class="table table-hover fw-normal">
										<thead>
											<tr class="text-center">
												<th>Código</th>
												<th>Objeto</th>
												<th>Valor</th>
											</tr>
										</thead>
										<tbody>
											<tr v-for="(data,index) in arrCdpsCopy" @dblclick="selectItem('cdp',data)" :key="index">
												<td>{{data.codigo}}</td>
												<td>{{data.objeto}}</td>
												<td class="text-right">{{formatMoney(data.valor)}}</td>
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
		<script src="Librerias/vue/vue.min.js"></script>
		<script type="module" src="vue/presupuesto_ccp/registro_contratos/js/functions_registro.js?<?= date('d_m_Y_h_i_s');?>"></script>
	</body>
</html>
