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
		<title>:: IDEAL 10 - Contabilidad</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
        <script type="text/javascript" src="css/programas.js"></script>
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
	</head>
	<body>
		<header>
			<table>
				<tr><script>barra_imagenes("cont");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>

		<form name="form2" method="post" action="">
			<section id="myapp" v-cloak >
                <div class="loading-container" v-show="isLoading" >
                    <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
                </div>
				<nav>
                    <table>
						<tr><?php menu_desplegable("cont");?></tr>
					</table>
                    <div class="bg-white group-btn p-1">
                        <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Guardar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path></svg>
                        </button>
                        <button type="button" onclick="mypop=window.open('plan-agenda','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span class="group-hover:text-white">Agenda</span>
                            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path></svg>
                        </button>
                        <button type="button" onclick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Nueva ventana</span>
                            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path></svg>
                        </button>
                        <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('cont-conciliacionNuevo','','');mypop.focus();">
                            <span class="group-hover:text-white">Duplicar pantalla</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path></svg>
                        </button>
                        <button type="button" @click="" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
                            <span>Exportar PDF</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!-- !Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. --><path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path></svg>
                        </button>
                        <button type="button" @click="" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                            <span>Exportar Excel</span>
                            <svg class="fill-black group-hover:fill-white w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. --><path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path></svg>
                        </button>
                    </div>
				</nav>
				<article>
                    <div  class="bg-white">
                        <div>
                            <h2 class="titulos m-0">Conciliacion Bancaria NICSP</h2>
                            <div class="d-flex">
                                <div class="form-control w-25">
                                    <label class="form-label m-0" for="">Fecha inicial:</label>
                                    <input type="date" v-model="txtFechaInicial">
                                </div>
                                <div class="form-control w-25">
                                    <label class="form-label m-0" for="">Fecha final:</label>
                                    <input type="date" v-model="txtFechaFinal">
                                </div>
                                <div class="form-control">
                                    <label class="form-label m-0" for="">Cuenta:</label>
                                    <div class="d-flex">
                                        <input type="text" class="bg-warning w-25 cursor-pointer" @dblclick="isModal=true" v-model="objCuenta.codigo" @change="search('cod_cuenta')">
                                        <input type="text" disabled v-model="objCuenta.nombre">
                                    </div>
                                </div>
                                <div class="form-control justify-between">
                                    <label class="form-label m-0" for=""></label>
                                    <div class="d-flex">
                                        <button type="button" class="btn btn-primary me-2" @click="generate()">Conciliar</button>
                                        <button type="button" class="btn btn-primary" @click="redirect()">Auxiliar contable</button>
                                    </div>
                                </div>
                            </div>
                            <h2 class="titulos m-0">Conciliar Cuentas</h2>
                            <table class="table fw-normal">
                                <tbody>
                                    <tr>
                                        <td colspan="5" class="fw-bold">Saldo extracto bancario</td>
                                        <td class="text-right">{{formatNum(txtSaldoExtracto)}}</td>
                                        <td colspan="3" class="fw-bold">Diferencia</td>
                                        <td class="text-right">{{formatNum(txtDiferencia)}}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Débitos no concilidados</td>
                                        <td class="text-right">{{ formatNum(txtDebitoNoConciliado)}}</td>
                                        <td class="fw-bold">Créditos no concilidados</td>
                                        <td class="text-right">{{ formatNum(txtCreditoNoConciliado)}}</td>
                                        <td class="fw-bold">Débitos conciliados</td>
                                        <td class="text-right">{{formatNum(txtDebitoConciliado)}}</td>
                                        <td class="fw-bold" colspan="3">Créditos conciliados</td>
                                        <td class="text-right" >{{formatNum(txtCreditoConciliado)}}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Saldo inicial libros</td>
                                        <td class="text-right">{{formatNum(txtSaldoInicial)}}</td>
                                        <td class="fw-bold">Saldo final libros</td>
                                        <td class="text-right">{{formatNum(txtSaldoFinal)}}</td>
                                        <td class="fw-bold">- Débitos no conciliados</td>
                                        <td class="text-right">{{ formatNum(txtDebitoNoConciliado)}}</td>
                                        <td class="fw-bold">+ Créditos no conciliados</td>
                                        <td class="text-right">{{ formatNum(txtCreditoNoConciliado)}}</td>
                                        <td class="fw-bold">Saldo extracto calculado</td>
                                        <td class="text-right">{{ formatNum(txtSaldoExtractoCalculo)}}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="table-responsive">
                            <table  class="table fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th>Id</th>
                                        <th>Fecha</th>
                                        <th>Nombre comprobante</th>
                                        <th>Tipo Comprobante</th>
                                        <th>Centro de costo</th>
                                        <th>Tercero</th>
                                        <th>Detalle</th>
                                        <th>Cheque</th>
                                        <th>Débito</th>
                                        <th>Crédito</th>
                                        <th class="d-flex justify-center">
                                            <div class="d-flex align-items-center ">
                                                <label for="labelCheckAll" class="form-switch">
                                                    <input type="checkbox" id="labelCheckAll" v-model="isCheckAll" @change="changeAll()">
                                                    <span></span>
                                                </label>
                                            </div>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(data,index) in arrData" :key="index">
                                        <td>{{data.id_det}}</td>
                                        <td class="text-nowrap">{{data.fecha_format}}</td>
                                        <td>{{data.nombre_comp}}</td>
                                        <td class="text-center">{{data.numerotipo}}</td>
                                        <td class="text-center">{{data.centrocosto}}</td>
                                        <td>{{data.nombre_tercero}}</td>
                                        <td>{{data.concepto}}</td>
                                        <td class="text-center">{{data.cheque}}</td>
                                        <td class="text-right">{{formatNum(data.debito)}}</td>
                                        <td class="text-right">{{formatNum(data.credito)}}</td>
                                        <td class="d-flex justify-center">
                                            <div class="d-flex align-items-center">
                                                <label :for="'labelCheckName'+index" class="form-switch">
                                                    <input type="checkbox" :id="'labelCheckName'+index" :checked="data.is_checked" @change="changeStatus(index)">
                                                    <span></span>
                                                </label>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td class="fw-bold text-right" colspan="8">Total:</td>
                                        <td class="text-right">{{formatNum(txtTotalDebito)}}</td>
                                        <td class="text-right">{{formatNum(txtTotalCredito)}}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    <div v-show="isModal" class="modal">
                        <div class="modal-dialog modal-lg" >
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Buscar cuentas</h5>
                                    <button type="button" @click="isModal=false;" class="btn btn-close"><div></div><div></div></button>
                                </div>
                                <div class="modal-body">
                                    <div class="d-flex flex-column">
                                        <div class="form-control m-0 mb-3">
                                            <input type="search" v-model="txtSearch" @keyup="search('modal')" placeholder="Buscar cuenta, cuenta bancaria o nombre">
                                        </div>
                                        <div class="form-control m-0 p-2">
                                            <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultados}}</span></label>
                                        </div>
                                    </div>
                                    <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                                        <table class="table table-hover fw-normal p-2">
                                            <thead>
                                                <tr>
                                                    <th class="text-center">Item</th>
                                                    <th class="text-center">Nombre</th>
                                                    <th class="text-center">Cuenta</th>
                                                    <th class="text-center">Cuenta bancaria</th>
                                                    <th class="text-center">Tipo</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="(data,index) in arrCuentasCopy" :key="index" @dblclick="selectItem(data)">
                                                    <td>{{index+1}}</td>
                                                    <td>{{data.nombre}}</td>
                                                    <td>{{data.codigo}}</td>
                                                    <td>{{data.cuenta_banco}}</td>
                                                    <td>{{data.tipo}}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
				</article>
			</section>
		</form>

		<script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
		<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="contabilidad_vue/procesos/js/functions_conciliacion.js?<?= date('d_m_Y_h_i_s');?>"></script>

	</body>
</html>
