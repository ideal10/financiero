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
if (!checkPermisoLegacy("r", "teso-retencionesPagoBuscar")) {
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
    <title>IDEAL 10 SAS - Tesoreria</title>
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
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

    <form name="form2" method="post" action="">
        <section id="myapp" v-cloak>
            <input type="hidden" value="2" ref="pageType">
            <div class="loading-container" v-show="isLoading">
                <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <nav>
                <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
                	<div class="d-flex">
                    <button type="button" @click="window.location.href='teso-retencionesPagoCrear'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span><?= (!empty($data['botones']['nuevo']['nombre']) ? $data['botones']['nuevo']['nombre'] : "Nuevo") ?></span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                        </svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span><?= (!empty($data['botones']['guardar']['nombre']) ? $data['botones']['guardar']['nombre'] : "Guardar") ?></span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path
                                d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z">
                            </path>
                        </svg>
                    </button>
                    <button type="button" @click="window.location.reload()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span><?= (!empty($data['botones']['buscar']['nombre']) ? $data['botones']['buscar']['nombre'] : "Buscar") ?></span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 -960 960 960">
                            <path
                                d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z">
                            </path>
                        </svg>
                    </button>
                    <button type="button" onclick="mypop=window.open('plan-agenda','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span class="group-hover:text-white">Agenda</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 -960 960 960">
                            <path
                                d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z">
                            </path>
                        </svg>
                    </button>
                    <button type="button" onclick="mypop=window.open('teso-principal','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span><?= (!empty($data['botones']['ventana']['nombre']) ? $data['botones']['ventana']['nombre'] : "Nueva ventana") ?></span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 -960 960 960">
                            <path
                                d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                            </path>
                        </svg>
                    </button>
                </div>
                	<?php getTemplateLegacy('legacyMenuSearch'); ?>
                </div>
            </nav>
            <article>
                <div class="bg-white">
                    <div>
                        <h2 class="titulos m-0">Buscar retenciones</h2>
                        <div class="form-control w-50">
                            <div class="d-flex">
                                <input type="search" placeholder="buscar" v-model="txtSearch" @keyup="searchData">
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive" style="height:60vh">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr>
                                    <th class="text-center">Código</th>
                                    <th>Nombre</th>
                                    <th>Cuenta presupuestal</th>
                                    <th>Cuenta clasificadora</th>
                                    <th>Tipo</th>
                                    <!-- <th>Destino</th> -->
                                    <th class="text-center">Estado</th>
                                    <th class="text-center">Opciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(data,index) in arrDataCopy" :key="index" @dblclick="editItem(data.codigo)">
                                    <td class="text-center">{{data.codigo}}</td>
                                    <td>{{data.nombre}}</td>
                                    <td>{{data.detalle.length > 0 ? data.detalle[0].cuentapres : ""}}</td>
                                    <td>{{data.detalle.length > 0 ? data.detalle[0].cuenta_clasificadora : ""}}</td>
                                    <td>{{data.tipo}}</td>
                                    <!-- <td>{{data.destino}}</td> -->
                                    <td class="text-center"><span :class="[data.estado =='S' || data.estado =='A'? 'badge-success' : 'badge-danger']" class="badge">{{ data.estado == "S" ? "Activo" : "Inactivo"}}</span></td>
                                    <td class="d-flex justify-center">
                                        <div class="d-flex align-items-center ">
                                            <label :for="'labelCheckName'+index" class="form-switch">
                                                <input type="checkbox" :id="'labelCheckName'+index" :checked="data.is_status" @change="changeStatus(data)">
                                                <span></span>
                                            </label>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </article>
        </section>
    </form>

    <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
    <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="tesoreria/retenciones_pagos/teso-retencionesPagos.js?v=<?= date('d_m_Y_h_i_s'); ?>"></script>

    </div>
    </div>
</body>

</html>