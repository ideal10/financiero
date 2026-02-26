<?php

	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require 'comun.inc';
	require 'funciones.inc';
    require_once 'Librerias/core/Helpers.php';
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
		<style>
			[v-cloak]{display : none;}
		</style>
	</head>
	<body>
		<section id="myapp" v-cloak>
            <?php
                getModal("modalTerceros");
                getModal("modalCdp");
                getModal("modalSupervisor");
            ?>
			<input type="hidden" value = "3" ref="pageType">
            <div class="loading-container" v-show="isLoading" >
                <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
            </div>
			<div class="main-container overflow-auto max-h-100">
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
						<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="location.href='ccp-registroContratoCrear'">
							<span>Nuevo</span>
							<svg viewBox="0 -960 960 960" ><path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"/></svg>
						</button>
						<button type="button" @click="save()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
						<button type="button" class="btn btn-white btn-white-hover d-flex justify-between align-items-center" @click="pdf();">
							<span>Exportar PDF</span>
							<svg viewBox="0 0 512 512"><path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"/></svg>
						</button>
					</div>
				</nav>
				<article>
					<div ref="rTabs" class="nav-tabs bg-white p-1">
						<div class="nav-item" :class="tabs == '1' ? 'active' : ''" @click="tabs='1';">Información general</div>
						<div class="nav-item" :class="tabs == '2' ? 'active' : ''" @click="tabs='2';">Precontractual</div>
						<div class="nav-item" :class="tabs == '3' ? 'active' : ''" @click="tabs='3';">Contractual</div>
						<div class="nav-item" :class="tabs == '4' ? 'active' : ''" @click="tabs='4';">Postcontractual</div>
						<div class="nav-item" :class="tabs == '6' ? 'active' : ''" @click="tabs='6';">Minuta</div>
                        <div v-if="isAdicion" class="nav-item" :class="tabs == '5' ? 'active' : ''" @click="tabs='5';">Adiciones</div>
					</div>

					<div>
						<div class="bg-white" v-show="tabs == 1">
							<div>
								<h2 class="titulos m-0">Registro de contratos y/o resoluciones</h2>
								<div class="d-flex">
									<div class="form-control w-15">
										<label class="form-label" for="">Consecutivo:</label>
										<div class="d-flex">
											<button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
											<input type="text"  style="text-align:center;" v-model="consecutivo" readonly>
											<button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
										</div>
									</div>
									<div class="form-control w-15">
										<label class="form-label">Fecha de registro <span class="text-danger fw-bolder">*</span></label>
										<input type="date" v-model="fecha" class="text-center">
									</div>
                                    <div class="form-control w-15">
										<label class="form-label">Fecha de inicio</label>
										<input type="date" v-model="strFechaInicio" @change="calcularFechaFinal" class="text-center">
									</div>
                                    <div class="form-control w-15">
										<label class="form-label">Fecha de terminación</label>
										<input type="date" v-model="strFechaTerminacion" class="text-center" disabled>
									</div>
                                    <div class="form-control w-25">
                                        <label for="labelCheckName5" class="me-2">¿Tiene adiciones? </label>
										<div class="d-flex ">
											<label for="labelCheckName5" class="form-switch">
												<input type="checkbox" id="labelCheckName5" v-model="isAdicion">
												<span></span>
											</label>
										</div>
									</div>
									<div class="form-control w-25">
										<label class="form-label" for="">CDP</label>
										<input type="text" v-model="codCdp" disabled>
									</div>

									<div class="form-control w-25">
										<label class="form-label" for="">Tipo documento</label>
										<select v-model="tipoDocumento">
											<option value=""></option>
											<option value="1">Tipo de contrato</option>
											<option value="2">Acto administrativo</option>
										</select>
									</div>

									<div class="form-control w-15" v-show="tipoDocumento==1">
										<label class="form-label" for="">Tipo de Contrato</label>
										<select v-model="tipoContrato">
											<option value="">Seleccione</option>
											<option value="1">Obra</option>
											<option value="2">Consultora servicio</option>
											<option value="3">Suministro y/o compraventa</option>
											<option value="4">Prestacion de servicios profesionales</option>
											<option value="5">Otro</option>
                                            <option value="6">Prestacion de servicios de apoyo a la gestion</option>
										</select>
									</div>

									<div class="form-control w-15" v-show="tipoDocumento==1">
										<label class="form-label" for="">Número contrato<span class="text-danger fw-bolder">*</span></label>
										<input type="text" v-model="numeroContrato" class="text-center">
									</div>

									<div class="form-control w-15" v-show="tipoDocumento==2">
										<label class="form-label" for="">Acto administrativo<span class="text-danger fw-bolder">*</span></label>
										<input type="text" v-model="numero_acto" class="text-center">
									</div>

									<div class="form-control w-15" v-show="tipoDocumento==2">
										<label class="form-label" for="">Fecha acto adm.<span class="text-danger fw-bolder">*</span></label>
										<input type="date" v-model="fecha_acto" class="text-center">
									</div>
								</div>
								<div class="d-flex">
									<div class="form-control">
										<label class="form-label" for="">Objeto</label>
										<textarea type="text" v-model="objeto" rows="1" class="resize-vertical" style="max-height:100px;"></textarea>
									</div>
								</div>

								<div class="d-flex">
									<div class="form-control">
										<label class="form-label" for="">Tercero<span class="text-danger fw-bolder">*</span></label>
										<div class="d-flex">
											<input type="number" v-model="terceroDoc" @change="getSearch(1,'terceros',terceroDoc);" @dblclick="isModalTercero=true;getSearch(1,'terceros')" class="colordobleclik w-25">
											<input type="text" v-model="terceroName" disabled readonly>
										</div>
									</div>

									<div class="form-control w-25">
										<label class="form-label" for="">Banco<span class="text-danger fw-bolder">*</span></label>
										<div class="d-flex">
											<input type="number" :value="numCuentaBanco" disabled>
										</div>
									</div>
								</div>

                                <div class="d-flex">
									<div class="form-control">
										<label class="form-label" for="">Supervisor<span class="text-danger fw-bolder"></span></label>
										<div class="d-flex">
											<input type="number" v-model="supervisor" @change="getSearch(1,'supervisor',supervisor);" @dblclick="isModalSupervisor=true;getSearch(1,'supervisor')" class="colordobleclik w-25">
											<input type="text" v-model="supervisorName" disabled readonly>
										</div>
									</div>

									<div class="form-control w-25">
										<label class="form-label" for="">Area<span class="text-danger fw-bolder"></span></label>
										<div class="d-flex">
											<input type="text" :value="codArea" disabled>
										</div>
									</div>
								</div>

								<div class="d-flex w-100">
									<div class="form-control w-15">
										<label class="form-label" for="">PAA<span class="text-danger fw-bolder">*</span></label>
										<input type="text" v-model="codPaa" class="text-center">
									</div>
									<div class="form-control w-25">
										<label class="form-label" for="">Modalidad</label>
										<input type="text" v-model="nombreModalidad">
									</div>

									<div class="form-control w-15">
										<label class="form-label" for="">Valor contrato<span class="text-danger fw-bolder">*</span></label>
										<input type="text" class="text-right" v-model="valorFormat" @input="formatInputNumber('valorFormat', 'valor')">
									</div>

									<div class="form-control w-15">
										<label class="form-label" for="">Duración (Meses)<span class="text-danger fw-bolder">*</span></label>
										<input type="text" v-model="duracion" @keyup="calcularFechaFinal" class="text-center">
									</div>

									<div class="form-control w-15">
										<label class="form-label" for="">Duración (Días)<span class="text-danger fw-bolder">*</span></label>
										<input type="text" v-model="duracion_dias" @keyup="calcularFechaFinal" class="text-center">
									</div>

									<div class="form-control w-15">
										<label class="form-label" for="">Garantias<span class="text-danger fw-bolder">*</span></label>
										<select v-model="garantias">
											<option value="">Seleccione</option>
											<option value="S">Si</option>
											<option value="N">No</option>
										</select>
									</div>
								</div>

								<div class="d-flex">
									<div class="form-control">
										<label class="form-label" for="">Forma de pago<span class="text-danger fw-bolder">*</span></label>
										<input type="text" v-model="formaPago">
									</div>
                                    <div class="form-control">
										<label class="form-label" for="">URL SECOP</label>
										<input type="text" v-model="strSecopUrl">
									</div>
                                    <div class="form-control">
										<label class="form-label" for="">Código SECOP</label>
										<input type="text" v-model="strSecopCodigo">
									</div>
									<div class="form-control">
										<label class="form-label" for="">ingresa almacen</label>
										<select v-model="ingresaAlmacen">
											<option value="N">No ingresa</option>
											<option value="S">Si ingresa</option>
										</select>
									</div>
								</div>

								<div class="bg-white" v-show="ingresaAlmacen == 'N'">
									<h2 class="titulos m-0">Items</h2>
									<div class="d-flex w-100">
										<div class="form-control ">
											<label class="form-label" for="">Descripción<span class="text-danger fw-bolder">*</span>:</label>
											<input type="text" v-model="descripcion">
										</div>
										<div class="form-control w-50">
											<label class="form-label" for="">Unidad de Medida<span class="text-danger fw-bolder">*</span>:</label>
											<input type="text" class="text-center" v-model="unidadMedida">
										</div>
										<div class="form-control w-25">
											<label class="form-label" for="">Cantidad<span class="text-danger fw-bolder">*</span>:</label>
											<input type="text" class="text-center" v-model="cantidad" @change="calcularSubTotal('no_almacen')">
										</div>
										<div class="form-control w-25">
											<label class="form-label">Valor unitario <span class="text-danger fw-bolder">*</span>:</label>
											<input type="text" class="text-right" v-model="valorUnitarioFormat" @input="formatInputNumber('valorUnitarioFormat', 'valorUnitario')" @change="calcularSubTotal('no_almacen')">
										</div>
										<div class="form-control w-25">
											<label class="form-label">Subtotal <span class="text-danger fw-bolder">*</span>:</label>
											<input type="text" class="text-right" v-model="viewFormatNumber(subTotal)" disabled>
										</div>
										<div class="form-control justify-between w-25">
											<label for=""></label>
											<button type="button" class="btn btn-primary" @click="addItem()">Agregar Item</button>
										</div>
									</div>
									<div class="table-responsive" style="height: 250px;">
										<table class="table table-hover fw-normal">
											<thead>
												<tr class="text-center">
													<th>No</th>
													<th>Descripción</th>
													<th>Unidad de Medida</th>
													<th>Valor Unitario</th>
													<th>Cantidad</th>
													<th>Subtotal</th>
													<th>Eliminar</th>
												</tr>
											</thead>
											<tbody>
												<tr v-for="(data,index) in arrayItems" :key="index">
													<td>{{index+1}}</td>
													<td>{{data.descripcion}}</td>
													<td class="text-center">{{data.unidad}}</td>
													<td class="text-right">{{viewFormatNumber(data.valor)}}</td>
													<td class="text-center">{{data.cantidad}}</td>
													<td class="text-right">{{viewFormatNumber(data.subtotal)}}</td>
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
													<td>{{viewFormatNumber(totalItems)}}</td>
												</tr>
											</tfoot>
										</table>
									</div>
								</div>

								<div class="bg-white" v-show="ingresaAlmacen == 'S'">
									<h2 class="titulos m-0">Items</h2>
									<div class="d-flex w-50">
										<div class="form-control justify-between">
											<label class="form-label" for=""></label>
											<button type="button" class="btn btn-primary btn-sm" @click="downloadFormatoInventario()">Descargar plantilla</button>
										</div>

										<div class="form-control justify-between">
											<label class="form-label" for=""></label>
											<input type="file" @change="getFile(this)" accept="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel">
										</div>

										<div class="form-control justify-between">
											<label class="form-label" for=""></label>
											<button type="button" class="btn btn-primary btn-sm m-0" @click="cargueFormatoInventario()">Cargar plantilla</button>    
										</div>
									</div>
									
									<div class="d-flex w-100">
										<div class="form-control w-25">
											<label class="form-label" for="">Código articulo<span class="text-danger fw-bolder">*</span>:</label>
											<input type="text" class="colordobleclik" v-model="formArticulo.codigoArticulo" @dblclick="getDatosArticulos()" readonly>
										</div>

										<div class="form-control">
											<label class="form-label" for="">Descripción<span class="text-danger fw-bolder">*</span>:</label>
											<input type="text" v-model="formArticulo.nombreArticulo" readonly>
										</div>
										<div class="form-control w-50">
											<label class="form-label" for="">Unidad de Medida<span class="text-danger fw-bolder">*</span>:</label>
											<input type="text" class="text-center" v-model="formArticulo.unidadMedida" readonly>
										</div>
										<div class="form-control w-25">
											<label class="form-label" for="">Cantidad<span class="text-danger fw-bolder">*</span>:</label>
											<input type="number" class="text-center" v-model="formArticulo.cantidad" @change="calcularSubTotal('si_almacen')">
										</div>
										<div class="form-control w-25">
											<label class="form-label">Valor unitario <span class="text-danger fw-bolder">*</span>:</label>
											<input type="text" class="text-right" v-model="formArticulo.valorUnitarioFormat" @input="formatInputNumberArray('formArticulo.valorUnitarioFormat', 'formArticulo.valorUnitario')" @change="calcularSubTotal('si_almacen')">
										</div>
										<div class="form-control w-25">
											<label class="form-label">Subtotal <span class="text-danger fw-bolder">*</span>:</label>
											<input type="text" class="text-right" :value="viewFormatNumber(formArticulo.subTotal)" readonly>
										</div>
										<div class="form-control justify-between w-25">
											<label for=""></label>
											<button type="button" class="btn btn-primary" @click="addItem('almacen')">Agregar Item</button>
										</div>
									</div>
									<div class="table-responsive" style="height: 250px;">
										<table class="table table-hover fw-normal">
											<thead>
												<tr class="text-center">
													<th>No</th>
													<th>Código articulo</th>
													<th>Descripción</th>
													<th>Unidad de Medida</th>
													<th>Cantidad</th>
													<th>Valor Unitario</th>
													<th>Subtotal</th>
													<th>Eliminar</th>
												</tr>
											</thead>
											<tbody>
												<tr v-for="(data,index) in listArticulosAgregados" :key="index">
													<td>{{index+1}}</td>
													<td class="text-center">{{ data.codigo_articulo }}</td>
													<td>{{data.nombre_articulo}}</td>
													<td class="text-center">{{data.unidad_medida}}</td>
													<td class="text-center">{{data.cantidad}}</td>
													<td class="text-right">{{viewFormatNumber(data.valor_unitario)}}</td>
													<td class="text-right">{{viewFormatNumber(data.subtotal)}}</td>
													<td>
														<div class="d-flex justify-center">
															<button type="button" @click="delItem(index, 'articulo')" class="btn btn-danger">x</button>
														</div>
													</td>
												</tr>
											</tbody>
											<tfoot>
												<tr class="bg-secondary fw-bold text-right">
													<td colspan="6">Total</td>
													<td>{{viewFormatNumber(valorTotalArticulos)}}</td>
												</tr>
											</tfoot>
										</table>
									</div>
								</div>
							</div>
						</div>

						<div class="bg-white" v-show="tabs == 2">
							<h2 class="titulos m-0">Anexos precontractuales</h2>
							<div class="table-responsive">
								<table class="table fw-normal">
									<thead>
										<tr class="text-center">
											<th style="width: 70%;">Nombre de archivo</th>
											<th>Opción</th>
										</tr>
									</thead>
									<tbody>
										<tr>
											<td class="text-center">Certificado de plan de compras</td>
											<td class="text-center">
                                                <div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'compras')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.precontractual.certificado_plan_compras != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.precontractual.certificado_plan_compras" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
										<tr>
											<td class="text-center">Certificado de banco de proyectos</td>
											<td class="text-center">
                                                <div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'proyectos')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.precontractual.certificado_banco_proyectos != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.precontractual.certificado_banco_proyectos" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
										<tr>
											<td class="text-center">Certificado de disponibilidad</td>
											<td class="text-center">
                                                <div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'disponibilidad')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.precontractual.certificado_disponibilidad != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.precontractual.certificado_disponibilidad" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
										<tr>
											<td class="text-center">Estudio del sector</td>
											<td class="text-center">
                                                <div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'sector')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.precontractual.estudio_sector != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.precontractual.estudio_sector" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
										<tr>
											<td class="text-center">Estudio previo</td>
											<td class="text-center">
                                                <div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'previo')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.precontractual.estudio_previo != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.precontractual.estudio_previo" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
										<tr>
											<td class="text-center">Matriz de riesgos</td>
											<td class="text-center">
                                                <div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'matriz')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.precontractual.matriz_riesgos != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.precontractual.matriz_riesgos" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
										<tr>
											<td class="text-center">Otro</td>
											<td class="text-center">
                                                <div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'otro')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.precontractual.otro != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.precontractual.otro" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
									</tbody>
								</table>
							</div>
						</div>

						<div class="bg-white" v-show="tabs == 3">
							<h2 class="titulos m-0">Anexos contractuales</h2>
							<div class="table-responsive">
								<table class="table table-hover fw-normal">
									<thead>
										<tr class="text-center">
											<th style="width: 70%;">Nombre de archivo</th>
											<th>Opción</th>
										</tr>
									</thead>
									<tbody>
										<tr>
											<td class="text-center">Pliego de condiciones</td>
											<td class="text-center">
												<div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'pliego')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.contractual.pliego_condiciones != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.contractual.pliego_condiciones" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
										<tr>
											<td class="text-center">Resolución de adjudicación</td>
											<td class="text-center">
												<div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'resolucion')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.contractual.resolucion_adjudicacion != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.contractual.resolucion_adjudicacion" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
										<tr>
											<td class="text-center">Contrato</td>
											<td class="text-center">
												<div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'contrato')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.contractual.contrato != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.contractual.contrato" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
										<tr>
											<td class="text-center">Designacion y/o contrato supervision e interventoria</td>
											<td class="text-center">
												<div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'designacion')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.contractual.designacion_interventoria != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.contractual.designacion_interventoria" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>

										<tr>
											<td class="text-center">Otro</td>
											<td class="text-center">
												<div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'otro_contractual')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.contractual.otro != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.contractual.otro" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
									</tbody>
								</table>
							</div>
						</div>

						<div class="bg-white" v-show="tabs == 4">
							<h2 class="titulos m-0">Anexos Poscontractuales</h2>
							<div class="table-responsive">
								<table class="table table-hover fw-normal">
									<thead>
										<tr class="text-center">
											<th style="width: 70%;">Nombre de archivo</th>
											<th>Opción</th>
										</tr>
									</thead>
									<tbody>
										<tr>
											<td class="text-center">Aprobación de polizas</td>
											<td class="text-center">
												<div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'aprobacion')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.postcontractual.aprobacion != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.postcontractual.aprobacion" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
										<tr>
											<td class="text-center">Acta de inicio</td>
											<td class="text-center">
												<div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'acta_inicio')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.postcontractual.acta_inicio != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.postcontractual.acta_inicio" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
										<tr>
											<td class="text-center">Informes</td>
											<td class="text-center">
												<div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'informes')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.postcontractual.informes != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.postcontractual.informes" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
										<tr>
											<td class="text-center">Modificaciones</td>
											<td class="text-center">
												<div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'modificaciones')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.postcontractual.modificaciones != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.postcontractual.modificaciones" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
										<tr>
											<td class="text-center">Acta de terminación</td>
											<td class="text-center">
												<div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'acta_terminacion')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.postcontractual.acta_terminacion != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.postcontractual.acta_terminacion" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
										<tr>
											<td class="text-center">Acta de liquidación</td>
											<td class="text-center">
												<div class="d-flex align-items-center">
                                                    <div class="form-control ">
                                                        <input type="file" @change="uploadFile(this,'acta_liquidacion')" accept="application/pdf">
                                                    </div>
                                                    <div class="form-control justify-between" v-if="objDocumentos.postcontractual.acta_liquidacion != ''">
                                                        <a :href="'informacion/proyectos/temp/'+objDocumentos.postcontractual.acta_liquidacion" target="_blank"  class="btn btn-primary text-white">Archivo actual</a>
                                                    </div>
                                                </div>
											</td>
										</tr>
									</tbody>
								</table>
							</div>
						</div>
                        <div class="bg-white" v-show="tabs == 5">
                            <div class="d-flex">
                                <div class="form-control w-25">
                                    <label class="form-label" for="">CDP<span class="text-danger fw-bolder">*</span></label>
                                    <input type="text" v-model="objAdicion.consvigencia" class="colordobleclik" @dblclick="isModalCdp=true;intTipoCdp=2;getSearch(1,'cdp')" readonly>
                                </div>
                                <div class="form-control">
                                    <label class="form-label" for="">Objeto</label>
                                    <input type="text" :value="objAdicion.objeto" disabled>
                                </div>
                                <div class="form-control w-25">
                                    <label class="form-label" for="">BPIM</label>
                                    <input type="text" :value="objAdicion.bpim" disabled>
                                </div>
                                <div class="form-control w-25">
                                    <label class="form-label" for="">Area</label>
                                    <input type="text" :value="objAdicion.nombre_area" disabled>
                                </div>
                                <div class="form-control w-25">
                                    <label class="form-label" for="">Duración (Meses)</label>
                                    <input type="text" v-model="objAdicion.meses" class="text-center">
                                </div>
                                <div class="form-control w-25">
                                    <label class="form-label" for="">Duración (Dias)</label>
                                    <input type="text" v-model="objAdicion.dias" class="text-center" >
                                </div>
                                <div class="form-control w-25">
                                    <label class="form-label" for="">Valor</label>
                                    <input type="text" v-model="objAdicion.valor_format" @input="formatInputNumber('objAdicion.valor_format', 'objAdicion.valor',true)" class="text-right">
                                </div>
                                <div class="form-control justify-between w-25">
                                    <div></div>
                                    <button type="button" @click="addItem('adiciones')" class="btn btn-primary">Agregar</button>
                                </div>
                            </div>
                            <div class="table-responsive overflow-auto" style="height:55vh">
                                <table class="table fw-normal">
                                    <thead>
                                        <tr class="text-center">
                                            <th>CDP</th>
                                            <th>Objeto</th>
                                            <th>BPIM</th>
                                            <th>Area</th>
                                            <th>Meses</th>
                                            <th>Dias</th>
                                            <th>Valor</th>
                                            <th>Opciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(data,index) in arrAdiciones" :key="index">
                                            <td class="text-center">{{data.consvigencia}}</td>
                                            <td>{{data.objeto}}</td>
                                            <td>{{data.bpim}}</td>
                                            <td class="text-center text-nowrap">{{data.nombre_area}}</td>
                                            <td class="text-center">{{data.meses}}</td>
                                            <td class="text-center">{{data.dias}}</td>
                                            <td class="text-right">{{viewFormatNumber(data.valor)}}</td>
                                            <td>
                                                <div class="d-flex justify-center">
                                                    <button type="button" @click="delItem(index,'adiciones')" class="btn btn-sm btn-danger btn-danger-hover d-flex justify-between align-items-center">
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td colspan="6" class="bg-secondary fw-bold text-right">Total</td>
                                            <td class="text-right fw-bold">{{viewFormatNumber(intTotalAdiciones)}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="bg-white" v-show="tabs == 6">
                            <div class="d-flex">
                                <div class="form-control justify-between w-25">
                                    <h2 class="titulos m-0">Generación de minuta de contrato</h2>
                                    <div>
                                        Genere la minuta:
                                    </div>
                                    <button type="button" @click="generarMinuta()" class="btn btn-primary">Generar minuta</button>
                                    <br>
                                    <div>
                                        Descargue el acta de inicio:
                                    </div>
                                    <button type="button" @click="downloadActaInicio()" class="btn btn-success">Descargar Acta de inicio</button>
                                </div>
                            </div>
                            
                        </div>
					</div>
				</article>

				<div v-show="modalBanco" class="modal">
                    <div class="modal-dialog modal-sm" >
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Bancos</h5>
                                <button type="button" @click="modalBanco=false;" class="btn btn-close"><div></div><div></div></button>
                            </div>
                            <div class="modal-body">
                                <div class="d-flex flex-column">
                                    <div class="form-control m-0 mb-3">
                                        <input type="search" v-model="txtSearchBanco" @keyup="filter('txtModalBanco')" placeholder="Busca por documento o nombre">
                                    </div>
                                </div>
                                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                                    <table class="table table-hover fw-normal">
                                        <thead>
                                            <tr>
                                                <th class="text-center">Número cuenta</th>
                                                <th>Tipo cuenta</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(banco,index) in bancos" :key="index" @dblclick="selectItem(banco,'banco')">
                                                <td class="text-center">{{banco.numero_cuenta}}</td>
                                                <td>{{banco.tipo_cuenta}}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

				<div v-show="isModalArticulo" class="modal">
					<div class="modal-dialog modal-xl">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">Listado de articulos registrados</h5>
								<button type="button" @click="isModalArticulo=false;" class="btn btn-close"><div></div><div></div></button>
							</div>
							<div class="modal-body">
								<div class="d-flex">
									<div class="form-control justify-between">
										<label class="form-label m-0" for=""></label>
										<input type="search" v-model="searchArticulo" placeholder="Busca por código o nombre de articulo" @keyup.enter="getDatosArticulos()">
									</div>

									<div class="form-control w-25">
										<label class="form-label m-0" for="">Por página:</label>
										<select class="text-center" v-model="selectPorPagina">
											<option value="25">25</option>
											<option value="50">50</option>
											<option value="100">100</option>
											<option value="250">250</option>
											<option value="500">500</option>
											<option value="1000">1000</option>
											<option value="">Todo</option>
										</select>
									</div>

									<div class="form-control justify-between text-center w-25">
										<label class="form-label m-0" for=""></label>
										<button type="button" @click="getDatosArticulos()" class="btn btn-primary">Buscar</button>
									</div>
								</div>
								<div class="overflow-auto max-vh-50 overflow-x-hidden" >
									<table class="table table-hover fw-normal">
										<thead>
											<tr class="text-center">
												<th>Código</th>
												<th>Nombre</th>
												<th>Unidad</th>
											</tr>
										</thead>
										<tbody>
											<tr v-show="listArticulos.length == 0">
												<td colspan="3">
													<div style="text-align: center; font-size:large" class="h4 text-center">
														No hay articulos registrados en el sistema
													</div>
												</td>
											</tr>

											<tr v-for="(data,index) in listArticulos" :key="index" @click="selectItem(data, 'articulo')">
												<td class="text-center w-15">{{ data.cod_articulo }}</td>
												<td>{{ data.nombre }}</td>
												<td class="text-center w-15">{{ data.unidad }}</td>
											</tr>
										</tbody>
									</table>
								</div>

								<div v-if="listArticulos.length > 0" class="list-pagination-container">
									<p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
									<ul class="list-pagination">
										<li v-show="paginaActual > 1" @click="getDatosArticulos(paginaActual = 1)"><< </li>
										<li v-show="paginaActual > 1" @click="getDatosArticulos(--paginaActual)"><</li>
										<li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDatosArticulos(pagina)" :key="index">{{pagina}}</li>
										<li v-show="paginaActual < intTotalPaginas" @click="getDatosArticulos(++paginaActual)">></li>
										<li v-show="paginaActual < intTotalPaginas" @click="getDatosArticulos(paginaActual = intTotalPaginas)" >>></li>
									</ul>
								</div>
							</div>
						</div>
					</div>
				</div>

			</div>
		</section>
		<script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="presupuesto_ccpet/registroContrato/js/registro_functions.js?v=<?=rand()?>"></script>
	</body>
</html>
