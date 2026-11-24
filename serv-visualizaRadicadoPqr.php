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
if (!checkPermisoLegacy("u", "serv-menuPQR.php")) {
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
        <input type="hidden" value="3" ref="pageType">
        <div class="loading-container" v-show="isLoading">
            <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
        </div>
        <nav>
            <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
            	<div class="d-flex">
                <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="location.href='serv-creaRadicadoPqr'">
                    <span>Nuevo</span>
                    <svg viewBox="0 -960 960 960">
                        <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z" />
                    </svg>
                </button>
                <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="saveCreate()">
                    <span>Guardar</span>
                    <svg viewBox="0 -960 960 960">
                        <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z" />
                    </svg>
                </button>
                <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="location.href='serv-buscaRadicadosPqr'">
                    <span>Buscar</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960">
                        <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z" />
                    </svg>
                </button>
                <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('serv-principal.php','',''); mypop.focus();">
                    <span>Nueva ventana</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960">
                        <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
                    </svg>
                </button>
                <button type="button" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center" @click="pdf()">
                    <span>Exportar PDF</span>
                    <svg viewBox="0 0 512 512">
                        <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z" />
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
            <div ref="rTabs" class="nav-tabs bg-white p-1">
                <div class="nav-item" :class="radicar == true ? 'active' : ''" @click="radicar=true;anexo=false;">Radicar PQR</div>
                <div class="nav-item" :class="radicar == false ? 'active' : ''" @click="radicar=false;anexo=true;">Anexar documentos</div>
            </div>

            <div class="bg-white" v-show="radicar">
                <div>
                    <h2 class="titulos m-0">Visualizar radicación PQR</h2>

                    <div>
                        <div class="d-flex">
                            <div class="form-control w-25">
                                <label class="form-label m-0" for="">Consecutivo:</label>
                                <div class="d-flex">
                                    <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                                    <input type="text" style="text-align:center;" v-model="info.consecutivo" @change="nextItem()">
                                    <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
                                </div>
                            </div>

                            <div class="form-control w-15">
                                <label class="form-label m-0" for="">Fecha:</label>
                                <input type="date" class="text-center" v-model="info.fecha" readonly>
                            </div>

                            <div class="form-control w-25">
                                <label class="form-label m-0" for="">Cod usuario:</label>
                                <input type="text" class="text-center" v-model="info.cod_usuario" readonly>
                            </div>

                            <div class="form-control">
                                <label class="form-label m-0" for="">Nombre:</label>
                                <input type="text" v-model="info.nombre" readonly>
                            </div>

                            <div class="form-control w-25">
                                <label class="form-label m-0" for="">Documento:</label>
                                <input type="number" v-model="info.documento" readonly>
                            </div>

                            <div class="form-control w-25">
                                <label class="form-label m-0" for="">Estado:</label>
                                <div>
                                    <span :class="[info.estado == 'S' ? 'badge-warning' : ((info.estado == 'N') ? 'badge-danger' : 'badge-success')]" class="badge">
                                        {{ (info.estado == 'S') ? "Pendiente respuesta" : ((info.estado == 'N') ? "Anulado" : "Resuelto") }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex">
                            <div class="form-control w-25">
                                <label class="form-label m-0" for="">Celular:</label>
                                <input type="number" v-model="info.celular" readonly>
                            </div>

                            <div class="form-control">
                                <label class="form-label m-0" for="">Email:</label>
                                <input type="text" v-model="info.email" readonly>
                            </div>

                            <div class="form-control">
                                <label class="form-label m-0" for="">Direccion:</label>
                                <input type="text" v-model="info.direccion" readonly>
                            </div>
                        </div>

                        <div class="d-flex">
                            <div class="form-control w-50">
                                <label class="form-label m-0" for="">Tipo tramite:</label>
                                <input type="text" v-model="info.tipoTramite" readonly>
                            </div>

                            <div class="form-control w-25">
                                <label class="form-label m-0" for="">Tipo causal:</label>
                                <input type="text" v-model="info.grupo_causal" readonly>
                            </div>

                            <div class="form-control w-25" v-show="info.grupo_causal == 'FACTURACION'">
                                <label class="form-label m-0" for="">Número de factura:</label>
                                <input type="text" class="text-center" v-model="info.numero_factura" readonly>
                            </div>

                            <div class="form-control w-25">
                                <label class="form-label m-0" for="">Detalle causal:</label>
                                <input type="text" class="text-center" v-model="info.codigo_causal_det" readonly>
                            </div>

                            <div class="form-control flex-column justify-between">
                                <label class="form-label m-0" for=""></label>
                                <input type="text" v-model="info.detalle" readonly>
                            </div>
                        </div>

                        <div class="d-flex">
                            <div class="form-control w-15">
                                <label class="form-label m-0" for="">Acueducto:</label>
                                <input type="checkbox" v-model="info.acueducto" readonly>
                            </div>

                            <div class="form-control w-15">
                                <label class="form-label m-0" for="">Alcantarillado:</label>
                                <input type="checkbox" v-model="info.alcantarillado" readonly>
                            </div>

                            <div class="form-control w-15">
                                <label class="form-label m-0" for="">Aseo:</label>
                                <input type="checkbox" v-model="info.aseo" readonly>
                            </div>
                        </div>

                        <div class="d-flex">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Descripción:</label>
                                <textarea v-model="info.descripcion" style="resize: vertical; height: 100px; max-height: 200px;" readonly></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white" v-show='anexo'>
                <h2 class="titulos m-0">Anexar imagenes</h2>

                <div class="table-responsive">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th class="text-center w-15">Item</th>
                                <th>Nombre</th>
                                <th class="text-center w-15">Descargar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(image,index) in images" :key="index">
                                <td class="text-center">{{index+1}}</td>
                                <td>{{image.nameImage}}</td>
                                <td class="text-center">
                                    <a :href="image.url" target="_blank">
                                        <img src="imagenes/foto.png" width="40px" height="40px">
                                    </a>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </article>
    </section>

    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="servicios_publicos/pqr/js/radicarPqr_functions.js"></script>

    </div>
    </div>
</body>

</html>