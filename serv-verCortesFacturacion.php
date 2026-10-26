<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "serv-menuFacturacionNew.php")) {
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
    <title>:: IDEAL 10 - Servicios públicos</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script src="sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
    <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
    <script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>

    <style>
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
    </style>
</head>

<body>
    <header>
        <table>
            <tr>
                <script>
                    barra_imagenes("serv");
                </script><?php cuadro_titulos(); ?>
            </tr>
        </table>
    </header>

    <form name="form2" method="post" action="">
        <section id="myapp" v-cloak>
            <nav>
                <table>
                    <tr><?php menu_desplegable("serv"); ?></tr>
                    <tr>
                        <td colspan="3" class="cinta">
                            <img src="imagenes/add.png" @click="window.location.href='serv-corteFacturacion.php'" class="mgbt" title="Nuevo">
                            <img src="imagenes/guardad.png" title="Guardar" class="mgbt">
                            <img src="imagenes/buscad.png" class="mgbt" title="Buscar">
                            <img src="imagenes/nv.png" onClick="mypop=window.open('serv-principal','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
                            <a @click="printPDF" class="mgbt"><img src="imagenes/print.png" title="Imprimir" /></a>
                        </td>
                    </tr>
                </table>
            </nav>
            <article>
                <div>
                    <div class='subpantalla' style='height:50vh; width:100%; margin-top:0px;  overflow-x:hidden'>
                        <table class='inicio' align='center'>
                            <tbody>
                                <tr>
                                    <td colspan='12' class='titulos'>.: Periodos liquidados:</td>
                                </tr>
                            </tbody>
                        </table>
                        <table class='inicio'>
                            <thead>
                                <tr>
                                    <th class="titulosnew00" style="width: 12.5%;">Periodo liquidado</th>
                                    <th class="titulosnew00" style="width: 12.5%;">Fecha inicial</th>
                                    <th class="titulosnew00" style="width: 12.5%;">Fecha final</th>
                                    <th class="titulosnew00" style="width: 12.5%;">Fecha de impresion</th>
                                    <th class="titulosnew00" style="width: 12.5%;">Fecha limite de pago</th>
                                    <th class="titulosnew00" style="width: 12.5%;">Fecha de suspension</th>
                                    <th class="titulosnew00" style="width: 12.5%;">Estado liquidación</th>
                                    <th class="titulosnew00" style="width: 12.5%;">Tarifas aplicadas</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr align="center" style="height:50px;" v-for="(data,index) in arrData" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                    <td>{{data.periodo}}</td>
                                    <td>{{data.inicial}}</td>
                                    <td>{{data.final}}</td>
                                    <td>{{data.impresion}}</td>
                                    <td>{{data.limite}}</td>
                                    <td>{{data.suspension}}</td>
                                    <td style="text-align:center;">
                                        <span v-if="data.estado == 'S'" style="padding:4px; border-radius:5px; background:#008000;color:#fff;font-weight:bold">ACTIVO</span>
                                        <span v-else style="padding:4px; border-radius:5px; background:#ff0000;color:#fff;font-weight:bold">CERRADO</span>
                                    </td>
                                    <td>{{data.tarifa}}</td>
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
    <script src="Librerias/vue/vue.min.js"></script>
    <script src="Librerias/vue/axios.min.js"></script>
    <script type="module" src="servicios_publicos/corte_facturacion/ver/serv-verCorteFacturacion.js?<?= date('d_m_Y_h_i_s'); ?>"></script>

</body>

</html>