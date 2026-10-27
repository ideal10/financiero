<?php

header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
session_start();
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
    <title>:: IDEAL 10 - Presupuesto</title>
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
    <header>
        <table>
            <tr>
                <script>
                    barra_imagenes("ccpet");
                </script><?php cuadro_titulos(); ?>
            </tr>
        </table>
    </header>

    <form name="form2" method="post" action="">
        <section id="myapp" v-cloak>
            <div class="loading-container" v-show="isLoading">
                <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <nav>
                <table>
                    <tr><?php menu_desplegable("ccpet"); ?></tr>
                </table>
                    <div class="bg-white group-btn p-1">
                        <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Nuevo</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                            </svg>
                        </button>
                        <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Guardar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                            </svg>
                        </button>
                        <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Buscar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                            </svg>
                        </button>
                        <button type="button" @click="mypop=window.open('ccp-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Nueva ventana</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                            </svg>
                        </button>
                        <button type="button" @click="printExcel" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                            <span>Exportar Excel</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
                                <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
                            </svg>
                        </button>
                        <button type="button" onclick="location.href='ccp-ejecucionpresupuestal.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                            <span>Atr&aacute;s</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                            </svg>
                        </button>
                    </div>
            </nav>
            <article>
                <div class="bg-white">
                    <div>
                        <h2 class="titulos m-0">Reporte auxiliar por cuenta gastos</h2>
                        <p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>
                        <div class="d-flex w-50">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Fecha inicial:</label>
                                <input type="date" v-model="txtFechaInicial">
                            </div>
                            <div class="form-control">
                                <label class="form-label m-0" for="">Fecha final:</label>
                                <input type="date" v-model="txtFechaFinal">
                            </div>
                        </div>
                        <div class="d-flex">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Cuenta:</label>
                                <div class="d-flex">
                                    <input type="text" class="colordobleclik w-50" v-model="objCuenta.codigo" @change="search('cod_cuenta')" @dblclick="isModal=true">
                                    <input type="text" v-model="objCuenta.nombre" disabled>
                                </div>
                            </div>
                            <div class="form-control" v-show="selectOrden == 2">
                                <label class="form-label m-0" for="">Sector:</label>
                                <div class="d-flex">
                                    <input type="text" class="colordobleclik w-50" v-model="objSector.codigo" @change="search('cod_sector');changeSector()" @dblclick="isModalSector=true">
                                    <input type="text" v-model="objSector.nombre" disabled>
                                </div>
                            </div>
                            <div class="form-control" v-show="selectOrden == 2">
                                <label class="form-label m-0" for="">Programa:</label>
                                <div class="d-flex">
                                    <input type="text" class="colordobleclik w-50" v-model="objPrograma.codigo" @change="search('cod_programa');changePrograma()" @dblclick="isModalPrograma=true">
                                    <input type="text" v-model="objPrograma.nombre" disabled>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex">
                            <div class="form-control" v-show="selectOrden != 2">
                                <label class="form-label m-0" for="">BPIM:</label>
                                <div class="d-flex">
                                    <input type="text" v-model="objBpim.codigo" @change="search('cod_bpim')" @dblclick="isModalBpim=true" v-model="txtBpim" class="colordobleclik w-50">
                                    <input type="text" v-model="objBpim.nombre" disabled>
                                </div>
                            </div>
                            <div class="form-control">
                                <label class="form-label m-0" for="">Programático:</label>
                                <div class="d-flex">
                                    <input type="text" v-model="objProgramatico.codigo" @change="search('cod_programatico');changeProgramatico()" @dblclick="isModalProgramatico=true" v-model="txtProgramatico" class="w-50 colordobleclik">
                                    <input type="text" v-model="objProgramatico.nombre" disabled>
                                </div>
                            </div>
                            <div class="form-control" v-show="selectOrden == 2">
                                <label class="form-label m-0" for="">BPIM:</label>
                                <div class="d-flex">
                                    <input type="text" v-model="objBpim.codigo" @change="search('cod_bpim')" @dblclick="isModalBpim=true" v-model="txtBpim" class="colordobleclik w-50">
                                    <input type="text" v-model="objBpim.nombre" disabled>
                                </div>
                            </div>
                            <div class="form-control">
                                <label class="form-label m-0" for="">Fuente:</label>
                                <div class="d-flex">
                                    <input type="text" class="colordobleclik w-50" v-model="objFuente.codigo" @change="search('cod_fuente')" @dblclick="isModalFuente=true">
                                    <input type="text" v-model="objFuente.nombre" disabled>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Medio de pago:</label>
                                <select v-model="selectPago">
                                    <option value="0">Todos</option>
                                    <option value="CSF">CSF</option>
                                    <option value="SSF">SSF</option>
                                </select>

                            </div>
                            <div class="form-control">
                                <label class="form-label m-0" for="">Vigencia de gasto:</label>
                                <select v-model="selectVigencias">
                                    <option value="0">Todos</option>
                                    <option v-for="(data,index) in arrVigencias" :key="index" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
                                </select>
                            </div>
                            <div class="form-control">
                                <label class="form-label m-0" for="">Sección presupuestal:</label>
                                <select v-model="selectSecciones">
                                    <option value="0">Todos</option>
                                    <option v-for="(data,index) in arrSecciones" :key="index" :value="data.id_seccion_presupuestal">{{data.id_seccion_presupuestal+" - "+data.nombre}}</option>
                                </select>
                            </div>
                            <div class="w-50 form-control flex-column justify-end">
                                <label class="form-label m-0" for=""></label>
                                <button type="button" @click="genData" class="btn btn-primary">Generar</button>
                            </div>
                        </div>
                    </div>
                    <div>
                        <h2 class="titulos m-0">Detalles informe</h2>
                        <div class="table-responsive" style="height:35vh">
                            <table class="table table-hover fw-normal">
                                <thead>
                                    <tr>
                                        <th>Tipo comprobante</th>
                                        <th>Consecutivo</th>
                                        <th>Tercero</th>
                                        <th>Objeto</th>
                                        <th>Fecha</th>
                                        <th>Estado</th>
                                        <th>Valor</th>
                                    </tr>
                                </thead>
                                <tbody ref="tableData"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <!--MODALES-->
                <div v-show="isModal" class="modal">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Buscar cuentas</h5>
                                <button type="button" @click="isModal=false;" class="btn btn-close">
                                    <div></div>
                                    <div></div>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="d-flex flex-column">
                                    <div class="form-control m-0 mb-3">
                                        <input type="search" v-model="txtSearch" @keyup="search('modal')" placeholder="Buscar por código o nombre">
                                    </div>
                                    <div class="form-control m-0 p-2">
                                        <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultados}}</span></label>
                                    </div>
                                </div>
                                <div class="overflow-auto max-vh-50 overflow-x-hidden ">
                                    <table class="table table-hover fw-normal p-2">
                                        <thead>
                                            <tr>
                                                <th class="text-center">Item</th>
                                                <th>Código</th>
                                                <th>Nombre</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrCuentasCopy" :key="index" @dblclick="selectItem('modal',data)">
                                                <td>{{index+1}}</td>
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
                <div v-show="isModalFuente" class="modal">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Buscar fuentes</h5>
                                <button type="button" @click="isModalFuente=false;" class="btn btn-close">
                                    <div></div>
                                    <div></div>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="d-flex flex-column">
                                    <div class="form-control m-0 mb-3">
                                        <input type="search" v-model="txtSearchFuente" @keyup="search('modal_fuente')" placeholder="Buscar por código o nombre">
                                    </div>
                                    <div class="form-control m-0 p-2">
                                        <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultadosFuentes}}</span></label>
                                    </div>
                                </div>
                                <div class="overflow-auto max-vh-50 overflow-x-hidden ">
                                    <table class="table table-hover fw-normal p-2">
                                        <thead>
                                            <tr>
                                                <th class="text-center">Item</th>
                                                <th>Código</th>
                                                <th>Nombre</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrFuentesCopy" :key="index" @dblclick="selectItem('modal_fuente',data)">
                                                <td>{{index+1}}</td>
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
                <div v-show="isModalBpim" class="modal">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Buscar BPIM</h5>
                                <button type="button" @click="isModalBpim=false;" class="btn btn-close">
                                    <div></div>
                                    <div></div>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="d-flex flex-column">
                                    <div class="form-control m-0 mb-3">
                                        <input type="search" v-model="txtSearchBpim" @keyup="search('modal_bpim')" placeholder="Buscar por código o nombre">
                                    </div>
                                    <div class="form-control m-0 p-2">
                                        <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultadosBpim}}</span></label>
                                    </div>
                                </div>
                                <div class="overflow-auto max-vh-50 overflow-x-hidden ">
                                    <table class="table table-hover fw-normal p-2">
                                        <thead>
                                            <tr>
                                                <th class="text-center">Item</th>
                                                <th>Código</th>
                                                <th>Nombre</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrBpimCopy" :key="index" @dblclick="selectItem('modal_bpim',data)">
                                                <td>{{index+1}}</td>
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
                <div v-show="isModalProgramatico" class="modal">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Buscar programático</h5>
                                <button type="button" @click="isModalProgramatico=false;" class="btn btn-close">
                                    <div></div>
                                    <div></div>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="d-flex flex-column">
                                    <div class="form-control m-0 mb-3">
                                        <input type="search" v-model="txtSearchProgramatico" @keyup="search('modal_programatico')" placeholder="Buscar">
                                    </div>
                                    <div class="form-control m-0 p-2">
                                        <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultadosProgramatico}}</span></label>
                                    </div>
                                </div>
                                <div class="overflow-auto max-vh-50 overflow-x-hidden ">
                                    <table class="table table-hover fw-normal p-2">
                                        <thead>
                                            <tr>
                                                <th class="text-center">Item</th>
                                                <th>Indicador</th>
                                                <th>Nombre indicador</th>
                                                <th>Producto</th>
                                                <th>Nombre producto</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrProgramaticoCopy" :key="index" @dblclick="selectItem('modal_programatico',data)">
                                                <td>{{index+1}}</td>
                                                <td>{{data.codigo}}</td>
                                                <td>{{data.nombre}}</td>
                                                <td>{{data.cod_producto}}</td>
                                                <td>{{data.producto}}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div v-show="isModalPrograma" class="modal">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Buscar programas</h5>
                                <button type="button" @click="isModalPrograma=false;" class="btn btn-close">
                                    <div></div>
                                    <div></div>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="d-flex flex-column">
                                    <div class="form-control m-0 mb-3">
                                        <input type="search" v-model="txtSearchProgramas" @keyup="search('modal_programa')" placeholder="Buscar">
                                    </div>
                                    <div class="form-control m-0 p-2">
                                        <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultadosProgramas}}</span></label>
                                    </div>
                                </div>
                                <div class="overflow-auto max-vh-50 overflow-x-hidden ">
                                    <table class="table table-hover fw-normal p-2">
                                        <thead>
                                            <tr>
                                                <th class="text-center">Item</th>
                                                <th>Código</th>
                                                <th>Nombre</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrProgramasCopy" :key="index" @dblclick="selectItem('modal_programa',data)">
                                                <td>{{index+1}}</td>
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
                <div v-show="isModalSector" class="modal">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Buscar sectores</h5>
                                <button type="button" @click="isModalSector=false;" class="btn btn-close">
                                    <div></div>
                                    <div></div>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="d-flex flex-column">
                                    <div class="form-control m-0 mb-3">
                                        <input type="search" v-model="txtSearchSectores" @keyup="search('modal_sector')" placeholder="Buscar">
                                    </div>
                                    <div class="form-control m-0 p-2">
                                        <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultadosSectores}}</span></label>
                                    </div>
                                </div>
                                <div class="overflow-auto max-vh-50 overflow-x-hidden ">
                                    <table class="table table-hover fw-normal p-2">
                                        <thead>
                                            <tr>
                                                <th class="text-center">Item</th>
                                                <th>Código</th>
                                                <th>Nombre</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrSectoresCopy" :key="index" @dblclick="selectItem('modal_sector',data)">
                                                <td>{{index+1}}</td>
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
            </article>
        </section>
    </form>

    <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
    <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="presupuesto_ccpet/auxiliar_cuenta_gastos/ccp-auxiliarGastos.js?<?= date('d_m_Y_h_i_s'); ?>"></script>

</body>

</html>