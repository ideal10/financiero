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
    <title>:: IDEAL 10 - Tesorería</title>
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
    <header>
        <table>
            <tr>
                <script>
                    barra_imagenes("teso");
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
                    <tr><?php menu_desplegable("teso"); ?></tr>

                </table>
                <div class="bg-white group-btn p-1">
                    <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
                    <button type="button" @click="window.location.href='teso-modificarBancoReciboCajaBuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Buscar</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                        </svg>
                    </button>
                    <button type="button" @click="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Agenda</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
                        </svg>
                    </button>
                    <button type="button" @click="mypop=window.open('teso-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Nueva ventana</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                        </svg>
                    </button>
                    <button type="button" @click="mypop=window.open('teso-modificarBancoReciboCajaBuscar.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Duplicar pantalla</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
                        </svg>
                    </button>
                    <button type="button" onclick="location.href='teso-modificabancos.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                        <span>Atrás</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                        </svg>
                    </button>
                </div>
            </nav>
            <article>
                <!--TABS-->
                <div ref="rTabs" class="nav-tabs inicio">
                    <div class="nav-item active" @click="showTab(1)">Recibos General</div>
                    <div class="nav-item" @click="showTab(2)">Historial de cambios</div>
                </div>
                <div ref="rTabsContent" class="nav-tabs-content">
                    <div class="nav-content active">
                        <div class="inicio">
                            <div>
                                <h2 class="titulos m-0">.: Cambio de bancos para recibo de caja</h2>
                                <div class="form-control w-50">
                                    <div class="d-flex">
                                        <input type="search" placeholder="Buscar por número de recibo" @keyup="search('recibos',1)" v-model="txtSearch">
                                    </div>
                                </div>
                                <h2 class="titulos m-0">.: Resultados: {{ txtResults}} </h2>
                            </div>
                            <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                                <table class="table table-hover text-center fw-normal">
                                    <thead>
                                        <tr>
                                            <th>No Recibo</th>
                                            <th>Concepto</th>
                                            <th>Fecha</th>
                                            <th>Documento</th>
                                            <th>Contribuyente</th>
                                            <th>Valor</th>
                                            <th>No.liquidación</th>
                                            <th>Tipo</th>
                                            <th class="text-center">Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr @dblclick="editItem(data.id_recibos)" v-for="data in arrData" :key="data.id_recibos">
                                            <td>{{ data.id_recibos }}</td>
                                            <td class="text-left">{{ data.descripcion}}</td>
                                            <td>{{ data.fecha}}</td>
                                            <td class="text-left">{{ data.tercero.documento}}</td>
                                            <td class="text-left">{{ data.tercero.nombre}}</td>
                                            <td class="text-right">{{data.valor}}</td>
                                            <td class="text-center">{{data.id_recaudo}}</td>
                                            <td class="text-left">{{data.tipo}}</td>
                                            <td class="text-center">
                                                <span :class="[data.estado =='S' ? 'badge-success' : 'badge-danger']" class="badge">{{ data.estado == "S"  ? "Activo" : "Inactivo"}}</span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div v-if="arrData !=''" class="inicio">
                            <p style="text-align:center">Página {{ intPage }} de {{ intTotalPages }}</p>
                            <ul style="list-style:none; padding:0;display:flex;justify-content: center;align-items:center">
                                <li v-show="intPage > 1" @click="search('recibos',intPage = 1)" style="cursor:pointer;padding:4px 10px;background:#fff; border:1px solid #39c">
                                    << </li>
                                <li v-show="intPage > 1" @click="search('recibos',--intPage)" style="cursor:pointer;padding:4px 10px;background:#fff; border:1px solid #39c">
                                    << /li>
                                <li v-show="intPage < intTotalPages" @click="search('recibos',++intPage)" style="cursor:pointer;padding:4px 10px;background:#fff; border:1px solid #39c">></li>
                                <li v-show="intPage < intTotalPages" @click="search('recibos',intPage = intTotalPages)" style="cursor:pointer;padding:4px 10px;background:#fff; border:1px solid #39c">>></li>
                            </ul>
                        </div>
                    </div>
                    <div class="nav-content">
                        <div class="inicio">
                            <div>
                                <h2 class="titulos m-0">.: Historial de cambios de bancos para recibo de caja</h2>
                                <div class="form-control w-50">
                                    <div class="d-flex">
                                        <input type="search" placeholder="Buscar por número de recibo" @keyup="search('historial',1)" v-model="txtSearchHistorial">
                                    </div>
                                </div>
                                <h2 class="titulos m-0">.: Resultados: {{ txtResultsHistorial}} </h2>
                            </div>
                            <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                                <table class="table text-center fw-normal">
                                    <thead>
                                        <tr>
                                            <th>No Recibo</th>
                                            <th>Fecha de cambio</th>
                                            <th>Usuario</th>
                                            <th>Cuenta anterior</th>
                                            <th>Cuenta nueva</th>
                                            <th>Concepto</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="data in arrHistorial" :key="data.id_recibos">
                                            <td>{{ data.id_recibos }}</td>
                                            <td class="text-left">{{ data.fecha}}</td>
                                            <td class="text-left">{{ data.nom_usu}}</td>
                                            <td class="text-left">{{ data.cuentabanco_ant}}</td>
                                            <td class="text-left">{{ data.cuentabanco_nu}}</td>
                                            <td class="text-left">{{data.concepto}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div v-if="arrHistorial !=''" class="inicio">
                            <p style="text-align:center">Página {{ intPageHistorial }} de {{ intTotalPagesHistorial }}</p>
                            <ul style="list-style:none; padding:0;display:flex;justify-content: center;align-items:center">
                                <li v-show="intPageHistorial > 1" @click="search('historial',intPageHistorial = 1)" style="cursor:pointer;padding:4px 10px;background:#fff; border:1px solid #39c">
                                    << </li>
                                <li v-show="intPageHistorial > 1" @click="search('historial',--intPageHistorial)" style="cursor:pointer;padding:4px 10px;background:#fff; border:1px solid #39c">
                                    << /li>
                                <li v-show="intPageHistorial < intTotalPagesHistorial" @click="search('historial',++intPageHistorial)" style="cursor:pointer;padding:4px 10px;background:#fff; border:1px solid #39c">></li>
                                <li v-show="intPageHistorial < intTotalPagesHistorial" @click="search('historial',intPageHistorial = intTotalPagesHistorial)" style="cursor:pointer;padding:4px 10px;background:#fff; border:1px solid #39c">>></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </article>
        </section>
    </form>

    <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
    <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="tesoreria/modificarbanco_recibocaja/buscar/teso-reciboCajaBuscar.js?<?= date('d_m_Y_h_i_s'); ?>"></script>

</body>

</html>