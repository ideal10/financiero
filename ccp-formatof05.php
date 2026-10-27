<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
session_start();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
titlepag();
?>

<!DOCTYPE>
<html lang=es>

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>:: IDEAL 10 - Presupuesto</title>
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
    <script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
    <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
    <script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <style>
        .titulo-form {
            background-color: #559CFC;
            height: 30px;
            margin: 1px;
            padding: 2px 4px;
            color: white;
        }

        .fondo-form {
            background-color: #F6F6F6;
            margin-bottom: 0px;
            /* margin-top: 10px; */
            /* padding-top: 4px; */
        }

        input[type=number]::-webkit-inner-spin-button,
        input[type=number]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        input[type=number] {
            text-align: right;
            box-sizing: border-box;
            font: 120% sans-serif;
            width: 100% !important;
        }

        .c9 input[type="checkbox"]:not(:checked),
        .c9 input[type="checkbox"]:checked {
            position: absolute !important;
            left: -9999px !important;
        }

        .c9 input[type="checkbox"]:not(:checked)+#t9,
        .c9 input[type="checkbox"]:checked+#t9 {
            position: relative !important;
            padding-left: 1.95em !important;
            cursor: pointer !important;
        }

        /* checkbox aspect */
        .c9 input[type="checkbox"]:not(:checked)+#t9:before,
        .c9 input[type="checkbox"]:checked+#t9:before {
            content: '' !important;
            position: absolute !important;
            left: 0 !important;
            top: -2 !important;
            width: 1.55em !important;
            height: 1.55em !important;
            border: 2px solid #ccc !important;
            background: #fff !important;
            border-radius: 4px !important;
            box-shadow: inset 0 1px 3px rgba(0, 0, 0, .1) !important;
        }

        /* checked mark aspect */
        .c9 input[type="checkbox"]:not(:checked)+#t9:after,
        .c9 input[type="checkbox"]:checked+#t9:after {
            content: url(imagenes/tilde.png) !important;
            position: absolute !important;
            top: .1em;
            left: .3em !important;
            font-size: 1.3em !important;
            line-height: 0.8 !important;
            color: #09ad7e !important;
            transition: all .2s !important;
        }

        /* checked mark aspect changes */
        .c9 input[type="checkbox"]:not(:checked)+#t9:after {
            opacity: 0 !important;
            transform: scale(0) !important;
        }

        .c9 input[type="checkbox"]:checked+#t9:after {
            opacity: 1 !important;
            transform: scale(1) !important;
        }

        /* disabled checkbox */
        .c9 input[type="checkbox"]:disabled:not(:checked)+#t9:before,
        .c9 input[type="checkbox"]:disabled:checked+#t9:before {
            box-shadow: none !important;
            border-color: #bbb !important;
            background-color: #ddd !important;
        }

        .c9 input[type="checkbox"]:disabled:checked+#t9:after {
            color: #999 !important;
        }

        .c9 input[type="checkbox"]:disabled+#t9 {
            color: #aaa !important;
        }

        /* accessibility */
        .c9 input[type="checkbox"]:checked:focus+#t9:before,
        .c9 input[type="checkbox"]:not(:checked):focus+#t9:before {
            border: 2px dotted blue !important;
        }

        /* hover style just for information */
        .c9 #t9:hover:before {
            border: 2px solid #4778d9 !important;
        }

        #t9 {
            background-color: white !important;
        }

        [v-cloak] {
            display: none;
        }
    </style>
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">

</head>

<body>
    <!--  -->
    <header>
        <table>
            <tr>
                <script>
                    barra_imagenes("ccpet");
                </script><?php cuadro_titulos(); ?>
            </tr>
        </table>
    </header>
    <section id="myapp" v-cloak>
        <nav>
            <table>
                <tr><?php menu_desplegable("ccpet"); ?></tr>
            </table>
                <div class="bg-white group-btn p-1">
                    <button type="button" onClick="location.href='ccp-formatof05.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Nuevo</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                        </svg>
                    </button>
                    <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Guardar</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                        </svg>
                    </button>
                    <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Buscar</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                        </svg>
                    </button>
                    <button type="button" onClick="mypop=window.open('ccp-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Nueva ventana</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                        </svg>
                    </button>
                    <button type="button" @click="downloadExl" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                        <span>Exportar Excel</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
                            <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
                        </svg>
                    </button>
                    <button type="button" @click="downloadCsv" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Exportar csv</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
                        </svg>
                    </button>
                    <button type="button" onClick="location.href='ccp-ejecucionpresupuestal.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                        <span>Atr&aacute;s</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                        </svg>
                    </button>
                </div>
        </nav>

        <article>

            <table class="inicio ancho">
                <tr>
                    <td class="titulos" colspan="10" style="text-align: center">Buscar rp's - FORMATO F05</td>
                    <td class="cerrar" style="width:7%" onClick="location.href='ccp-principal.php'">Cerrar</td>
                </tr>
                <tr style="margin-bottom: 10px">
                    <td class="" style="width:2.5cm;">
                        <label class="labelR">Fecha Inicial:</label>
                    </td>
                    <td style="width:5%;">
                        <input type="text" name="fecha" value="<?php echo $_POST['fecha'] ?>" onKeyUp="return tabular(event,this)" id="fc_1198971545" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" autocomplete="off" onChange="" readonly>
                    </td>
                    <td class="" style="width:2.5cm;">
                        <label class="labelR">Fecha Final:</label>
                    </td>
                    <td style="width:5%;">
                        <input type="text" name="fecha2" value="<?php echo $_POST['fecha2'] ?>" onKeyUp="return tabular(event,this)" id="fc_1198971546" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971546');" class="colordobleclik" autocomplete="off" onChange="" readonly>
                    </td>

                    <td class="" style="width: 8%;">
                        <label class="labelR">Medio pago:</label>
                    </td>
                    <td style="width: 10%;">
                        <select style="width: 90%;" v-model="selectMedioPago" v-on:change="reiniciarVariable">
                            <option v-for="option in optionsMediosPagos" v-bind:value="option.value">
                                {{ option.text }}
                            </option>
                        </select>
                    </td>

                    <td class="" style="width: 8%;">
                        <label class="labelR">Vig. del gasto:</label>
                    </td>
                    <td style="width: 10%;">
                        <select style="width: 90%;" v-model="selectVigenciaGasto" v-on:change="reiniciarVariable">
                            <option value="-1">Todas</option>
                            <option v-for="vigenciaDeGasto in vigenciasdelgasto" v-bind:value="vigenciaDeGasto[0]">
                                {{ vigenciaDeGasto[1] }} - {{ vigenciaDeGasto[2] }}
                            </option>
                        </select>
                    </td>

                    <td colspan="2" style="padding-bottom:0px">
                        <em class="botonflechaverde" @click="buscarSaldos">Buscar</em>
                    </td>
                    <td></td>
                </tr>
            </table>

            <div class='subpantalla' style='height:66vh; width:99.2%; margin-top:0px;'>
                <table class='tablamv1' id="tableId">
                    <thead>
                        <tr style="text-align:Center;">
                            <th class="titulosnew00" style="width:10%;">N&uacute;mero</th>
                            <th class="titulosnew00">Rubro presupuestal</th>
                            <th class="titulosnew00">Nombre Rubro</th>
                            <th class="titulosnew00">Nombre Fuente</th>
                            <th class="titulosnew00">Fecha RP</th>
                            <th class="titulosnew00">Valor</th>
                            <th class="titulosnew00">CDP</th>
                            <!-- <th class="titulosnew00" >Fecha CDP</th> -->
                            <th class="titulosnew00">Contrato</th>
                            <th class="titulosnew00">Objeto</th>
                            <th class="titulosnew00">Tercero</th>
                            <th class="titulosnew00">NIT</th>
                            <!-- <th class="titulosnew00" >Valor del cdp</th>
                                <th class="titulosnew00" >Valor pagado</th> -->

                        </tr>
                    </thead>
                    <tbody>

                        <tr v-if="!existeInformacion">
                            <td colspan="18">
                                <div style="text-align: center; color:turquoise; font-size:large" class="h4 text-primary text-center">
                                    Utilice los filtros para buscar informaci&oacute;n.
                                </div>
                            </td>
                        </tr>
                        <tr v-for="(detalle, index) in detalles" v-bind:class="index % 2 ? 'contenidonew00' : 'contenidonew01'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
                            <td style=" font: 120% sans-serif; padding-left:5px; text-align:center;">{{ detalle[0] }}</td>
                            <td style="font: 120% sans-serif; padding-left:5px;">{{ detalle[1] }}</td>
                            <td style="font: 120% sans-serif; padding-left:5px;">{{ detalle[2] }}</td>
                            <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[3] }}</td>
                            <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[4] }}</td>
                            <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ formatonumero(detalle[5]) }}</td>
                            <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[6] }}</td>
                            <!-- <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[11] }}</td> -->
                            <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[7] }}</td>
                            <td style="font: 120% sans-serif; padding-left:5px;">{{ detalle[8] }}</td>
                            <td style="font: 120% sans-serif; padding-left:5px;">{{ detalle[9] }}</td>
                            <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ detalle[10] }}</td>
                            <!-- <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ formatonumero(detalle[12]) }}</td>
                                <td style="font: 120% sans-serif; padding-left:5px;text-align:center;">{{ formatonumero(detalle[13]) }}</td> -->

                        </tr>
                    </tbody>
                </table>
            </div>
            <div id="cargando" v-if="loading" class="loading">
                <span>Cargando...</span>
            </div>
        </article>
    </section>
    <!-- <script type="module" src="./ejemplo.js"></script> -->
    <!-- <script src="Librerias/vue3/dist/vue.global.js"></script> -->
    <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
    <script src="node_modules/file-saver/dist/FileSaver.min.js"></script>
    <script type="module" src="./presupuesto_ccpet/formatos/ccp-formatof05.js"></script>
    <!-- <script src="node_modules/axios/dist/axios.min.js"></script> -->
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>

</body>

</html>