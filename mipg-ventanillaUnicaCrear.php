<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION)) {
	header("location: index.php");
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Herramientas MIPG</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'meci']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'meci']); ?>
	<section id="myapp" v-cloak>
		<div class="loading-container" v-show="isLoading">
			<p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
		</div>
		<div class="main-container">
			<nav>
				<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
					<div class="d-flex">
					<button type="button" @click="save" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
						<span>Guardar</span>
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
							<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
						</svg>
					</button>
					<button type="button" onclick="location.href='mipg-ventanillaUnicaBuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
						<span>Buscar</span>
						<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
							<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
						</svg>
					</button>
					<button type="button" @click="mypop=window.open('meci-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
						<span>Nueva ventana</span>
						<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
							<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
						</svg>
					</button>
					<button type="button" @click="mypop=window.open('mipg-ventanillaUnicaCrear.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
						<span class="group-hover:text-white">Duplicar pantalla</span>
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
							<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
						</svg>
					</button>
				</div>
					<?php getTemplateLegacy('legacyMenuSearch'); ?>
				</div>
			</nav>
			<article>
				<!--TABS-->
				<div ref="rTabs" class="nav-tabs bg-white p-1">
					<div class="nav-item active" @click="showTab(1)">&nbsp&nbspInformación General&nbsp&nbsp</div>
					<div class="nav-item" @click="showTab(2)">&nbsp&nbspInformación Remitente&nbsp&nbsp</div>
					<div class="nav-item" @click="showTab(3)">&nbsp&nbspAsignar Responsables&nbsp&nbsp</div>
					<div class="nav-item" @click="showTab(4)">&nbsp&nbspArchivos Adjuntos&nbsp&nbsp</div>
				</div>
				<!--CONTENIDO TABS-->
				<div ref="rTabsContent" class="nav-tabs-content bg-white">
					<div class="nav-content active"><!--Pestaña 1-->
						<h2 class="titulos m-0">Radicar documento</h2>
						<div class="bg-white">
							<p class="m-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>
							<div class="d-flex w-100">
								<div class="form-control w-25">
									<label class="form-label" for="">Divipola<span class="text-danger fw-bolder">*</span>:</label>
									<input type="text" class="text-center" v-model="txtDivipola" disabled readonly>
								</div>
								<div class="form-control">
									<label class="form-label" for="">Número Radicación<span class="text-danger fw-bolder">*</span>:</label>
									<input type="text" class="text-center" v-model="txtRadicado" disabled readonly>
								</div>
								<div class="form-control">
									<label class="form-label" for="">Fecha<span class="text-danger fw-bolder">*</span>:</label>
									<input type="text" class="text-center" v-model="txtFecha" disabled readonly>
								</div>
								<div class="form-control">
									<label class="form-label" for="">hora<span class="text-danger fw-bolder">*</span>:</label>
									<input type="text" class="text-center" v-model="txtHora" disabled readonly>
								</div>
							</div>
							<div class="d-flex w-100">
								<div class="form-control">
									<label class="form-label" for="">Tipo Radicación<span class="text-danger fw-bolder">*</span>: </label>
									<select id="labelSelectName2" v-model="selectTipoRadica" @change="cambioTipoRadica">
										<option value="0">:::: Seleccione.... :::</option>
										<option v-for="(data,index) in arrTipoRadica" :key="index" :value="data">
											{{index + 1}} - {{ data.nombre}} ({{data.tipoPQR}})
										</option>
									</select>
								</div>
								<div class="form-control w-25">
									<label class="form-label" for="">Fecha Limite<span class="text-danger fw-bolder">*</span>:</label>
									<input type="text" class="text-center" v-model="txtFechaLimite" disabled readonly>
								</div>
							</div>
							<div class="d-flex w-100">
								<div class="form-control">
									<label class="form-label" for="">Descripción<span class="text-danger fw-bolder">*</span>:</label>
									<input type="text" class="text-center" v-model="txtDescripcion">
								</div>
							</div>
							<div class="d-flex w-100">
								<div class="form-control flex-row w-15 align-items-center">
									<label class="form-label m-0" for="">Telefónica:</label>
									<input type="checkbox" v-model="checkTelefonica">
								</div>
								<div class="form-control flex-row w-15 align-items-center">
									<label class="form-label m-0" for="">Escrita:</label>
									<input type="checkbox" v-model="checkEscrita">
								</div>

								<div class="form-control flex-row w-15 align-items-center">
									<label class="form-label m-0" for="">Email:</label>
									<input type="checkbox" v-model="checkEmail">
								</div>
								<div class="form-control w-25">
									<label class="form-label" for="">Formato de Solicitud<span class="text-danger fw-bolder">*</span>:</label>
									<select id="labelselectTipopqr" v-model="selectTipopqr">
										<option value="O" selected>O - Oficio</option>
										<option value="F" selected>F - Formato PQRSDF</option>
										<option value="E" selected>E - Correo Electrónico/option>
										<option value="P" selected>P - Pagina WEB</option>
									</select>
								</div>
								<div class="form-control">
									<label class="form-label" for="">Folios<span class="text-danger fw-bolder">*</span>:</label>
									<input type="text" class="text-center" v-model="txtFolios">
								</div>
							</div>
						</div>
					</div>
					<div class="nav-content"><!--Pestaña 2-->
						<h2 class="titulos m-0">Datos del Remitente</h2>
						<div class="bg-white">
							<div class="d-flex w-100">
								<div class="form-control w-25">
									<label class="form-label" for="">Documento Remitente<span class="text-danger fw-bolder">*</span>:</label>
									<input type="text" class="colordobleclik" @dblclick="isModal=true" @change="search('documento', 'objTercero')" v-model="objTercero.documento">
								</div>
								<div class="form-control">
									<label class="form-label" for="">Nombre Remitente<span class="text-danger fw-bolder">*</span>:</label>
									<input type="text" v-model="objTercero.nombre">
								</div>
							</div>
							<div class="d-flex w-100">
								<div class="form-control">
									<label class="form-label" for="">Dirección<span class="text-danger fw-bolder">*</span>:</label>
									<input type="text" class="text-center" v-model="objTercero.direccion">
								</div>
							</div>
							<div class="d-flex w-100">
								<div class="form-control">
									<label class="form-label" for="">Email<span class="text-danger fw-bolder">*</span>:</label>
									<input type="text" class="text-center" v-model="objTercero.email">
								</div>
							</div>
							<div class="d-flex w-100">
								<div class="form-control w-25">
									<label class="form-label" for="">Telefono<span class="text-danger fw-bolder">*</span>:</label>
									<input type="text" class="text-center" v-model="objTercero.telefono">
								</div>
								<div class="form-control w-25">
									<label class="form-label" for="">Celular<span class="text-danger fw-bolder">*</span>:</label>
									<input type="text" class="text-center" v-model="objTercero.celular">
								</div>
								<div class="form-control">
								</div>
							</div>
						</div>
					</div>
					<div class="nav-content"><!--Pestaña 3-->
						<h2 class="titulos m-0">Elegir Responsables</h2>
						<div class="bg-white">
							<div class="d-flex w-100">
								<div class="form-control w-25">
									<label class="form-label" for="">Documento Funcionario<span class="text-danger fw-bolder">*</span>:</label>
									<input type="text" class="colordobleclik" @dblclick="isModal2=true" @change="search2('documento', 'objFuncionario')" v-model="objFuncionario.documento">
								</div>
								<div class="form-control">
									<label class="form-label" for="">Nombre Funcionario<span class="text-danger fw-bolder">*</span>:</label>
									<input type="text" v-model="objFuncionario.nombre" disabled readonly>
								</div>
								<div class="form-control justify-between w-25">
									<label for=""></label>
									<button type="button" class="btn btn-primary" @click="agregarFuncionario()">Agregar Funcionario</button>
								</div>
							</div>
							<div class="table-responsive">
								<table class="table table-hover fw-normal">
									<thead>
										<tr class="text-center">
											<th>documento</th>
											<th>nombre</th>
											<th>cargo</th>
											<th>Dependencia</th>
											<th>Responsable</th>
											<th>Estado</th>
											<th></th>
										</tr>
									</thead>
									<tbody>
										<tr v-for="(data,index) in listaFuncionarios" :key="index">
											<td class="text-center">{{data.funDocumento}}</td>
											<td>{{data.funNombre}}</td>
											<td class="text-center">{{data.funNombreCargo}}</td>
											<td class="text-center">{{data.funNombreArea}}</td>
											<td class="d-flex justify-center">
												<div class="d-flex align-items-center ">
													<label :for="'labelCheckName'+index" class="form-switch">
														<input type="checkbox" :id="'labelCheckName'+index" :checked="data.funResponsable" @change="changeStatus(index)">
														<span></span>
													</label>
												</div>
											</td>
											<td class="text-center">
												<span :class="[data.funEstado =='S' ? 'badge-success' : 'badge-danger']" class="badge">{{ data.funEstado == "S" ? "Activo" : "Inactivo"}}</span>
											</td>

											<td class="text-center">
												<button type="button" class="btn btn-danger btn-sm m-1" @click="deleteFuncionario(index)">
													Eliminar
												</button>
											</td>
										</tr>
									</tbody>
								</table>
							</div>
						</div>
					</div>
					<div class="nav-content"><!--Pestaña 4-->
						<h2 class="titulos m-0">Cargar Archivos Adjuntos</h2>
						<div class="bg-white">
							<div class="d-flex w-100">
								<div class="form-control w-75">
									<label class="form-label" for="inputFile">Seleccionar Archivo<span class="text-danger fw-bolder">*</span>:</label>
									<input type="file" id="inputFile" @change="agregarArchivo">
								</div>
								<div class="form-control justify-between w-25">


								</div>
							</div>
							<div class="table-responsive">
								<table class="table table-hover fw-normal">
									<thead>
										<tr class="text-center">
											<th>Nombre del Archivo</th>
											<th>Tamaño</th>
											<th>Acciones</th>
										</tr>
									</thead>
									<tbody>
										<tr v-for="(archivo, index) in listaArchivos" :key="index">
											<td>{{ archivo.name }}</td>
											<td>{{ (archivo.size / 1024).toFixed(2) }} KB</td>
											<td class="text-center">
												<button type="button" class="btn btn-danger btn-sm m-1" @click="eliminarArchivo(index)">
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
				<div class="modal-dialog modal-lg">
					<div class="modal-content">
						<div class="modal-header">
							<h5 class="modal-title">Buscar terceros</h5>
							<button type="button" @click="isModal=false;" class="btn btn-close">
								<div></div>
								<div></div>
							</button>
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
							<div class="overflow-auto max-vh-50 overflow-x-hidden">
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
				<div class="modal-dialog modal-lg">
					<div class="modal-content">
						<div class="modal-header">
							<h5 class="modal-title">Buscar Funcionarios</h5>
							<button type="button" @click="isModal2=false;" class="btn btn-close">
								<div></div>
								<div></div>
							</button>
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
							<div class="overflow-auto max-vh-50 overflow-x-hidden">
								<table class="table table-hover fw-normal">
									<thead>
										<tr>
											<th>Item</th>
											<th>Nombre</th>
											<th>Documento</th>
											<th>Cargo</th>
										</tr>
									</thead>
									<tbody>
										<tr v-for="(data,index) in arrFuncionariosCopy" @dblclick="selectItem2(data)" :key="index">
											<td>{{index+1}}</td>
											<td>{{data.nombre}}</td>
											<td>{{data.documento}}</td>
											<td>{{data.nombrecargo}}</td>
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
	<script src="node_modules/vue/dist/vue.min.js"></script>
	<script src="node_modules/axios/dist/axios.min.js"></script>
	<script type="module" src="vue/herramientas_mipg/ventanilla_unica/crear/mipg-ventanillaUnicaCrear.js?<?= date('d_m_Y_h_i_s'); ?>"></script>
	</div>
	</div>
</body>

</html>