<?php
/**
 * RETIRED: Presupuesto > Buscar CDP now lives at presupuesto/procesos/cdp/buscar
 * (app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpController.php,
 * Modules\Presupuesto\Cdp\BusquedaCdpQuery, CdpCompletoRecorder and
 * AnulacionCdpRecorder), which lists, opens, annuls and exports the same CDPs.
 * This page only forwards old links and menu entries there; the code below is
 * kept only as a record.
 */
header('Location: presupuesto/procesos/cdp/buscar');
exit;
?>
<?php

    header("Cache-control: no-cache, no-store, must-revalidate");
    header("Content-Type: text/html;charset=utf8");
    require 'comun.inc';
    require 'funciones.inc';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!checkPermisoLegacy("r", "ccp-gestioncdp")) {
        header("location: index2");
        die();
    }
    
    $linkbd = conectar_v7();
    $linkbd->set_charset("utf8");
    cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
    date_default_timezone_set("America/Bogota");

    if (!checkPermisoLegacy("r", "ccp-gestioncdp.php")) {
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
    <title>IDEAL 10 - Presupuesto</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
    <script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>

    <form name="form2" method="post" action="">
        <section id="myapp" v-cloak>
            <input type="hidden" value="3" ref="pageType">
            <div class="loading-container" v-show="isLoading">
                <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <nav>
                <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
                	<div class="d-flex">
                    <button type="button" @click="window.location.href='ccp-gestioncdp.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Nuevo</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                        </svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('ccp-principal.php','',''); mypop.focus();">
                        <span>Nueva ventana</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
                        </svg>
                    </button>
                    <button type="button" @click="mypop=window.open('ccp-cdp-buscar','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span class="group-hover:text-white">Duplicar pantalla</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
                        </svg>
                    </button>
                    <button type="button" @click="exportData(1)" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
                        <span>Exportar PDF</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                            <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
                        </svg>
                    </button>

                    <button type="button" @click="exportData(2)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                        <span>Exportar Excel</span>
                        <svg class="fill-black group-hover:fill-white w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
                            <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
                        </svg>
                    </button>
                </div>
                	<?php getTemplateLegacy('legacyMenuSearch'); ?>
                </div>
            </nav>

            <article>
                <div class="bg-white">
                    <div>
                        <h2 class="titulos m-0">Certificado Disponible Presupuestal</h2>
                        <div class="d-flex w-80">
                            <div class="form-control">
                                <label class="form-label">Buscar:</label>
                                <input
                                    type="search"
                                    placeholder="Buscar Solicita y concepto"
                                    v-model="txtSearch">
                            </div>

                            <div class="form-control w-25">
                                <label class="form-label m-0" for="">Consecutivo:</label>
                                <input type="number" placeholder="Buscar Consecutivo" min=0 v-model="txtId">
                            </div>

                            <div class="form-control w-50 ">
                                <label class="form-label m-0 " for="">Fecha inicial:</label>
                                <input type="date" v-model="strFechaInicial">
                            </div>
                            <div class="form-control w-50">
                                <label class="form-label m-0" for="">Fecha final:</label>
                                <input type="date" v-model="strFechaFinal">
                            </div>


                            <div class="form-control w-25">
                                <label class="form-label m-0" for="">Por estado:</label>
                                <select class="text-center" v-model="estado">
                                    <option value="S" class="text-success">Activo</option>
                                    <option value="R" class="text-danger">Reservado</option>
                                    <option value="P" class="text-primary">Pagado</option>
                                    <option value="N" style="color: #444;">Nulo</option>
                                    <option value="">Todo</option>

                                </select>
                            </div>
                            <div class="form-control w-50">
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

                            <div class="form-control justify-between w-25">
                                <label class="form-label" for=""></label>
                                <button type="button" class="btn btn-primary" @click="getSearch()">Buscar</button>
                            </div>
                        </div>
                        <h2 class="titulos m-0">Resultados: {{ txtResultados }} </h2>
                    </div>


                    <div class="table-responsive" style="height:55vh">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Vigencia</th>
                                    <th>Consecutivo</th>
                                    <th>Valor CDP</th>
                                    <th>Saldo</th>
                                    <th>Solicita</th>
                                    <th>Concepto</th>
                                    <th>Fecha</th>
                                    <th>Estado</th>
                                    <th>Opciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(data,index) in arrdata" :key="index" @dblclick="window.location.href='ccp-cdpVisualizar.php?is='+data.consvigencia+'&vig='+data.vigencia">
                                    <td class="text-center">{{data.vigencia}}</td>
                                    <td class="text-center">{{data.consvigencia}}</td>
                                    <td class="text-right">{{formatMoney (data.valor) }}</td>
                                    <td class="text-right">{{ formatMoney(data.saldoCdp) }}</td>
                                    <td>{{data.solicita}}</td>
                                    <td>{{data.objeto}}</td>
                                    <td class="text-center">{{data.fecha}}</td>
                                    <td class="text-center">
                                        <span class="badge" :class="[data.estado == 'S' ? 'badge-success' : data.estado == 'N' ? 'badge-danger' : data.estado == 'R' ? 'badge-danger' : data.estado == 'C' ? 'badge-primary' : 'badge-warning']">
                                            {{data.estado == 'S' ? 'Activo' : data.estado == 'N' ? 'Anulado' : data.estado == 'C' ? 'Completo' : 'Reversado'}}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-center" v-if="Number(data.valor) == Number(data.saldoCdp) && Number(data.saldoCdp) > 0 && data.estado == 'S'">
                                            <button type="button" @click="anular(data)" class="btn btn-sm btn-danger btn-danger-hover d-flex justify-between align-items-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                                    <path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="arrdata.length === 0 && !isLoading">
                                    <td colspan="8" class="text-center">No se encontraron resultados para tu búsqueda.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="arrdata.length > 0" class="list-pagination-container">
                        <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                        <ul class="list-pagination">
                            <li v-show="paginaActual > 1" @click="getSearch(paginaActual = 1)">
                                << </li>
                            <li v-show="paginaActual > 1" @click="getSearch(--paginaActual)">
                                << /li>
                            <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getSearch(pagina)" :key="index">{{pagina}}</li>
                            <li v-show="paginaActual < intTotalPaginas" @click="getSearch(++paginaActual)">></li>
                            <li v-show="paginaActual < intTotalPaginas" @click="getSearch(paginaActual = intTotalPaginas)">>></li>
                        </ul>
                    </div>
                </div>
            </article>
        </section>
    </form>

    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script type="module" src="presupuesto_ccpet/js/functions_certificado_presupuestal.js?<?= date('d_m_Y_h_i_s'); ?>"></script>
    </div>
    </div>
</body>

</html>