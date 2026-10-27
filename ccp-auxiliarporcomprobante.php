<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require 'comun.inc';
require 'funciones.inc';

session_start();
date_default_timezone_set("America/Bogota");

?>

<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>:: IDEAL 10 - Presupuesto</title>
    <link href="favicon.ico" rel="shortcut icon" />

    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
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
    </style>

</head>

<body>

    <span id="todastablas2"></span>

    <header>
        <table>
            <tr>
                <script>
                    barra_imagenes("ccpet");
                </script><?php cuadro_titulos(); ?>
            </tr>
        </table>
    </header>
    <form name="form2" method="post" action="">
        <section id="myapp" v-cloak>
            <nav>
                <table>
                    <tr><?php menu_desplegable("ccpet"); ?></tr>
                </table>
                    <div class="bg-white group-btn p-1">
                        <button type="button" v-on:Click="location.href='ccp-auxiliarporcomprobante.php'" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
                        <button type="button" v-on:Click="location.href='ccp-auxiliarporcomprobante.php'" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Buscar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                            </svg>
                        </button>
                        <button type="button" onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Nueva ventana</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                            </svg>
                        </button>
                        <button type="button" v-on:click="excel" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                            <span>Exportar Excel</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
                                <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
                            </svg>
                        </button>
                    </div>
            </nav>
            <article>
                <table class="inicio ancho">
                    <tr>
                        <td class="titulos" colspan="9">Auxiliar por comprobante {{ tipo_comp }}</td>
                        <td class="cerrar" style="width:7%" onClick="location.href='ccp-principal.php'">Cerrar</td>
                    </tr>
                    <tr>
                        <td class="textoNewR" style="width: 8%;">
                            <label class="labelR">
                                Fecha inicial:
                            </label>
                        </td>
                        <td style="width: 10%;">
                            <input type="text" style="width: 90%;" v-model="fechaIni" name="fechaIni" readonly>
                            <input type="hidden" name="tipo_comp" v-model="tipo_comp">
                        </td>
                        <td class="textoNewR" style="width: 8%;">
                            <label class="labelR">
                                Fecha final:
                            </label>
                        </td>
                        <td style="width: 10%;">
                            <input type="text" style="width: 90%;" v-model="fechaFin" name="fechaFin" readonly>
                        </td>
                        <td class="textoNewR" style="width: 11%;">
                            <label class="labelR">
                                Sec. Presupuestal:
                            </label>
                        </td>
                        <td>
                            <input type="text" style="width: 90%;" v-model="seccion_presupuestal" readonly>
                        </td>
                        <td class="textoNewR" style="width: 8%;">
                            <label class="labelR">
                                Medio pago:
                            </label>
                        </td>
                        <td style="width: 10%;">
                            <input type="text" style="width: 90%;" v-model="medio_pago" readonly>
                        </td>
                        <td class="textoNewR" style="width: 10%;">
                            <label class="labelR">
                                Vigencia gasto:
                            </label>
                        </td>
                        <td style="width: 10%;">
                            <input type="text" style="width: 90%;" v-model="vigencia_gasto" readonly>
                        </td>
                    </tr>
                    <tr>
                        <td class="textoNewR">
                            <label class="labelR">
                                Fuente:
                            </label>
                        </td>
                        <td>
                            <input type="text" style="width: 90%;" v-model="fuente_f" readonly>
                        </td>
                        <td class="textoNewR">
                            <label class="labelR">
                                Cuenta:
                            </label>
                        </td>
                        <td>
                            <input type="text" style="width: 90%;" v-model="cuenta_f" readonly>
                        </td>
                        <td class="textoNewR">
                            <label class="labelR">
                                BPIM:
                            </label>
                        </td>
                        <td>
                            <input type="text" style="width: 94%;" v-model="bpim_inv" readonly>
                        </td>
                        <td class="textoNewR">
                            <label class="labelR">
                                Indicador Producto:
                            </label>
                        </td>
                        <td>
                            <input type="text" style="width: 95%;" v-model="programatico_inv" readonly>
                        </td>
                        <td class="textoNewR">
                            <label class="labelR">Detallado por cuenta:</label>
                        </td>
                        <td class="col-md-1" style="padding: 1px; padding-top:10px;">
                            <!-- <input type="checkbox"  id="checkbox" v-model="checked" v-on:change="valoresIniciales">
                                <label for="checkbox">
                                </label> -->

                            <input type="checkbox" id="checkbox" v-model="checked" v-on:change="valoresIniciales">
                            <label for="checkbox"></label>
                        </td>
                    </tr>
                </table>
                <div class='subpantalla' style='height:60vh; margin-top:0px; overflow:hidden'>
                    <table class='tablamvR' id="tableId">
                        <thead>
                            <tr style="text-align:Center;">
                                <th class="titulosnew00" style="width:5%;">Num. Comprobante</th>
                                <th class="titulosnew00" style="width:5%;">Fecha</th>
                                <th class="titulosnew00" style="width:15%;">Objeto</th>
                                <th class="titulosnew00" style="width:5%;">Tipo mov</th>
                                <th class="titulosnew00" style="width:6%;">Cuenta CCPET</th>
                                <th class="titulosnew00" style="width:5%;">CPC</th>
                                <th class="titulosnew00" style="width:5%;">Valor</th>
                                <th class="titulosnew00" style="width:5%;">Valor reversado</th>
                                <th class="titulosnew00" style="width:5%;">CDP</th>
                                <th class="titulosnew00" style="width:5%;">RP</th>
                                <th class="titulosnew00" style="width:5%;">CXP</th>
                                <th class="titulosnew00" style="width:5%;">Egreso</th>
                                <th class="titulosnew00" style="width:0.6%;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(row,index) in detalles" :key="index" v-bind:class="index % 2 ? 'contenidonew00' : 'contenidonew01'">
                                <td style="width:5%; text-align:center;">{{ row[0] }}</td>
                                <td style="width:5%;">{{ row[1] }}</td>
                                <td style="width:15%;">{{ row[2] }}</td>
                                <td style="width:5%; text-align:center;">{{ row[3] }}</td>
                                <td style="width:6%;">{{ row[4] }}</td>
                                <td style="width:5%;">{{ row[5] }}</td>
                                <td style="width:5%; text-align:right;">{{ formatonumero(row[6]) }}</td>
                                <td style="width:5%; text-align:right;">{{ formatonumero(row[7]) }}</td>
                                <td style="width:5%; text-align:center;">
                                    <span v-for="(cdp, i) in row[8]"><a class="clickComp" @click="redirectCdp(cdp)">{{ cdp }}</a> <strong v-if="i != row[8].length-1"> - </strong></span>
                                </td>
                                <td style="width:5%; text-align:center;">
                                    <span v-for="(rp, i) in row[9]"><a class="clickComp" @click="redirectRp(rp)">{{ rp }}</a> <strong v-if="i != row[9].length-1"> - </strong></span>
                                </td>
                                <td v-if="row[10].length > 0" style="width:5%; text-align:center;">
                                    <span v-for="(cxp, i) in row[10]"><a class="clickComp" @click="redirectCxp(cxp)">{{ cxp }}</a> <strong v-if="i != row[10].length-1"> - </strong></span>
                                </td>
                                <td v-else="row[11].length > 0" style="width:5%; text-align:center;">
                                    <span v-for="(cxpN, i) in row[11]"><a class="clickComp" @click="redirectCxpN(cxpN)">{{ cxpN }}</a> <strong v-if="i != row[11].length-1"> - </strong></span>
                                </td>
                                <td v-if="row[12].length > 0" style="width:5%; text-align:center;">
                                    <span v-for="(egreso, i) in row[12]"><a class="clickComp" @click="redirectEgreso(egreso)">{{ egreso }}</a> <strong v-if="i != row[12].length-1"> - </strong></span>
                                </td>
                                <td v-else="row[13].length > 0" style="width:5%; text-align:center;">
                                    <span v-for="(egresoN, i) in row[13]"><a class="clickComp" @click="redirectEgresoN(egresoN)">{{ egresoN }}</a> <strong v-if="i != row[13].length-1"> - </strong></span>
                                </td>

                                <input type="hidden" name='numComprobante[]' v-model="row[0]">
                                <input type="hidden" name='fecha[]' v-model="row[1]">
                                <input type="hidden" name='objeto[]' v-model="row[2]">
                                <input type="hidden" name='tipoMov[]' v-model="row[3]">
                                <input type="hidden" name='cuenta[]' v-model="row[4]">
                                <input type="hidden" name='cpc[]' v-model="row[5]">
                                <input type="hidden" name='valor[]' v-model="row[6]">
                                <input type="hidden" name='valorReversado[]' v-model="row[7]">
                                <input type="hidden" name='cdp[]' v-model="row[8]">
                                <input type="hidden" name='rp[]' v-model="row[9]">
                                <input type="hidden" name='cxp[]' v-model="row[11]">
                                <input type="hidden" name='egreso[]' v-model="row[13]">
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div id="cargando" v-if="loading" class="loading">
                    <span>Cargando...</span>
                </div>
            </article>
        </section>
    </form>

    <script type="module" src="./presupuesto_ccpet/AuxiliarGastos/ccp-auxiliarporcomprobante.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <!-- <script src="https://cdnjs.cloudflare.com/ajax/libs/vue/3.2.37/vue.global.min.js"></script> -->
    <!-- <script src="https://unpkg.com/vue@3"></script> -->
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
</body>

</html>