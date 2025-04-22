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
		<style>
			[v-cloak]{display : none;}
		</style>
	</head>
	<body>
		<section id="myapp" v-cloak>
			<input type="hidden" value = "1" ref="pageType">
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
						<button type="button" @click="save()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Guardar</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path></svg>
						</button>
						<button type="button" onclick="location.href='ccpet-cdp_nomina_newBuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Buscar</span>
							<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path></svg>
						</button>
						<button type="button" @click="mypop=window.open('ccp-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span>Nueva ventana</span>
							<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path></svg>
						</button>
						<button type="button" @click="mypop=window.open('ccpet-cdp_nomina_newCrear.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
							<span class="group-hover:text-white">Duplicar pantalla</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path></svg>
						</button>
						<button type="button" @click="window.location.href='ccpet-cdp_nomina_newBuscar.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
							<span>Atras</span>
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path></svg>
						</button>
					</div>
				</nav>
				<article>
					<div class="w-100">
						<h2 class="titulos m-0">Elavorar Certificado de Disponibilidad Presupuestal</h2>
						
						<div class="d-flex w-100">
							<div class="form-control w-25" >
								<label class="form-label" for="">Tipo de movimiento:</label>
								<select v-model="tipoMovimiento">
									<option v-for="(data,index) in tiposDeMovimiento" :value="data.id" v-on:change="seleccionarFormulario()">
									{{ data.codigo }} - {{ data.descripcion}}</option>
								</select>
							</div>
							<div class="form-control">
								<p class="m-2" style="text-align: right;">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>
							</div>
						</div>
						<div class="d-flex w-100">
							<div class="form-control w-15">
								<label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
								<input type="date" v-model="fecha" class="text-center">
							</div>
							<div class="form-control w-15">
								<label class="form-label">Vigencia<span class="text-danger fw-bolder">*</span>:</label>
								<input type="text" v-model="vigencia" class="text-center" disabled readonly>
							</div>
							<div class="form-control w-15">
								<label class="form-label">Solicitud<span class="text-danger fw-bolder">*</span>:</label>
								<input type="text" v-model="objSolicitud.codigo" class="colordobleclik" @dblclick="modalSolicitud=true" readonly>
							</div>
							<div class="form-control w-15">
								<label class="form-label">Nomina<span class="text-danger fw-bolder">*</span>:</label>
								<input type="text" v-model="objSolicitud.nomina" class="text-center" disabled readonly>
							</div>
							<div class="form-control">
								<label class="form-label">Solicitante<span class="text-danger fw-bolder">*</span>:</label>
								<input type="text" v-model="solicitante">
                            </div>
						</div>
						<div class="d-flex">
							<div class="form-control">
								<label class="form-label m-0" for="">Objeto:</label>
								<textarea class="resize-vertical" rows="3" v-model="objeto" style="max-height:100px"></textarea>
							</div>
						</div>
					</div>
					<div class="overflow-auto max-vh-50 overflow-x-hidden p-2" >
						<div class="col-12">
							<table class="table table-hover fw-normal">
								<thead>
								<tr>
									<th class="text-center">Tipo de gasto</th>
									<th class="text-center">Sec. Presupuestal</th>
									
									<th class="text-center">Proyecto</th>
									<th class="text-center">Program&aacute;tico</th>
									<th class="text-center">Cuenta</th>
									<th class="text-center">Fuente</th>
									<th class="text-center">Valor</th>
									<th class="text-center">Saldo</th>
								</tr>
								</thead>
								<tbody>
									<tr v-for="(data, index) in arrDataCopy" :key="index" @dblclick="desplegarFuncionarios(data.proyecto, data.programatico, data.cuentaPresu, data.fuente, data.seccionPresu, data.centroCosto, data.nombreSeccionP, data.nombreProyecto)">
										<td class="text-center">{{data.cuentaPresu.substring(0, 3)}} - {{data.tipoPago}}</td>
										<td class="text-center">{{data.seccionPresu}} - {{data.nombreSeccionP}}</td>
										<td class="text-left">
											<span v-if="data.proyecto">{{ data.proyecto }} - {{ data.nombreProyecto }}</span>
											<span v-else>Presupuesto por Funcionamiento</span>
										</td>
										<td class="text-left">
											<span v-if="data.programatico">{{data.programatico}} - {{data.nombreProgramatico}}</span>
											<span v-else>N/T</span>
										</td>

										<td class="text-left">{{data.cuentaPresu}} - {{data.NombreCuentaP}}</td>
										<td><input type="text" v-model="valorFuentes[data.id]" class="colordobleclik" @click="optenerFuentes(data.tipoGasto, data.proyecto, data.programatico, data.cuentaPresu, data.fuente, data.seccionPresu)" readonly></td>
										<td class="text-right">{{formatonumero(data.valor)}}</td>
										<td class="text-right">{{formatonumero(data.saldo)}}</td>
									</tr>
									<tr>
										<td colspan="6"> Total:</td>
										<td>{{formatonumero(sumaTotal)}}</td>
									</tr>
								</tbody>
							</table>
						</div>
					</div>
				</article>
				<!-- MODALES -->
				<div v-show="modalSolicitud" class="modal">
					<div class="modal-dialog modal-xl">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">Solicitudes de Certificados de disponibiidad presupuestal</h5>
								<button type="button" @click="modalSolicitud=false;" class="btn btn-close"><div></div><div></div></button>
							</div>
							<div class="modal-body">
								<div class="overflow-auto max-vh-50 overflow-x-hidden" >
									<table class="table table-hover fw-normal">
										<thead>
											<tr>
												<th class="text-center">Código</th>
												<th class="text-center">Fecha</th>
												<th style="width: 50%;">Descripción</th>
											</tr>
										</thead>
										<tbody>
											<tr v-for="(vSolic,index) in solicitudes" :key="index" @click="selectItem('vSolic', vSolic)">
												<td class="text-center">{{vSolic.solicitud}}</td>
												<td class="text-center">{{vSolic.fecha}}</td>
												<td>{{vSolic.descripcion}}</td>
											</tr>
										</tbody>
									</table>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div v-show="modalFuncionarios" class="modal">
					<div class="modal-dialog modal-xl">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">Funcionarios</h5>
								<label for="">
									<strong>Sec. Presupuestal: </strong>{{seccionP_titulo}}&nbsp;&nbsp;
									<strong>Proyecto: </strong>{{proyecto_titulo}}
								</label>
								<button type="button" @click="modalFuncionarios=false;" class="btn btn-close"><div></div><div></div></button>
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
												<th class="text-center">Tipo de gasto</th>
												<th class="text-center">Funcionario</th>
												<th class="text-center">Program&aacute;tico</th>
												<th class="text-center">Cuenta</th>
												<th class="text-center">Fuente</th>
												<th class="text-center">Valor</th>
											</tr>
										</thead>
										<tbody>
											<tr v-for="(vFuncionario,index) in arrAuxDataFuncionarios" :key="index" @dblclick="desplegarDivFuncionario(vFuncionario.idAux)">
												<td class="text-center">{{vFuncionario.cuentaPresu.substring(0, 3)}} - {{vFuncionario.tipoPago}}</td>
												<td class="text-left">{{vFuncionario.nomFuncionario}}</td>
												<td class="text-center">{{vFuncionario.programatico}}</td>
												<td class="text-center">{{vFuncionario.cuentaPresu}}</td>
												<td><input type="text" v-model="valorFuentesG[vFuncionario.id]" class="colordobleclik" @dblclick="optenerFuentes(vFuncionario.tipoGasto, vFuncionario.proyecto, vFuncionario.programatico, vFuncionario.cuentaPresu, vFuncionario.fuente, vFuncionario.seccionPresu, vFuncionario.id)" readonly></td>
												<td class="text-center">{{vFuncionario.valor}}</td>
											</tr>
										</tbody>
									</table>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div v-show="modalDivFuncionario" class="modal">
					<div class="modal-dialog modal-xl">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">Dividir Funcionario</h5>
								<label for="">
									<strong>Sec. Presupuestal: </strong>{{seccionP_titulo}}&nbsp;&nbsp;
									<strong>Proyecto: </strong>{{proyecto_titulo}}
								</label>
								<button type="button" @click="modalDivFuncionario=false;" class="btn btn-close"><div></div><div></div></button>
							</div>
							<div class="modal-body">
								<div class="form-control w-50">
									<div class="d-flex ">
										<button type="button" class="btn btn-primary" @click="addItem('prev')">Adicionar</button>&nbsp;&nbsp;
										<button type="button" class="btn btn-primary" @click="delItem('prev')">Retirar</button>
										
									</div>
								</div>
								<div class="overflow-auto max-vh-50 overflow-x-hidden" >
									<table class="table table-hover fw-normal">
										<thead>
											<tr>
												<th class="text-center">Tipo de gasto</th>
												<th class="text-center">Funcionario</th>
												<th class="text-center">Program&aacute;tico</th>
												<th class="text-center">Cuenta</th>
												<th class="text-center">Fuente</th>
												<th class="text-center">Valor</th>
											</tr>
										</thead>
										<tbody>
											<tr v-for="(vDivFuncionario,index) in arrDataDivFuncionario" :key="index">
												<td class="text-center">{{vDivFuncionario.cuentaPresu.substring(0, 3)}} - {{vDivFuncionario.tipoPago}}</td>
												<td class="text-left">{{vDivFuncionario.nomFuncionario}}</td>
												<td class="text-center">{{vDivFuncionario.programatico}}</td>
												<td class="text-center">{{vDivFuncionario.cuentaPresu}}</td>
												<td><input type="text" v-model="valorFuentesG[vDivFuncionario.id]" class="colordobleclik" @dblclick="optenerFuentes(vDivFuncionario.tipoGasto, vDivFuncionario.proyecto, vDivFuncionario.programatico, vDivFuncionario.cuentaPresu, vDivFuncionario.fuente, vDivFuncionario.seccionPresu, vDivFuncionario.id)" readonly></td>
												<td class="text-center">{{vDivFuncionario.valor}}</td>

											</tr>
										</tbody>
									</table>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div v-show="modalFuentes" class="modal">
					<div class="modal-dialog modal-xl">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">Fuentes</h5>
								<button type="button" @click="modalFuentes=false;" class="btn btn-close"><div></div><div></div></button>
							</div>
							<div class="modal-body">
								<div class="overflow-auto max-vh-50 overflow-x-hidden" >
									<table class="table table-hover fw-normal">
										<thead>
											<tr>
												<th class="text-center">item</th>
												<th class="text-center">fuente</th>
												<th style="width: 50%;">origen</th>
											</tr>
										</thead>
										<tbody>
											<tr v-for="(vFuente,index) in dataFuente" :key="index" @click="selectItem('vFuente', vFuente)">
											<td class="text-center">{{index+1}}</td>
												<td class="text-center">{{vFuente.codigo_fuente}}</td>
												<td>{{vFuente.nombre}}</td>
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
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="presupuesto_ccpet/cdpNomina/js/registro_functions.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
	</body>
</html>
