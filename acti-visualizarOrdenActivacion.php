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
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
    <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
    <script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>

    <style>
        input[type=number]::-webkit-inner-spin-button,
        input[type=number]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        input[type=number] {
            text-align: right;
            box-sizing: border-box;
            font: 120% sans-serif;
            /* width: 100% !important; */
        }

        [v-cloak] {
            display: none;
        }

        .centrarSelect {

            height: 30px !important;
            text-align-last: center !important;
        }

        .aumentarTamaño {

            font-size: 15px;
        }

        .tamano01 {
            text-align: center !important;
        }

        .checkbox-wrapper-31:hover .check {
            stroke-dashoffset: 0;
        }

        .checkbox-wrapper-31 {
            position: relative;
            display: inline-block;
            width: 40px;
            height: 40px;
        }

        .checkbox-wrapper-31 .background {
            fill: #ccc;
            transition: ease all 0.6s;
            -webkit-transition: ease all 0.6s;
        }

        .checkbox-wrapper-31 .stroke {
            fill: none;
            stroke: #fff;
            stroke-miterlimit: 10;
            stroke-width: 2px;
            stroke-dashoffset: 100;
            stroke-dasharray: 100;
            transition: ease all 0.6s;
            -webkit-transition: ease all 0.6s;
        }

        .checkbox-wrapper-31 .check {
            fill: none;
            stroke: #fff;
            stroke-linecap: round;
            stroke-linejoin: round;
            stroke-width: 2px;
            stroke-dashoffset: 22;
            stroke-dasharray: 22;
            transition: ease all 0.6s;
            -webkit-transition: ease all 0.6s;
        }

        .checkbox-wrapper-31 input[type=checkbox] {
            position: absolute;
            width: 100%;
            height: 100%;
            left: 0;
            top: 0;
            margin: 0;
            opacity: 0;
            -appearance: none;
        }

        .checkbox-wrapper-31 input[type=checkbox]:hover {
            cursor: pointer;
        }

        .checkbox-wrapper-31 input[type=checkbox]:checked+svg .background {
            fill: #6cbe45;
        }

        .checkbox-wrapper-31 input[type=checkbox]:checked+svg .stroke {
            stroke-dashoffset: 0;
        }

        .checkbox-wrapper-31 input[type=checkbox]:checked+svg .check {
            stroke-dashoffset: 0;
        }

        SELECT {
            font-size: 11px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji";
            font-weight: bold;
            outline: none;
            border-radius: 3px;
            border: 1px solid rgba(0, 0, 0, 0.2);
            color: 222;
            /* background-color:#B2BFD9; */
        }

        option {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji";
            font-size: 10px;
            color: 333;
            /* background-color:#eee; */
            color: #222;
        }
    </style>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'acti']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'acti']); ?>

    <form name="form2" method="post" action="">
        <section id="myapp" v-cloak>
            <nav>
                <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
                	<div class="d-flex">
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="location.href='acti-ordenActivacion'">
                        <span>Nuevo</span>
                        <svg viewBox="0 -960 960 960">
                            <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z" />
                        </svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="location.href='acti-buscarOrdenesActivacion'">
                        <span>Buscar</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960">
                            <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z" />
                        </svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('acti-principal','',''); mypop.focus();">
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
                    <button type="button" class="btn btn-success d-flex justify-between align-items-center" @click="window.location.href='acti-buscarOrdenesActivacion'">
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
                <div>
                    <table class="inicio">
                        <tr>
                            <td class="titulos" colspan="12">.: Visualizar orden de activación</td>
                        </tr>

                        <tr>
                            <td class="textonew01" style="width:3.5cm;">.: Orden de activación:</td>
                            <td>
                                <input type="text" v-model="orden" style="text-align: center;" readonly>
                            </td>

                            <td class="textonew01" style="width:2.5cm;">.: Origen:</td>
                            <td>
                                <input type="text" v-model="origen" style="text-align: center;" readonly>
                            </td>

                            <td class="textonew01" style="width:2.5cm;">.: Documento:</td>
                            <td>
                                <input type="text" v-model="documento" style="text-align: center;" readonly>
                            </td>

                            <td class="textonew01" style="width:2.5cm;">.: Fecha:</td>
                            <td>
                                <input type="text" v-model="fechaRegistro" style="text-align: center;" readonly>
                            </td>

                            <td class="textonew01" style="width:2.5cm;">.: Valor: </td>
                            <td>
                                <input type="text" v-model="formatonumero(valor)" style="text-align: right;" readonly>
                            </td>
                        </tr>
                    </table>

                    <div class='subpantalla' style='height:54vh; width:100%; margin-top:0px;'>
                        <table class=''>
                            <thead>
                                <tr>
                                    <th class="titulosnew00">Placa</th>
                                    <th class="titulosnew00">Nombre</th>
                                    <th class="titulosnew00">Clase</th>
                                    <th class="titulosnew00">Grupo</th>
                                    <th class="titulosnew00">Tipo</th>
                                    <th class="titulosnew00">Prototipo</th>
                                    <th class="titulosnew00">Dependencia</th>
                                    <th class="titulosnew00">Ubicación</th>
                                    <th class="titulosnew00">Centro costo</th>
                                    <th class="titulosnew00">Disposición</th>
                                    <th class="titulosnew00">Valor</th>
                                    <th class="titulosnew00">Referencia</th>
                                    <th class="titulosnew00">Modelo</th>
                                    <th class="titulosnew00">Serial</th>
                                    <th class="titulosnew00">Estado</th>
                                    <th class="titulosnew00">Fecha compra</th>
                                    <th class="titulosnew00">Fecha activación</th>
                                    <th class="titulosnew00">Unidad de medida</th>
                                    <th class="titulosnew00">Depreciación en bloque</th>
                                    <th class="titulosnew00">Depreciación individual</th>
                                    <th class="titulosnew00">Foto</th>
                                    <th class="titulosnew00">Ficha tecnica</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr v-for="(activo,index) in activos" v-bind:class="(index % 2 ? 'saludo1a' : 'saludo2')" style="font: 100% sans-serif;">
                                    <td style="text-align:center;">{{ activo[0] }}</td>
                                    <td style="text-align:center;">{{ activo[1] }}</td>
                                    <td style="text-align:center;">{{ activo[2] }}</td>
                                    <td style="text-align:center;">{{ activo[3] }}</td>
                                    <td style="text-align:center;">{{ activo[4] }}</td>
                                    <td style="text-align:center;">{{ activo[5] }}</td>
                                    <td style="text-align:center;">{{ activo[6] }}</td>
                                    <td style="text-align:center;">{{ activo[7] }}</td>
                                    <td style="text-align:center;">{{ activo[8] }}</td>
                                    <td style="text-align:center;">{{ activo[9] }}</td>
                                    <td style="text-align:center;">{{ formatonumero(activo[10]) }}</td>
                                    <td style="text-align:center;">{{ activo[11] }}</td>
                                    <td style="text-align:center;">{{ activo[12] }}</td>
                                    <td style="text-align:center;">{{ activo[13] }}</td>
                                    <td style="text-align:center;">{{ activo[14] }}</td>
                                    <td style="text-align:center;">{{ activo[15] }}</td>
                                    <td style="text-align:center;">{{ activo[16] }}</td>
                                    <td style="text-align:center;">{{ activo[17] }}</td>
                                    <td style="text-align:center;">{{ activo[18] }}</td>
                                    <td style="text-align:center;">{{ activo[19] }}</td>
                                    <td style="text-align:center;">
                                        <a v-bind:href="activo[20]" target="_blank">
                                            <img v-bind:src="activo[22]" width="40px" height="40px">
                                        </a>
                                    </td>
                                    <td style="text-align:center;">
                                        <a v-bind:href="activo[21]" target="_blank">
                                            <img v-bind:src="activo[23]" width="40px" height="40px">
                                        </a>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="cargando" v-if="loading" class="loading">
                    <span>Cargando...</span>
                </div>

            </article>
        </section>
    </form>

    <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
    <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="activos_fijos/ordenActivacion/visualizar/acti-visualizarOrdenActivacion.js"></script>

    </div>
    </div>
</body>

</html>