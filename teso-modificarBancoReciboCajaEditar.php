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
                        <button type="button" @click="save()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
                        <button type="button" @click="mypop=window.open('teso-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Nueva ventana</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                            </svg>
                        </button>
                        <button type="button" onclick="location.href='teso-modificarBancoReciboCajaBuscar.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                            <span>Atr&aacute;s</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                            </svg>
                        </button>
                    </div>
            </nav>
            <article>
                <div class="inicio">
                    <div>
                        <h2 class="titulos m-0">.: Cambio de banco para recibo de caja</h2>
                        <div class="d-flex justify-between w-75">
                            <div class="form-control w-25">
                                <label class="form-label">.: No Recibo:</label>
                                <div class="d-flex">
                                    <button v-show="txtConsecutivo > 1" type="button" class="btn btn-primary" @click="editItem(--objRecibo.id_recibos)">
                                        <</button>
                                            <input type="text" style="text-align:center;" v-model="objRecibo.id_recibos" @change="editItem(objRecibo.id_recibos)">
                                            <button v-show="txtConsecutivo < txtMax" type="button" class="btn btn-primary" @click="editItem(++objRecibo.id_recibos)">></button>
                                </div>
                            </div>
                            <div class="form-control w-25">
                                <label class="form-label">.: No liquidación:</label>
                                <input type="text" style="text-align:center;" v-model="objRecibo.id_recaudo" disabled readonly>
                            </div>
                            <div class="form-control w-25">
                                <label class="form-label">.: Estado:</label>
                                <input type="text" style="text-align:center;" v-model="objRecibo.estado" disabled readonly>
                            </div>
                            <div class="form-control w-25">
                                <label class="form-label">.: Documento:</label>
                                <input type="text" v-model="objRecibo.tercero.documento" disabled readonly>
                            </div>
                            <div class="form-control">
                                <label class="form-label">.: Nombre:</label>
                                <input type="text" v-model="objRecibo.tercero.nombre" disabled readonly>
                            </div>
                        </div>
                        <div class="d-flex w-75">
                            <div class="form-control w-25">
                                <label class="form-label" for="">.: Fecha:</label>
                                <input type="text" v-model="objRecibo.fecha" disabled readonly>
                            </div>
                            <div class="form-control w-25">
                                <label class="form-label" for="">.: Tipo:</label>
                                <input type="text" v-model="objRecibo.tipo_texto" disabled readonly>
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="">.: Concepto:</label>
                                <input type="text" v-model="objRecibo.descripcion" disabled readonly>
                            </div>
                        </div>
                        <div class="d-flex w-75">
                            <div class="form-control">
                                <label class="form-label" for="">.: Cuenta bancaria <span class="text-danger fw-bolder">*</span>:</label>
                                <div class="d-flex">
                                    <input type="text" class="w-25 colordobleclik" @dblclick="isModal=true" @change="search('codigo_cuenta')" v-model="objCuenta.ncuentaban">
                                    <input type="text" class="w-25" :value="objCuenta.tipo" disabled readonly>
                                    <input type="text" :value="objCuenta.razonsocial" disabled readonly>
                                </div>
                            </div>
                            <div class="form-control w-25">
                                <label class="form-label" for="">.: Valor:</label>
                                <input type="text" v-model="objRecibo.valor" disabled readonly>
                            </div>
                        </div>
                        <div class="d-flex w-75">
                            <div class="form-control">
                                <label class="form-label" for="">.: Causa de cambio <span class="text-danger fw-bolder">*</span>:</label>
                                <input type="text" v-model="strCausaCambio">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="inicio">
                    <h2 class="titulos m-0">.: Detalle recibo de caja</h2>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                        <table class="table text-center fw-normal">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Ingreso</th>
                                    <th>Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(data,index) in arrDetalle" :key="index">
                                    <td>{{data.codigo}}</td>
                                    <td class="text-left">{{data.nombre}}</td>
                                    <td class="text-right">{{data.valor}}</td>
                                </tr>
                                <tr>
                                    <td colspan="2" class="text-right fw-bold">Total:</td>
                                    <td class="text-right fw-bold">{{objRecibo.valor}}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </article>
            <!--MODALES-->
            <div v-show="isModal">
                <transition name="modal">
                    <div class="modal-mask">
                        <div class="modal-wrapper">
                            <div class="modal-container">
                                <table class="inicio ancho">
                                    <tr>
                                        <td class="titulos" colspan="2">.: Buscar cuenta bancaria</td>
                                        <td class="cerrar" style="width:7%" @click="isModal = false">Cerrar</td>
                                    </tr>
                                </table>
                                <div class="bg-white">
                                    <div class="form-control m-0 p-2 w-inherit">
                                        <input type="search" placeholder="Buscar" @keyup="search('modal_cuenta')" v-model="txtSearch">
                                    </div>
                                    <p class="fw-bolder m-0 p-2">Resultados de búsqueda: {{ txtResults}} </p>
                                    <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                                        <table class="table table-hover fw-normal">
                                            <thead>
                                                <tr>
                                                    <th>Nombre</th>
                                                    <th>Cuenta</th>
                                                    <th>Cuenta bancaria</th>
                                                    <th>Tipo</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr @dblclick="selectItemModal(data,'cuenta')" v-for="(data,index) in arrModalCuentas" :key="index">
                                                    <td>{{data.razonsocial}}</td>
                                                    <td>{{data.cuenta}}</td>
                                                    <td>{{data.ncuentaban}}</td>
                                                    <td>{{data.tipo}}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </transition>
            </div>
        </section>
    </form>
    <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
    <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="tesoreria/modificarbanco_recibocaja/editar/teso-reciboCajaEditar.js?<?= date('d_m_Y_h_i_s'); ?>"></script>
</body>

</html>