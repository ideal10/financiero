<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "inve-menuinventario.php")) {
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
    <title>IDEAL 10 SAS - Almacen</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
    <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
    <script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'inve']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'inve']); ?>

    <section id="myapp" v-cloak>
        <div id="cargando" v-show="isLoading" class="loading" style="z-index: 10000;">
            <span>Cargando...</span>
        </div>

        <nav>
            <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
            	<div class="d-flex">
                <button type="button" @click="window.location.href='inve-gestionEntradaDonacion'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Nuevo</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                    </svg>
                </button>
                <button type="button" @click="mypop=window.open('inve-principal','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Nueva ventana</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 -960 960 960">
                        <path
                            d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                        </path>
                    </svg>
                </button>
                <button type="button" onclick="location.href='inve-menuEntradas'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                    <span>Atrás</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path
                            d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z">
                        </path>
                    </svg>
                </button>
            </div>
            	<?php getTemplateLegacy('legacyMenuSearch'); ?>
            </div>
        </nav>

        <article>
            <h2 class="titulos m-0">Buscar - Entrada por donación</h2>

            <div class="bg-white">
                <div>
                    <div class="d-flex">
                        <div class="form-control">
                            <label class="form-label m-0" for="">Código o descripción</label>
                            <input type="search" v-model="txtSearch" placeholder="Buscar por código de entrada por compra o por su descripción">
                        </div>

                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Fecha inicial</label>
                            <input type="date" class="text-center" v-model="dateFechaIni">
                        </div>

                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Fecha final</label>
                            <input type="date" class="text-center" v-model="dateFechaFin">
                        </div>

                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Por página:</label>
                            <select v-model="selectPorPagina">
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
                            <label for=""></label>
                            <button type="button" class="btn btn-primary" @click="searchData()">Buscar</button>
                        </div>
                    </div>
                    <h2 class="titulos m-0">Resultados de busqueda:</h2>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Código</th>
                                <th>Fecha</th>
                                <th>Descripción</th>
                                <th>Valor total</th>
                                <th>Estado</th>
                                <th>Opciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrItems" :key="index" class="text-center" @dblclick="window.location.href='inve-verEntradaDonacion?id='+item.id">
                                <td>{{ item.codigo }}</td>
                                <td>{{ item.fecha }}</td>
                                <td class="text-left w-75">{{ item.nombre }}</td>
                                <td class="text-right">{{ formatNumero(item.valortotal) }}</td>
                                <td>
                                    <span :class="item.estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                                        {{ (item.estado == 'S') ? 'Activo' : (item.estado == 'N') ? 'Anulado' : 'Reversado' }}
                                    </span>
                                </td>
                                <td>
                                    <div v-if="item.estado == 'S' && item.fecha >= fechaBloqueo" class="d-flex justify-center">
                                        <button class="me-3 btn btn-danger btn-sm" @click="changeStatus(item,1)">
                                            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px">
                                                <path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="arrItems.length > 0" class="list-pagination-container">
                    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                    <ul class="list-pagination">
                        <li v-show="paginaActual > 1" @click="searchData(paginaActual = 1)">
                            << </li>
                        <li v-show="paginaActual > 1" @click="searchData(--paginaActual)">
                            << /li>
                        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="searchData(pagina)" :key="index">{{pagina}}</li>
                        <li v-show="paginaActual < intTotalPaginas" @click="searchData(++paginaActual)">></li>
                        <li v-show="paginaActual < intTotalPaginas" @click="searchData(paginaActual = intTotalPaginas)">>></li>
                    </ul>
                </div>
            </div>
        </article>
    </section>

    <script src="assets/js/funciones_generales.js"></script>
    <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
    <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="almacen/EntradaDonacion/buscar/inve-buscarEntradaDonacion.js?<?= date('d_m_Y_h_i_s'); ?>"></script>

    </div>
    </div>
</body>

</html>