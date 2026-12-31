<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require 'comun.inc';
require 'funciones.inc';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "acti-gestiondelosactivos.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 - Activos fijos</title>
    <link href="favicon.ico" rel="shortcut icon" />

    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>

    <style>
        .inicio--no-shadow {
            box-shadow: none;
        }

        [v-cloak] {
            display: none;
        }
    </style>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'acti']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'acti']); ?>

    <section id="myapp" v-cloak>
        <form name="form2" method="post" action="">
            <nav>

                <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
                	<div class="d-flex">
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="location.href='acti-ordenActivacion'">
                        <span>Nuevo</span>
                        <svg viewBox="0 -960 960 960">
                            <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z" />
                        </svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('acti-principal','',''); mypop.focus();">
                        <span>Nueva ventana</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960">
                            <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
                        </svg>
                    </button>
                    <button type="button" class="btn btn-success d-flex justify-between align-items-center" @click="window.location.href='acti-gestiondelosactivos'">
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
                <table class="inicio">
                    <tr>
                        <td class="titulos" colspan="10">Ordenes de activación creadas:</td>
                        <td class="cerrar" style="width:7%" onClick="location.href='acti-principal.php'">Cerrar</td>
                    </tr>

                    <tr>
                        <td class="textonew01" style="width:3.5cm;">.: Código orden:</td>
                        <td>
                            <input type="text" v-model="codigoOrden">
                        </td>

                        <td class="textonew01" style="width:3.5cm;">.: Placa:</td>
                        <td>
                            <input type="text" v-model="placa">
                        </td>

                        <td class="textonew01" style="width:3.5cm;">.: Fecha inicial:</td>
                        <td>
                            <input type="text" name="fechaIni" value="<?php echo $_POST['fechaIni'] ?>" onKeyUp="return tabular(event,this)" id="fechaIni" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaIni');" class="colordobleclik" autocomplete="off" onChange="" readonly>
                        </td>

                        <td class="textonew01" style="width:3.5cm;">.: Fecha final:</td>
                        <td>
                            <input type="text" name="fechaFin" value="<?php echo $_POST['fechaFin'] ?>" onKeyUp="return tabular(event,this)" id="fechaFin" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaFin');" class="colordobleclik" autocomplete="off" onChange="" readonly>
                        </td>

                        <td>
                            <input type="button" class="btn btn-primary" value="Buscar activos" @click="buscarDatos">
                        </td>
                    </tr>
                </table>

                <div class='subpantalla' style='height:54vh; width:100%; margin-top:0px;'>
                    <table class=''>
                        <thead>
                            <tr>
                                <th class="titulosnew00" width="5%">Código orden</th>
                                <th class="titulosnew00" width="7%">Fecha registro</th>
                                <th class="titulosnew00" width="10%">Origen</th>
                                <th class="titulosnew00" width="10%">Placa</th>
                                <th class="titulosnew00">Nombre</th>
                                <th class="titulosnew00" width="10%">Clase</th>
                                <th class="titulosnew00" width="10%">Grupo</th>
                                <th class="titulosnew00" width="10%">Tipo</th>
                                <th class="titulosnew00" width="10%">Dependencia</th>
                                <th class="titulosnew00" width="10%">Valor</th>
                                <th class="titulosnew00" width="5%">Estado</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-for="(activo,index) in activos" v-on:dblclick="visualizar(activo)" v-bind:class="(index % 2 ? 'saludo1a' : 'saludo2')" style="font: 100% sans-serif;">
                                <td style="text-align:center; width: 5%;">{{ activo[0] }}</td>
                                <td style="text-align:center; width: 7%;">{{ activo[1] }}</td>
                                <td style="text-align:center; width: 10%;">{{ activo[2] }}</td>
                                <td style="text-align:center; width: 10%;">{{ activo[3] }}</td>
                                <td style="text-align:left;">{{ activo[4] }}</td>
                                <td style="text-align:left; width: 10%;">{{ activo[5] }}</td>
                                <td style="text-align:left; width: 10%;">{{ activo[6] }}</td>
                                <td style="text-align:left; width: 10%;">{{ activo[7] }}</td>
                                <td style="text-align:center; width: 10%;">{{ activo[11] }}</td>
                                <td style="text-align:right; width: 10%;">{{ formatonumero(activo[8]) }}</td>
                                <td style="text-align:center; width: 5%;"><img v-bind:src="activo[9]" v-bind:title="activo[10]" width="40px" height="40px"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </article>
        </form>

        <div id="cargando" v-if="loading" class="loading">
            <span>Cargando...</span>
        </div>

    </section>

    <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
    <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="activos_fijos/ordenActivacion/buscar/acti-buscarOrdenesActivacion.js"></script>
    </div>
    </div>
</body>

</html>