<?php

header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!checkPermisoLegacy("r", "ccp-registroContratoCrear")) {
    header("location: index2");
    die();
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
    <title>IDEAL 10 SAS - Presupuesto</title>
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
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>

    <main id="myapp" v-cloak>
        <input type="hidden" value="2" ref="pageType">
        <div class="loading-container" v-show="isLoading">
            <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
        </div>
        <nav>
            <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
            	<div class="d-flex">
                <button type="button" @click="window.location.href='ccp-registroContratoCrear'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Nuevo</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                    </svg>
                </button>
                <button type="button" @click="window.location.reload()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Buscar</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                    </svg>
                </button>
                <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('ccp-principal.php','',''); mypop.focus();">
                    <span>Nueva ventana</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
                    </svg>
                </button>
                <button type="button" @click="mypop=window.open('ccp-registroContratoBuscar','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span class="group-hover:text-white">Duplicar pantalla</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
                    </svg>
                </button>
            </div>
            	<?php getTemplateLegacy('legacyMenuSearch'); ?>
            </div>
        </nav>
        <section class="bg-white">
            <div>
                <h2 class="titulos m-0">Buscar registros de contrato y/o resoluciones</h2>
            </div>

            <div class="d-flex">
                <div class="form-control w-25">
                    <label class="form-label m-0" for="">Consecutivo</label>
                    <input type="text" v-model="txtConsecutivo" @keyup.enter="getSearch(1,'buscar')">
                </div>

                <div class="form-control w-25">
                    <label class="form-label m-0" for="">CDP</label>
                    <input type="text" v-model="txtCdp" @keyup.enter="getSearch(1,'buscar')">
                </div>

                <div class="form-control">
                    <label class="form-label m-0" for="">Contrato o Act. Adm.</label>
                    <input type="text" v-model="txtContrato" @keyup.enter="getSearch(1,'buscar')">
                </div>

                <div class="form-control">
                    <label class="form-label m-0" for="">Codigo SECOP</label>
                    <input type="text" v-model="txtCodigoSecop" @keyup.enter="getSearch(1,'buscar')">
                </div>

                <div class="form-control">
                    <label class="form-label m-0" for="">Beneficiario</label>
                    <input type="text" v-model="txtTercero" placeholder="Documento o nombre" @keyup.enter="getSearch(1,'buscar')">
                </div>

                <div class="form-control">
                    <label class="form-label m-0" for="">Objeto</label>
                    <input type="text" v-model="txtObjeto" @keyup.enter="getSearch(1,'buscar')">
                </div>

                <div class="form-control w-15">
                    <label class="form-label m-0" for="">Fecha inicial</label>
                    <input type="date" v-model="strFechaInicial">
                </div>

                <div class="form-control w-15">
                    <label class="form-label m-0" for="">Fecha final</label>
                    <input type="date" v-model="strFechaFinal">
                </div>

                <div class="form-control w-35">
                    <label class="form-label m-0" for="">¿Es adicion?</label>
                    <select v-model="selectEsAdicion" @change="getSearch(1,'buscar')">
                        <option value="">Todos</option>
                        <option value="1">Sí</option>
                        <option value="0">No</option>
                    </select>
                </div>

                <div class="form-control w-35">
                    <label class="form-label m-0" for="">Por página:</label>
                    <select v-model="selectPorPagina" @change="getSearch(1,'buscar')">
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="250">250</option>
                        <option value="500">500</option>
                        <option value="1000">1000</option>
                        <option value="">Todo</option>
                    </select>
                </div>
                <div class="form-control justify-between w-15">
                    <div></div>
                    <button type="button" @click="getSearch(1,'buscar')" class="btn btn-primary">Buscar</button>
                </div>
            </div>

            <div class="table-responsive overflow-auto" style="height:55vh">
                <table class="table table-hover fw-normal">
                    <thead>
                        <tr>
                            <th class="text-center">Vigencia</th>
                            <th class="text-center">Consecutivo</th>
                            <th class="text-center" v-show="selectEsAdicion == '1'">Registro principal</th>
                            <th class="text-center">Fecha</th>
                            <th class="text-center">CDP</th>
                            <th class="text-center">Contrato</th>
                            <th class="text-center">Act. Adm.</th>
                            <th class="text-center">Codigo SECOP</th>
                            <th>Documento</th>
                            <th>Beneficiario</th>
                            <th>Objeto</th>
                            <th class="text-right">Valor</th>
                            <th class="text-center">Estado</th>
                            <th class="text-center">Opciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='ccp-registroContratoEditar?id='+data.id">
                            <td class="text-center">{{data.vigencia}}</td>
                            <td class="text-center">{{data.codigo}}</td>
                            <td class="text-center" v-show="selectEsAdicion == '1'">{{data.codigo_principal}}</td>
                            <td class="text-center" style="width: 6%;">{{data.fecha}}</td>
                            <td class="text-center">{{data.cdp}}</td>
                            <td class="text-center">{{data.contrato}}</td>
                            <td class="text-center">{{data.acto_adm}}</td>
                            <td class="text-center">{{data.secop_codigo}}</td>
                            <td>{{data.tercero}}</td>
                            <td>{{data.beneficiario}}</td>
                            <td style="width: 35%;">{{data.objeto}}</td>
                            <td class="text-right">{{viewFormatNumber(data.valor)}}</td>
                            <td class="text-center">
                                <span :class="[data.estado == 'S' ? 'badge-warning' : ((data.estado == 'N') ? 'badge-danger' : 'badge-success')]" class="badge">
                                    {{ (data.estado == 'S') ? "Pendiente respuesta" : ((data.estado == 'N') ? "Anulado" : "Aprobado") }}
                                </span>
                            </td>
                            <td class="text-center">
                                <button v-show="data.estado == 'S'" type="button" class="btn btn-danger btn-sm m-1" @click="anular(data.id)">
                                    Anular
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="arrData.length > 0" class="list-pagination-container">
                <p>Página {{ intPagina }} de {{ intTotalPaginas }} - Resultados: {{intTotalResultados}}</p>
                <ul class="list-pagination">
                    <li v-show="intPagina > 1" @click="getSearch(intPagina = 1,'buscar')">
                        << </li>
                    <li v-show="intPagina > 1" @click="getSearch(--intPagina,'buscar')">
                        << /li>
                    <li v-for="(pagina,index) in arrBotones" :class="intPagina == pagina ? 'active' : ''" @click="getSearch(pagina,'buscar')" :key="index">{{pagina}}</li>
                    <li v-show="intPagina < intTotalPaginas" @click="getSearch(++intPagina,'buscar')">></li>
                    <li v-show="intPagina < intTotalPaginas" @click="getSearch(intPagina = intTotalPaginas,'buscar')">>></li>
                </ul>
            </div>
        </section>
    </main>
    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script type="module" src="presupuesto_ccpet/registroContrato/js/registro_functions.js?v=" <?= date('d_m_Y_h_i_s') ?>></script>
    </div>
    </div>
</body>

</html>