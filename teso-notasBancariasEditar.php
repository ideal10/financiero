<?php

header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (empty($_SESSION)) {
    header("location: index.php");
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("u", "teso-notasBancariasBuscar.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang=es>

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 SAS - Parametrización</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
    <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
    <script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'para']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'para']); ?>

    <form name="form2" method="post" action="">
        <section id="myapp" v-cloak>
            <div id="cargando" v-show="isLoading" class="loading" style="z-index: 10000;">
                <span>Cargando...</span>
            </div>
            <nav>
                    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
                    	<div class="d-flex">
                        <button type="button" @click="window.location.href='teso-notasBancariasCrear.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Nuevo</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                            </svg>
                        </button>
                        <button type="button" @click="save()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Guardar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                            </svg>
                        </button>
                        <button type="button" @click="window.location.href='teso-notasBancariasBuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Buscar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                            </svg>
                        </button>
                        <button type="button" @click="mypop=window.open('para-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Nueva ventana</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                            </svg>
                        </button>
                        <button type="button" onclick="location.href='teso-notasBancariasBuscar.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                            <span>Atrás</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                            </svg>
                        </button>
                    </div>
                    	<?php getTemplateLegacy('legacyMenuSearch'); ?>
                    </div>
            </nav>
            <article>
                <div class="inicio">
                    <div>
                        <h2 class="titulos m-0">.: Agregar notas bancarias <span class="text-danger fw-bolder">*</span></h2>
                        <div class="d-flex justify-between w-75">
                            <div class="form-control w-25">
                                <label class="form-label">.: Consecutivo:</label>
                                <div class="d-flex">
                                    <button v-show="txtConsecutivo > 1" type="button" class="btn btn-primary" @click="editItem(--txtConsecutivo)">&lt;</button>
                                    <input type="text" style="text-align:center;" v-model="txtCodigo" @change="editItem(txtCodigo)">
                                    <button v-show="txtConsecutivo < txtMax" type="button" class="btn btn-primary" @click="editItem(++txtConsecutivo)">&gt;</button>
                                </div>
                            </div>
                            <div class="form-control w-25">
                                <label class="form-label">.: Tipo de nota <span class="text-danger fw-bolder">*</span>:</label>
                                <select v-model="selectNota">
                                    <option value="I">Ingreso</option>
                                    <option value="G">Gasto</option>
                                </select>
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="">.: Nombre <span class="text-danger fw-bolder">*</span>:</label>
                                <input type="text" v-model="txtNombre">
                            </div>
                        </div>
                    </div>
                    <div>
                        <h2 class="titulos m-0">.: Detalle nota bancaria</h2>
                        <div class="form-control w-75">
                            <label class="form-label" for="labelSelectName2">.: Concepto contable <span class="text-danger fw-bolder">*</span>:</label>
                            <select id="labelSelectName2" v-model="selectConcepto">
                                <option v-for="data in arrConceptos" :value="data.codigo" :key="data.codigo">{{data.codigo+"-"+data.tipo+"-"+data.nombre}}</option>
                            </select>
                        </div>
                        <div v-if="selectNota == 'I'">
                            <div class="form-control w-75">
                                <label class="form-label" for="">.: Cuenta presupuestal <span class="text-danger fw-bolder">*</span>:</label>
                                <div class="d-flex">
                                    <input type="text" v-model="objCuenta.codigo" @change="search('codigo_cuenta')" @dblclick="isModal=true" class="w-25 colordobleclik">
                                    <input type="text" v-model="objCuenta.nombre" disabled readonly>
                                </div>
                            </div>
                            <div class="form-control w-75">
                                <label class="form-label" for="">.: Fuente <span class="text-danger fw-bolder">*</span>:</label>
                                <div class="d-flex">
                                    <input type="text" v-model="objFuente.codigo" @change="search('codigo_fuente')" @dblclick="isModalFuente=true" class="w-25 colordobleclik">
                                    <input type="text" v-model="objFuente.nombre" disabled readonly>
                                </div>
                            </div>
                            <div v-if="txtType == 2" class="form-control w-75">
                                <label class="form-label" for="">.: Bienes <span class="text-danger fw-bolder">*</span>:</label>
                                <div class="d-flex">
                                    <input type="text" v-model="objBien.codigo" @change="search('codigo_bien')" @dblclick="isModalBienes=true" class="w-25 colordobleclik">
                                    <input type="text" v-model="objBien.nombre" disabled readonly>
                                </div>
                            </div>
                            <div v-if="txtType == 3" class="form-control w-75">
                                <label class="form-label" for="">.: Servicios <span class="text-danger fw-bolder">*</span>:</label>
                                <div class="d-flex">
                                    <input type="text" v-model="objServicio.codigo" @change="search('codigo_servicio')" @dblclick="isModalServicios=true" class="w-25 colordobleclik">
                                    <input type="text" v-model="objServicio.nombre" disabled readonly>
                                </div>
                            </div>
                            <div v-if="txtType == 4" class="form-control w-75">
                                <label class="form-label" for="">.: Complemento de ingreso <span class="text-danger fw-bolder">*</span>:</label>
                                <div class="d-flex">
                                    <input type="text" v-model="objComplemento.codigo" @change="search('codigo_complemento')" @dblclick="isModalComplemento=true" class="w-25 colordobleclik">
                                    <input type="text" v-model="objComplemento.nombre" disabled readonly>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </article>
            <!--MODALES-->
            <div v-show="isModal">
                <transition name="modal">
                    <div class="modal-mask">
                        <div class="modal-wrapper">
                            <div class="modal-container">
                                <table class="inicio ancho">
                                    <tr>
                                        <td class="titulos" colspan="2">.: Buscar cuenta presupuestal</td>
                                        <td class="cerrar" style="width:7%" @click="isModal = false">Cerrar</td>
                                    </tr>
                                </table>
                                <div class="bg-white">
                                    <div class="form-control m-0 p-2 w-inherit">
                                        <input type="search" placeholder="Buscar" @keyup="search('modal_cuenta')" v-model="txtSearch">
                                    </div>
                                    <p class="fw-bolder m-0 p-2">Resultados de búsqueda: {{ txtResultsModalCuentas}} </p>
                                    <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                                        <table class="table table-hover fw-normal">
                                            <thead>
                                                <tr>
                                                    <th>Cuenta</th>
                                                    <th>Descripción</th>
                                                    <th>Tipo</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr @dblclick="selectItemModal(data,'cuenta')" v-for="data in arrModalCuentas" :key="data.codigo">
                                                    <td>{{data.codigo}}</td>
                                                    <td>{{data.nombre}}</td>
                                                    <td>{{data.tipo}}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </transition>
            </div>
            <div v-show="isModalFuente">
                <transition name="modal">
                    <div class="modal-mask">
                        <div class="modal-wrapper">
                            <div class="modal-container">
                                <table class="inicio ancho">
                                    <tr>
                                        <td class="titulos" colspan="2">.: Buscar Fuente</td>
                                        <td class="cerrar" style="width:7%" @click="isModalFuente = false">Cerrar</td>
                                    </tr>
                                </table>
                                <div class="bg-white">
                                    <div class="form-control m-0 p-2 w-inherit">
                                        <input type="search" placeholder="Buscar" @keyup="search('modal_fuente')" v-model="txtSearchFuente">
                                    </div>
                                    <p class="fw-bolder m-0 p-2">Resultados de búsqueda: {{ txtResultsModalFuentes}} </p>
                                    <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                                        <table class="table table-hover fw-normal">
                                            <thead>
                                                <tr>
                                                    <th>Codigo</th>
                                                    <th>Nombre</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr @dblclick="selectItemModal(data,'fuente')" v-for="data in arrModalFuentes" :key="data.codigo">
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
                </transition>
            </div>
            <div v-show="isModalBienes">
                <transition name="modal">
                    <div class="modal-mask">
                        <div class="modal-wrapper">
                            <div class="modal-container">
                                <table class="inicio ancho">
                                    <tr>
                                        <td class="titulos" colspan="2">.: Buscar bienes</td>
                                        <td class="cerrar" style="width:7%" @click="isModalBienes = false">Cerrar</td>
                                    </tr>
                                </table>
                                <div class="bg-white">
                                    <div class="form-control m-0 p-2 w-inherit">
                                        <input type="search" placeholder="Buscar" @keyup="search('modal_bien')" v-model="txtSearchBien">
                                    </div>
                                    <p class="fw-bolder m-0 p-2">Resultados de búsqueda: {{ txtResultsModalBienes}} </p>
                                    <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                                        <table class="table table-hover fw-normal">
                                            <thead>
                                                <tr>
                                                    <th>Codigo</th>
                                                    <th>Nombre</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr @dblclick="selectItemModal(data,'bien')" v-for="data in arrModalBienes" :key="data.codigo">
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
                </transition>
            </div>
            <div v-show="isModalServicios">
                <transition name="modal">
                    <div class="modal-mask">
                        <div class="modal-wrapper">
                            <div class="modal-container">
                                <table class="inicio ancho">
                                    <tr>
                                        <td class="titulos" colspan="2">.: Buscar servicios</td>
                                        <td class="cerrar" style="width:7%" @click="isModalServicios = false">Cerrar</td>
                                    </tr>
                                </table>
                                <div class="bg-white">
                                    <div class="form-control m-0 p-2 w-inherit">
                                        <input type="search" placeholder="Buscar" @keyup="search('modal_servicio')" v-model="txtSearchServicio">
                                    </div>
                                    <p class="fw-bolder m-0 p-2">Resultados de búsqueda: {{ txtResultsModalServicios}} </p>
                                    <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                                        <table class="table table-hover fw-normal">
                                            <thead>
                                                <tr>
                                                    <th>Codigo</th>
                                                    <th>Nombre</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr @dblclick="selectItemModal(data,'servicio')" v-for="data in arrModalServicios" :key="data.codigo">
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
                </transition>
            </div>
            <div v-show="isModalComplemento">
                <transition name="modal">
                    <div class="modal-mask">
                        <div class="modal-wrapper">
                            <div class="modal-container">
                                <table class="inicio ancho">
                                    <tr>
                                        <td class="titulos" colspan="2">.: Buscar complemento de ingresos</td>
                                        <td class="cerrar" style="width:7%" @click="isModalComplemento = false">Cerrar</td>
                                    </tr>
                                </table>
                                <div class="bg-white">
                                    <div class="form-control m-0 p-2 w-inherit">
                                        <input type="search" placeholder="Buscar" @keyup="search('modal_complemento')" v-model="txtSearchComplemento">
                                    </div>
                                    <p class="fw-bolder m-0 p-2">Resultados de búsqueda: {{ txtResultsModalComplementos}} </p>
                                    <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                                        <table class="table table-hover fw-normal">
                                            <thead>
                                                <tr>
                                                    <th>Codigo</th>
                                                    <th>Nombre</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr @dblclick="selectItemModal(data,'complemento')" v-for="data in arrModalComplementos" :key="data.codigo">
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
                </transition>
            </div>
        </section>
    </form>
    <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
    <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="tesoreria/notas_bancarias/editar/teso-notasEditar.js?<?= date('d_m_Y_h_i_s'); ?>"></script>
    </div>
    </div>
</body>

</html>