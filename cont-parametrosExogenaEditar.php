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
?>
<!DOCTYPE>
<html lang=es>

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 SAS - Informes</title>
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
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'info']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'info']); ?>

    <form name="form2" method="post" action="">
        <section id="myapp" v-cloak>
            <div id="cargando" v-show="isLoading" class="loading" style="z-index: 10000;">
                <span>Cargando...</span>
            </div>
            <nav>
                    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
                    	<div class="d-flex">
                        <button type="button" @click="window.location.href='cont-parametrosExogenaCrear.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
                        <button type="button" @click="window.location.href='cont-parametrosExogenaBuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Buscar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                            </svg>
                        </button>
                        <button type="button" @click="mypop=window.open('info-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Nueva ventana</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                            </svg>
                        </button>
                        <button type="button" onclick="location.href='cont-parametrosExogenaBuscar.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
                <!--TABS-->
                <h2 class="titulos m-1">.: Editar Configuración de formatos exógena</h2>
                <div ref="rTabs" class="nav-tabs inicio">
                    <div class="nav-item active" @click="showTab(1)">Formato</div>
                    <div class="nav-item" @click="showTab(2)">Conceptos</div>
                </div>
                <!--CONTENIDO TABS-->
                <div ref="rTabsContent" class="nav-tabs-content">
                    <div class="nav-content active">
                        <div class="inicio">
                            <div class="form-control w-50">
                                <label for="form-label">.: Formato <span class="text-danger fw-bolder">*</span></label>
                                <select v-model="selectFormato" @change="getConceptos()">
                                    <option selected value="0">Seleccione</option>
                                    <option v-for="(data,index) in arrFormatos" :key="index" :value="data.formato">
                                        {{ data.formato+" - "+data.nombre}}
                                    </option>

                                </select>
                            </div>
                            <div class="d-flex">
                                <div class="w-100">
                                    <h2 class="titulos m-1">.: Columnas fijas</h2>
                                    <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                                        <table class="table fw-normal">
                                            <thead>
                                                <tr>
                                                    <th>Nombre</th>
                                                    <th>Visible</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="(data,index) in arrColumnasFijas" :key="index">
                                                    <td>{{ data.nombre}}</td>
                                                    <td><input type="checkbox" v-model="data.check"></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="w-100">
                                    <h2 class="titulos m-1">.: Columnas calculadas</h2>
                                    <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                                        <table class="table fw-normal">
                                            <thead>
                                                <tr>
                                                    <th>Nombre</th>
                                                    <th>Valor límite</th>
                                                    <th>Visible</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="(data,index) in arrColumnasCalculadas" :key="index">
                                                    <td>{{ data.nombre}}</td>
                                                    <td><input type="number" v-model="data.valor"></td>
                                                    <td><input type="checkbox" v-model="data.check" @change="getConceptos"></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="nav-content">
                        <div class="inicio">
                            <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                                <table class="table fw-normal">
                                    <thead>
                                        <tr>
                                            <th>Concepto</th>
                                            <th>Nombre</th>
                                            <th>Cuenta</th>
                                            <th>Nombre cuenta</th>
                                            <th>Columna calculada</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(data,i) in arrConceptosFormato" :key="i">
                                            <td>{{ data.codigo_concepto}}</td>
                                            <td>{{ data.nombre_concepto}}</td>
                                            <td>{{ data.cuenta}}</td>
                                            <td>{{ data.nombre}}</td>
                                            <td>
                                                <select v-model="data.selected_col">
                                                    <option selected value="0">Seleccione</option>
                                                    <option v-for="(col,j) in data.columnas" :key="j" :value="col.id">
                                                        {{col.nombre}}
                                                    </option>
                                                </select>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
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
    <script type="module" src="contabilidad_vue/exogena_parametros/editar/cont-parametrosEditar.js?<?= date('d_m_Y_h_i_s'); ?>"></script>

    </div>
    </div>
</body>

</html>