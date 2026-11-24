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
if (!checkPermisoLegacy("r", "serv-menuPQR.php")) {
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
    <title>IDEAL 10 SAS - Servicios publicos</title>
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
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

    <section id="myapp" v-cloak>
        <div class="loading-container" v-show="isLoading">
            <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
        </div>
        <nav>
            <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
            	<div class="d-flex">
                <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('serv-principal.php','',''); mypop.focus();">
                    <span>Nueva ventana</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960">
                        <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
                    </svg>
                </button>
                <button type="button" class="btn btn-success btn-success-hover d-flex justify-between align-items-center" @click="excel()">
                    <span>Exportar Excel</span>
                    <svg class="fill-black group-hover:fill-white w-4 h-4" viewBox="0 0 384 512">
                        <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z" />
                    </svg>
                </button>
                <button type="button" class="btn btn-success d-flex justify-between align-items-center" @click="window.location.href='serv-menuPQR'">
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
                    <h2 class="titulos m-0">Informe de pqrs</h2>
                    <p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>

                    <div class="d-flex">
                        <div class="form-control w-15">
                            <label class="form-label">Servicio<span class="text-danger fw-bolder">*</span>:</label>
                            <select v-model="servicio">
                                <option value="0" selected>Seleccione</option>
                                <option v-for="(serv,index) in servicios" :key="index" :value="serv.nombre">{{serv.nombre}}</option>
                            </select>
                        </div>

                        <div class="form-control w-15">
                            <label class="form-label">Fecha inicial<span class="text-danger fw-bolder">*</span>:</label>
                            <input type="date" v-model="fechaIni">
                        </div>

                        <div class="form-control w-15">
                            <label class="form-label">Fecha final<span class="text-danger fw-bolder">*</span>:</label>
                            <input type="date" v-model="fechaFin">
                        </div>

                        <div class="form-control justify-between w-15">
                            <label for=""></label>
                            <button type="button" @click="searchInfo()" class="btn btn-primary">Generar reporte</button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr>
                                    <th>Dane dpto</th>
                                    <th>Dane mnpio</th>
                                    <th>Centro poblado</th>
                                    <th>Radicado recibido</th>
                                    <th>Fecha radicación</th>
                                    <th>Tipo tramite</th>
                                    <th>Causal</th>
                                    <th>Detalle causal</th>
                                    <th>NUID</th>
                                    <th>Número factura</th>
                                    <th>Tipo respuesta</th>
                                    <th>Fecha respuesta</th>
                                    <th>Radicación respuesta</th>
                                    <th>Fecha notificación</th>
                                    <th>Tipo notificación</th>
                                    <th>Fecha traslado SSPD</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(d,index) in data" :key="index" class="text-center">
                                    <td>{{d.dpto}}</td>
                                    <td>{{d.mnpio}}</td>
                                    <td>{{d.centroPoblado}}</td>
                                    <td>{{d.consecutivoRadicado}}</td>
                                    <td>{{formatFecha(d.fechaRadicado)}}</td>
                                    <td>{{d.tipoTramite}}</td>
                                    <td>{{d.causal}}</td>
                                    <td>{{d.detalleCausal}}</td>
                                    <td>{{d.NUID}}</td>
                                    <td>{{d.numFactura}}</td>
                                    <td>{{d.tipoRespuesta}}</td>
                                    <td>{{formatFecha(d.fechaRespuesta)}}</td>
                                    <td>{{d.consecutivoRespuesta}}</td>
                                    <td>{{formatFecha(d.fechaRespuesta)}}</td>
                                    <td>{{d.tipoNotificacion}}</td>
                                    <td></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </article>
    </section>

    <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
    <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="servicios_publicos/pqr/js/informePqr_functions.js"></script>

    </div>
    </div>
</body>

</html>