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
if (!checkPermisoLegacy("w", "teso-imprimeObligaciones")) {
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

    <main id="myapp" v-cloak>
        <input type="hidden" value="2" ref="pageType">
        <div class="loading-container" v-show="isLoading">
            <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
        </div>
        <nav>
            <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
            	<div class="d-flex">
                <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('teso-principal.php','',''); mypop.focus();">
                    <span><?= (!empty($data['botones']['ventana']['nombre']) ? $data['botones']['ventana']['nombre'] : "Nueva ventana") ?></span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
                    </svg>
                </button>
                <button type="button" class="btn btn-white btn-white-hover d-flex justify-between align-items-center" @click="pdf();">
                    <span><?= (!empty($data['botones']['pdf']['nombre']) ? $data['botones']['pdf']['nombre'] : "Exportar PDF") ?></span>
                    <svg viewBox="0 0 512 512">
                        <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z" />
                    </svg>
                </button>
            </div>
            	<?php getTemplateLegacy('legacyMenuSearch'); ?>
            </div>
        </nav>
        <section class="bg-white">
            <div>
                <h2 class="titulos m-0">Busca obligaciones</h2>
            </div>

            <div class="d-flex">
                <div class="form-control w-25">
                    <label class="form-label m-0" for="">Consecutivo inicial</label>
                    <input type="number" v-model="conseIni" class="text-center">
                </div>

                <div class="form-control w-25">
                    <label class="form-label m-0" for="">Consecutivo final</label>
                    <input type="number" v-model="conseFin" class="text-center">
                </div>

                <div class="form-control w-25">
                    <label class="form-label m-0" for="">Fecha inicial</label>
                    <input type="date" v-model="fechaIni" class="text-center">
                </div>

                <div class="form-control w-25">
                    <label class="form-label m-0" for="">Fecha final</label>
                    <input type="date" v-model="fechaFin" class="text-center">
                </div>

                <div class="form-control">
                    <label class="form-label m-0" for="">Documento</label>
                    <input type="text" v-model="beneficiario" placeholder="Buscar por documento">
                </div>

                <div class="form-control justify-between w-15">
                    <label for=""></label>
                    <button type="button" class="btn btn-primary" @click="get_data()">Buscar</button>
                </div>
            </div>

            <div class="table-responsive overflow-auto" style="height:55vh">
                <table class="table table-hover fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th>Vigencia</th>
                            <th>Consecutivo</th>
                            <th>Fecha</th>
                            <th>RP</th>
                            <th>Detalle</th>
                            <th>Valor total</th>
                            <th>Valor a pagar</th>
                            <th>Valor retención</th>
                            <th>Valor base</th>
                            <th>Valor IVA</th>
                            <th>Beneficiario</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(data,index) in arrSearch" :key="index">
                            <td class="text-center">{{ data.vigencia }}</td>
                            <td class="text-center">{{ data.consecutivo }}</td>
                            <td class="text-center">{{ formatFecha(data.fecha) }}</td>
                            <td class="text-center">{{ data.rp }}</td>
                            <td>{{ data.detalle }}</td>
                            <td class="text-right">{{ viewFormatNumber(data.valor_total) }}</td>
                            <td class="text-right">{{ viewFormatNumber(data.valor_apagar) }}</td>
                            <td class="text-right">{{ viewFormatNumber(data.valor_retenciones) }}</td>
                            <td class="text-right">{{ viewFormatNumber(data.valor_base) }}</td>
                            <td class="text-right">{{ viewFormatNumber(data.valor_iva) }}</td>
                            <td>{{ data.docBeneficiario }} - {{ data.nombre }}</td>
                            <td class="text-center">
                                <span :class="[data.estado == 'S' ? 'badge-success' : ((data.estado == 'N') ? 'badge-danger' : (data.estado) == 'P' ? 'badge-success' : 'badge-danger')]" class="badge">
                                    {{ (data.estado == 'S') ? "Activo" : ((data.estado == 'N') ? "Anulado" :  (data.estado == 'P') ? "Pago" : "Reversado") }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script type="module" src="tesoreria/impresion_masiva/js/obligacion_functions.js?<?= date('d_m_Y_h_i_s'); ?>"></script>
    </div>
    </div>
</body>

</html>