<?php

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
if (!checkPermisoLegacy("r", "acti-gestiondelosactivos.php")) {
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
    <title>IDEAL 10 SAS - Activos fijos</title>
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
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'acti']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'acti']); ?>

    <section id="myapp" v-cloak>
        <div class="loading-container" v-show="isLoading">
            <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
        </div>
        <nav>
            <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
            	<div class="d-flex">
                <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="window.location.href='acti-creaDepreciacion'">
                    <span>Nuevo</span>
                    <svg viewBox="0 -960 960 960">
                        <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z" />
                    </svg>
                </button>
                <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="window.location.reload()">
                    <span>Buscar</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960">
                        <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z" />
                    </svg>
                </button>
                <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('acti-principal.php','',''); mypop.focus();">
                    <span>Nueva ventana</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960">
                        <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
                    </svg>
                </button>
                <button type="button" class="btn btn-success d-flex justify-between align-items-center" @click="window.location.href='acti-gestiondelosactivos'">
                    <span>Atrás</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z" />
                    </svg>
                </button>
            </div>
            	<?php getTemplateLegacy('legacyMenuSearch'); ?>
            </div>
        </nav>
        <article>
            <div class="bg-white">
                <div>
                    <div class="d-flex">
                        <div class="form-control w-50">
                            <label class="form-label">Buscar:</label>
                            <input type="search" v-model="txtSearch" @keyup="searchData" placeholder="buscar por consecutivo">
                        </div>
                    </div>
                    <h2 class="titulos m-0">Depreciaciones creadas:</h2>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Consecutivo</th>
                                <th>Fecha</th>
                                <th>Mes</th>
                                <th>Año</th>
                                <th>Descripcion</th>
                                <th>Estado depreciacion</th>
                                <th>Eliminar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrDepreciacionesCopy" :key="index" @dblclick="window.location.href='acti-visualizarDepreciacion.php?id='+data.consecutivo">
                                <td class="text-center">{{data.consecutivo}}</td>
                                <td class="text-center">{{data.fecha}}</td>
                                <td class="text-center">{{data.mes}}</td>
                                <td class="text-center">{{data.vigencia}}</td>
                                <td class="text-center">{{data.descripcion}}</td>
                                <td class="text-center">
                                    <span :class="[data.estado == 'Reversado' ? 'badge-danger' : data.estado == 'Activo' ? 'badge-success' : data.estado == 'Anulado' ? 'badge-danger' : 'badge-danger']" class="badge">
                                        {{ data.estado }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button v-show="data.estado == 'Activo' && data.fecha >= fechaBloqueo" type="button" class="btn btn-danger btn-sm m-1" @click="anulaDocument(data.consecutivo, data.fecha, index)">
                                        Eliminar
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </article>
    </section>

    <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
    <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="activos_fijos/depreciacion/buscar/acti-buscarDepreciacion.js"></script>

    </div>
    </div>
</body>

</html>