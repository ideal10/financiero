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
    if(!checkPermisoLegacy("w","teso-ingresoInternoCrear")){
		header("location: index2");
		die();
	}
?>
<!DOCTYPE >
<html lang=es>
	<head>
    <meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Tesorería</title>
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
				<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>

        <main id="myapp" v-cloak>
            <input type="hidden" value = "1" ref="pageType">
            <div class="loading-container" v-show="isLoading" >
                <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <nav>
                <table>
                    <tr><?php menu_desplegable("teso");?></tr>
                </table>
                <div class="bg-white group-btn p-1" id="newNavStyle">
                    <button type="button" @click="save()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span><?=$data['botones']['guardar']['nombre'] != "" ? $data['botones']['guardar']['nombre'] : "Guardar"?></span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z">
                            </path>
                        </svg>
                    </button>
                    <button type="button" @click="window.location.href='teso-ingresoInternoBuscar'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span><?=$data['botones']['buscar']['nombre'] != "" ? $data['botones']['buscar']['nombre'] : "Buscar"?></span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path></svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('teso-principal.php','',''); mypop.focus();">
                        <span><?=$data['botones']['ventana']['nombre'] != "" ? $data['botones']['ventana']['nombre'] : "Nueva ventana"?></span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"/></svg>
                    </button>
                    <button type="button" @click="mypop=window.open('teso-ingresoInternoCrear','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span><?=$data['botones']['duplicar_ventana']['nombre'] != "" ? $data['botones']['duplicar_ventana']['nombre'] : "Duplicar ventana"?></span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path></svg>
                    </button>
                    <button type="button" @click="window.location.href='teso-ingresoInternoBuscar'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                        <span><?=$data['botones']['atras']['nombre'] != "" ? $data['botones']['atras']['nombre'] : "Atrás"?></span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path></svg>
                    </button>
                </div>
            </nav>
            <section class="bg-white">
                <div>
                    <div>
                        <div class="d-flex w-50">
                            <div class="form-control">
                                <label class="form-label">Tipo de movimiento:</label>
                                <select v-model="selectMovimiento">
                                    <option value="101">Crear documento</option>
                                    <option value="301">Reversar documento</option>
                                </select>
                            </div>
                        </div>
                        <div v-if="selectMovimiento == 101">
                            <h2 class="titulos m-0">Comprobante de Ingresos</h2>
                            <p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
                            <div class="w-100">
                                <div class="d-flex">
                                    <div class="d-flex w-50">
                                        <div class="form-control w-25">
                                            <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
                                            <input type="date" v-model="txtFecha">
                                        </div>
                                        <div class="form-control w-50">
                                            <label class="form-label">No. Liquidacion <span class="text-danger fw-bolder">*</span>:</label>
                                            <input type="text" class="bg-warning cursor-pointer" v-model="objLiquidacion.codigo" @dblclick="isModal=true" @change="search('cod_liquidacion')" >
                                        </div>
                                        <div class="form-control">
                                            <label class="form-label">Recaudado en <span class="text-danger fw-bolder">*</span>:</label>
                                            <select v-show="!isSsf" v-model="selectRecaudo" @change="getRecaudo">
                                                <option value="banco">Banco</option>
                                                <option value="caja">Caja</option>
                                            </select>
                                            <select v-show="isSsf" v-model="selectRecaudo">
                                                <option value="banco">Medio de pago</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="d-flex w-50" v-if="selectRecaudo=='banco'">
                                        <div class="form-control">
                                            <label class="form-label">Cuenta <span class="text-danger fw-bolder">*</span>:</label>
                                            <div class="d-flex">
                                                <input type="text" class="w-25 bg-warning cursor-pointer" v-model="objCuenta.cuenta_banco" @dblclick="modalPago" @change="search('cod_cuenta')" >
                                                <input type="text" :value="objCuenta.nombre" disabled>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex w-50" v-if="selectRecaudo=='caja'">
                                        <div class="form-control">
                                            <label class="form-label">Caja <span class="text-danger fw-bolder">*</span>:</label>
                                            <div class="d-flex">
                                                <input type="text" class="w-25 bg-warning cursor-pointer" v-model="objCuentaCaja.cuenta_caja" @change="search('cod_cuenta')" readonly>
                                                <input type="text" :value="objCuentaCaja.nombre" disabled>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex">
                                    <div class="d-flex w-50">
                                        <div class="form-control ">
                                            <label class="form-label">Total :</label>
                                            <input type="text" :value="objLiquidacion.valortotal ? formatNum(objLiquidacion.valortotal) : ''" disabled>
                                        </div>
                                    </div>
                                    <div class="d-flex w-50">
                                        <div class="form-control">
                                            <label class="form-label">Contribuyente:</label>
                                            <div class="d-flex">
                                                <input type="text" class="w-25" :value="objLiquidacion.tercero" disabled>
                                                <input type="text" :value="objLiquidacion.nombre" disabled>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex w-100">
                                <div class="form-control">
                                    <label class="form-label">Concepto <span class="text-danger fw-bolder">*</span>:</label>
                                    <textarea rows="3" :value="objLiquidacion.concepto" disabled></textarea>
                                </div>
                            </div>
                            <h2 class="titulos m-0">Detalle</h2>
                            <div class="table-responsive" style="height:30vh">
                                <table class="table">
                                    <thead class="text-center">
                                        <tr>
                                            <th>Ingreso</th>
                                            <th>Sección presupuestal</th>
                                            <th>Fuente</th>
                                            <th>Valor</th>
                                        </tr>
                                    </thead>
                                    <tbody class="fw-normal ">
                                        <tr v-for="(data,index) in objLiquidacion.det" :key="index">
                                            <td>{{data.codigo_ingreso+"-"+data.nombre_ingreso}}</td>
                                            <td>{{data.codigo_cc+"-"+data.nombre_centro}}</td>
                                            <td>{{data.codigo_fuente+"-"+data.nombre_fuente}}</td>
                                            <td class="text-right">{{formatNum(data.valor)}}</td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="3" class="fw-bold text-right">Total</td>
                                            <td class="text-right">{{objLiquidacion.valortotal ? formatNum(objLiquidacion.valortotal) : ''}}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        <div v-if="selectMovimiento == 301">
                            <h2 class="titulos m-0">Reversar ingreso interno</h2>
                            <p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
                            <div class="w-100">
                                <div class="d-flex">
                                    <div class="form-control">
                                        <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="date" v-model="txtFechaRev">
                                    </div>
                                    <div class="form-control pb-3">
                                        <label class="form-label">No. de ingreso <span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="text" class="bg-warning cursor-pointer" v-model="objRecibo.id_recibos" @dblclick="isModalReversar=true" @change="search('cod_recibo')" >
                                    </div>
                                </div>
                                <div class="d-flex">
                                    <div class="form-control">
                                        <label class="form-label">Descripción <span class="text-danger fw-bolder">*</span>:</label>
                                        <textarea rows="3" v-model="txtConceptoRev"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <div v-show="isModalReversar" class="modal">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Buscar ingresos</h5>
                            <button type="button" @click="isModalReversar=false;" class="btn btn-close"><div></div><div></div></button>
                        </div>
                        <div class="modal-body">
                            <div class="d-flex flex-column">
                                <div class="form-control m-0 mb-3">
                                    <input type="search" placeholder="Buscar" v-model="txtSearchReversar" @keyup="search('modal_recibo')" id="labelInputName">
                                </div>
                                <div class="form-control m-0 mb-3">
                                    <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultadosReversar}}</span></label>
                                </div>
                            </div>
                            <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                                <table class="table table-hover fw-normal">
                                    <thead class="text-center">
                                        <tr>
                                            <th>No. Ingreso</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(data,index) in arrIngresosReversarCopy" :key="index" @dblclick="selectItem(data,'modal_recibo')">
                                            <td class="text-center">{{data.id_recibos}}</td>
                                            <td class="text-right">{{formatNum(data.valor)}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div v-show="isModal" class="modal">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Buscar Reconocimiento de ingresos</h5>
                            <button type="button" @click="isModal=false;" class="btn btn-close"><div></div><div></div></button>
                        </div>
                        <div class="modal-body">
                            <div class="d-flex flex-column">
                                <div class="form-control m-0 mb-3">
                                    <input type="search" placeholder="Buscar" v-model="txtSearchLiquidacion" @keyup="search('modal_liquidacion')" id="labelInputName">
                                </div>
                                <div class="form-control m-0 mb-3">
                                    <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultadosliquidacion}}</span></label>
                                </div>
                            </div>
                            <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                                <table class="table table-hover fw-normal">
                                    <thead class="text-center">
                                        <tr>
                                            <th>Código</th>
                                            <th>Nombre</th>
                                            <th>Concepto</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(data,index) in arrLiquidacionCopy" :key="index" @dblclick="selectItem(data,'modal_liquidacion')">
                                            <td>{{data.codigo}}</td>
                                            <td>{{data.nombre}}</td>
                                            <td>{{data.concepto}}</td>
                                            <td class="text-right">{{data.total_format}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div v-show="isModalCuenta" class="modal">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Buscar cuentas</h5>
                            <button type="button" @click="isModalCuenta=false;" class="btn btn-close"><div></div><div></div></button>
                        </div>
                        <div class="modal-body">
                            <div class="d-flex flex-column">
                                <div class="form-control m-0 mb-3">
                                    <input type="search" placeholder="Buscar" v-model="txtSearchCuenta" @keyup="search('modal_cuenta')" id="labelInputName">
                                </div>
                                <div class="form-control m-0 mb-3">
                                    <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultadosCuenta}}</span></label>
                                </div>
                            </div>
                            <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                                <table class="table table-hover fw-normal">
                                    <thead>
                                        <tr>
                                            <th>Banco</th>
                                            <th>Nombre</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr  v-for="(data,index) in arrCuentasCopy" :key="index" @dblclick="selectItem(data,'modal_cuenta')">
                                            <td>{{data.cuenta_banco}}</td>
                                            <td>{{data.nombre}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div v-show="isModalMedioDePago" class="modal">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Buscar Medios de pago</h5>
                            <button type="button" @click="isModalMedioDePago=false;" class="btn btn-close"><div></div><div></div></button>
                        </div>
                        <div class="modal-body">
                            <div class="d-flex flex-column">
                                <div class="form-control m-0 mb-3">
                                    <input type="search" placeholder="Buscar" v-model="txtSearchMediosDePago" @keyup="search('modal_medios_de_pago')" id="labelInputName">
                                </div>
                                <div class="form-control m-0 mb-3">
                                    <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultadosMediosDePago}}</span></label>
                                </div>
                            </div>
                            <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                                <table class="table table-hover fw-normal">
                                    <thead>
                                        <tr>
                                            <th>Cuenta</th>
                                            <th>Nombre</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr  v-for="(data,index) in arrMediosDePagoCopy" :key="index" @dblclick="selectItem(data,'modal_cuenta')">
                                            <td>{{data.cuenta}}</td>
                                            <td>{{data.nombre}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
		<script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
		<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="tesoreria/ingresos/js/functions_ingreso_interno.js?<?= date('d_m_Y_h_i_s');?>"></script>
	</body>
</html>
