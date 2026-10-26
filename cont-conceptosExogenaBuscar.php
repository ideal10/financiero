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
?>
<!DOCTYPE>
<html lang=es>

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>:: IDEAL 10 - Informes</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script src="sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
    <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
    <script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
</head>

<body>
    <header>
        <table>
            <tr>
                <script>
                    barra_imagenes("info");
                </script><?php cuadro_titulos(); ?>
            </tr>
        </table>
    </header>

    <form name="form2" method="post" action="">
        <section id="myapp" v-cloak>
            <div id="cargando" v-show="isLoading" class="loading" style="z-index: 10000;">
                <span>Cargando...</span>
            </div>
            <nav>
                <table>
                    <tr><?php menu_desplegable("info"); ?></tr>
                    <tr>
                        <td colspan="3" class="cinta">
                            <img src="imagenes/add.png" @click="window.location.href='cont-conceptosExogenaCrear.php'" class="mgbt" title="Nuevo">
                            <img src="imagenes/guardad.png" title="Guardar" class="mgbt">
                            <img src="imagenes/busca.png" @click="window.location.href='cont-conceptosExogenaBuscar.php'" class="mgbt" title="Buscar">
                            <img src="imagenes/nv.png" @click="mypop=window.open('info-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
                            <a href="cont-parametrosexogena.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
                        </td>
                    </tr>
                </table>
            </nav>
            <article>
                <div class="inicio">
                    <div>
                        <h2 class="titulos m-0">.: Buscar conceptos exógena configurados</h2>
                        <div class="form-control w-50">
                            <div class="d-flex">
                                <input type="search" placeholder="Buscar por código, formato o nombre" @keyup="search()" v-model="txtSearch">
                            </div>
                        </div>
                        <h2 class="titulos m-0">.: Resultados: {{ txtResults}} </h2>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                        <table class="table fw-normal table-hover text-center">
                            <thead>
                                <tr>
                                    <th>Consecutivo</th>
                                    <th>Concepto</th>
                                    <th>Nombre</th>
                                    <th>Formato</th>
                                    <th>Fecha</th>
                                    <th>Estado</th>
                                    <th>Opciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr @dblclick="editItem(data.id)" v-for="(data,index) in arrDataCopy" :key="data.id">
                                    <td class="text-center">{{ data.id }}</td>
                                    <td class="text-center">{{ data.codigo }}</td>
                                    <td class="text-left">{{ data.nombre}}</td>
                                    <td class="text-center">{{ data.formato}}</td>
                                    <td class="text-center">{{ data.fecha }}</td>
                                    <td class="text-center">
                                        <span :class="[data.estado =='S' || data.estado =='A'? 'badge-success' : 'badge-danger']" class="badge">{{ data.estado == "S" ? "Activo" : "Inactivo"}}</span>
                                    </td>
                                    <td class="d-flex justify-center">
                                        <button type="button" :class="[data.estado=='S' ? 'btn-danger':'btn-success']" class="btn m-1" @click="changeStatus(data)">
                                            {{ data.estado == 'S' ? "Desactivar" : "Activar"}}
                                        </button>
                                    </td>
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
    <script type="module" src="contabilidad_vue/exogena_conceptos/buscar/cont-conceptosBuscar.js?<?= date('d_m_Y_h_i_s'); ?>"></script>

</body>

</html>