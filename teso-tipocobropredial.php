<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require 'comun.inc';
require 'funciones.inc';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");

?>

<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IDEAL 10 SAS - Tesoreria</title>
    <link href="favicon.ico" rel="shortcut icon" />

    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>

    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" integrity="sha384-9aIt2nRpC12Uk9gS9baDl411NQApFmC26EwAOH8WgZl5MYYxFfc+NcPb1dKGj7Sk" crossorigin="anonymous">

    <style>
        [v-cloak] {
            display: none;
        }

        label {
            font-size: 13px;
        }

        input {
            height: calc(1em + 0.6rem + 0.5px) !important;
            font-size: 14px !important;
            /* margin-top: 4px !important; */
        }

        input[type=number]::-webkit-inner-spin-button,
        input[type=number]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
    </style>

</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

    <span id="todastablas2"></span>


    <section id="myapp" v-cloak>
        <nav>
                <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
                	<div class="d-flex">
                    <button type="button" onclick="location.href='teso-clasificacionpredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Nuevo</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                        </svg>
                    </button>
                    <button type="button" @click="guardarClasificador" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Guardar</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                        </svg>
                    </button>
                    <button type="button" onclick="location.href='teso-buscaclasificacionpredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Buscar</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                        </svg>
                    </button>
                    <button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Nueva ventana</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                        </svg>
                    </button>
                    <button type="button" onClick="location.href='teso-gestionclasificacionpredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
            <table class="inicio ancho">
                <tr>
                    <td class="titulos" colspan="9">Clasificaci&oacute;n predial </td>
                    <td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
                </tr>
                <tr>
                    <td class="textoNewR" style="width: 8%;">
                        <label class="labelR">
                            Vigencia:
                        </label>
                    </td>
                    <td style="width: 10%;">
                        <input @change="validarVigencia" type="number" style="width: 90%;" v-model="vigencia">
                    </td>

                    <td class="textoNewR" style="width: 10%;">
                        <label class="labelR">
                            Tipo predio:
                        </label>
                    <td style="width: 10%;">
                        <select v-model="tipoPredio" class="" style="font-size: 12px !important; margin-top:1px; height: calc(1.5em + 0.8rem + 0.5px);">
                            <option v-for="tipoDePredio in tiposDePredios" v-bind:value="tipoDePredio[0]">
                                {{ tipoDePredio[0] }} - {{ tipoDePredio[1] }}
                            </option>
                        </select>
                    </td>
                    </td>

                    <td class="textoNewR" style="width: 14%;">
                        <label class="labelR">
                            Clasificaci&oacute;n:
                        </label>
                    </td>
                    <td>
                        <select v-model="numClasificador" class="" style="font-size: 12px !important; margin-top:1px; height: calc(1.5em + 0.8rem + 0.5px);">
                            <option value="">Seleccione...</option>
                            <option v-for="clasificador in clasificadores" v-bind:value="clasificador[0]">
                                {{ clasificador[0] }} - {{ clasificador[1] }}
                            </option>
                        </select>
                    </td>

                    <td class="textoNewR" style="width: 10%;">
                        <input type="radio" id="avaluo" value="avaluo" v-model="tipoCobro">
                        <label class="labelR">
                            Por avaluo:
                        </label>
                    </td>
                    <td class="textoNewR" style="width: 10%;">
                        <input type="radio" id="fijo" value="fijo" v-model="tipoCobro">
                        <label class="labelR">
                            Fijo:
                        </label>
                    </td>
                    <td class="textoNewR" style="width: 10%;">
                        <label class="labelR">
                            Nombre:
                        </label>
                    </td>
                    <td>
                        <input type="text" style="width: 98%;" v-model="nomFijo">
                    </td>

                    <td class="textoNewR" style="width: 10%;">
                        <label class="labelR">
                            Rango 1:
                        </label>
                    </td>
                    <td style="width: 10%;">
                        <input type="text" style="width: 98%;" v-model="rango1">
                    </td>

                    <td class="textoNewR" style="width: 10%;">
                        <label class="labelR">
                            Rango 2:
                        </label>
                    </td>
                    <td style="width: 10%;">
                        <input type="text" style="width: 98%;" v-model="rango2">
                    </td>
                    <td class="textoNewR" style="width: 8%;">
                        <button type="button" class="btn btn-primary btn-sm" v-on:click="agregarDetalle" style="margin-bottom: 4px;">Agregar</button>
                    </td>
                </tr>
            </table>

            <div class='subpantalla' style='height:60vh; margin-top:0px; overflow:hidden'>
                <table class='tablamvR' id="tableId">
                    <thead>
                        <tr style="text-align:Center;">
                            <th class="titulosnew00" style="width:10%;">#</th>
                            <th class="titulosnew00" style="width:10%;">Vigencia</th>
                            <th class="titulosnew00" style="width:10%;">Tipo predio</th>
                            <th class="titulosnew00" style="width:10%;">Fijo</th>
                            <th class="titulosnew00" style="width:10%;">Avaluo</th>
                            <th class="titulosnew00">Nombre</th>
                            <th class="titulosnew00" style="width:10%;">Rango 1</th>
                            <th class="titulosnew00" style="width:10%;">Rango 2</th>
                            <th class="titulosnew00" style="width:0.6%;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(row,index) in detalles" :key="index" v-bind:class="index % 2 ? 'contenidonew00' : 'contenidonew01'">
                            <td style="width:10%; text-align:center;">{{ index+1 }}</td>
                            <td style="width:10%;">{{ row[0] }}</td>
                            <td style="width:10%;">{{ nombrePredio(row[1]) }}</td>
                            <td style="width:10%; text-align:center;">{{ row[2] }}</td>
                            <td style="width:10%; text-align:center;">{{ row[3] }}</td>
                            <td>{{ row[4] }}</td>
                            <td style="width:10%; text-align:center;">{{ row[5] }}</td>
                            <td style="width:10%; text-align:center;">{{ row[6] }}</td>
                            <td style="width:10%; text-align:center;">
                                <button type="button" class="btn btn-danger btn-sm" v-on:click="eliminarDetalle(row)">Eliminar</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div id="cargando" v-if="loading" class="loading">
                <span>Cargando...</span>
            </div>

        </article>
    </section>

    <script type="module" src="./tesoreria/predial/teso-tipocobropredial.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <!-- <script src="https://cdnjs.cloudflare.com/ajax/libs/vue/3.2.37/vue.global.min.js"></script> -->
    <!-- <script src="https://unpkg.com/vue@3"></script> -->
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>

    </div>
    </div>
</body>

</html>