<?php

header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
session_start();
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
                </table>
                    <div class="bg-white group-btn p-1">
                        <button type="button" @click="window.location.href='cont-conceptosExogenaCrear.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Nuevo</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                            </svg>
                        </button>
                        <button type="button" @click="save" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Guardar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                            </svg>
                        </button>
                        <button type="button" @click="window.location.href='cont-conceptosExogenaBuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Buscar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                            </svg>
                        </button>
                        <button type="button" @click="mypop=window.open('info-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Nueva ventana</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                            </svg>
                        </button>
                        <button type="button" onclick="location.href='cont-conceptosExogenaBuscar.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
                        <h2 class="titulos m-0">.: Editar configuración conceptos exógena</h2>
                        <div class="d-flex align-items-center">
                            <div class="form-control w-25">
                                <label class="form-label">.: Consecutivo:</label>
                                <div class="d-flex">
                                    <button v-show="txtConsecutivo > 1" type="button" class="btn btn-primary" @click="editItem(--txtConsecutivo)">
                                        <</button>
                                            <input type="text" style="text-align:center;" v-model="txtConsecutivo" @change="editItem(txtConsecutivo)">
                                            <button v-show="txtConsecutivo < txtMax" type="button" class="btn btn-primary" @click="editItem(++txtConsecutivo)">></button>
                                </div>
                            </div>
                            <div class="form-control w-25">
                                <label class="form-label">.: Formato <span class="text-danger fw-bolder">*</span></label>
                                <select @change="getConceptos" v-model="selectFormato">
                                    <option selected value="0">Seleccione</option>
                                    <option v-for="(data,index) in arrFormatos" :key="index" :value="data.formato">
                                        {{ data.formato+" - "+data.nombre}}
                                    </option>

                                </select>
                            </div>
                            <div class="form-control w-50">
                                <label class="form-label">.: Concepto <span class="text-danger fw-bolder">*</span></label>
                                <div class="d-flex">
                                    <select class="w-25" @change="getConceptoNombre" v-model="selectConcepto">
                                        <option selected value="0">Seleccione</option>
                                        <option v-for="(data,index) in arrConceptosFormato" :key="index" :value="data.codigo">
                                            {{ data.codigo+" - "+data.nombre}}
                                        </option>
                                    </select>
                                    <input type="text" v-model="objConcepto.nombre" disabled>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div>
                        <h2 class="titulos m-0">.: Asignar cuentas <span class="text-danger fw-bolder">*</span></h2>
                        <div class="d-flex">
                            <div class="form-control w-50">
                                <label class="form-label" for="">.: Cuenta contable:</label>
                                <div class="d-flex">
                                    <input v-model="objCuenta.cuenta" type="text" @change="search('cod_cuenta')" @dblclick="isModal=true" class="w-25 colordobleclik">
                                    <input v-model="objCuenta.nombre" type="text" disabled readony>
                                </div>
                            </div>
                            <div class="form-control w-25">
                                <label class="form-label" for="">.: Tipo:</label>
                                <div class="d-flex">
                                    <select v-model="selectTipo">
                                        <option value="1">Debito</option>
                                        <option value="2">Credito</option>
                                        <option value="3">Saldo</option>
                                        <option value="4">Debito/Credito</option>
                                        <option value="5">Credito/Debito</option>
                                    </select>
                                    <button type="button" class="btn btn-primary" @click="addItem">Agregar</button>
                                </div>
                            </div>
                        </div>
                        <div class="overflow-auto max-vh-25 overflow-x-hidden p-2">
                            <table class="table fw-normal">
                                <thead>
                                    <tr>
                                        <th>Cuenta</th>
                                        <th>Nombre cuenta</th>
                                        <th>Tipo</th>
                                        <th>Opciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(data,index) in arrCuentasDetalle" :key="index">
                                        <td>{{ data.cuenta}}</td>
                                        <td>{{ data.nombre}}</td>
                                        <td>{{ data.tipo}}</td>
                                        <td>
                                            <button type="button" class="btn btn-danger m-1" @click="delItem(data)">Eliminar</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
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
                                        <td class="titulos" colspan="2">.: Buscar cuentas</td>
                                        <td class="cerrar" style="width:7%" @click="isModal = false">Cerrar</td>
                                    </tr>
                                </table>
                                <div class="bg-white">
                                    <div class="form-control m-0 p-2 w-inherit">
                                        <input type="search" placeholder="Buscar" @keyup="search('modal_cuenta')" v-model="txtSearch">
                                    </div>
                                    <p class="fw-bolder m-0 p-2">Resultados de búsqueda: {{txtResults}}</p>
                                    <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                                        <table class="table table-hover fw-normal">
                                            <thead>
                                                <tr>
                                                    <th>Cuenta</th>
                                                    <th>Descripción</th>
                                                    <th>Tipo</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="(data,index) in arrCuentasCopy" @dblclick="selectItem(data)" :key="index">
                                                    <td>{{data.cuenta}}</td>
                                                    <td>{{data.nombre}}</td>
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
    <script type="module" src="contabilidad_vue/exogena_conceptos/editar/cont-conceptosEditar.js?<?= date('d_m_Y_h_i_s'); ?>"></script>

</body>

</html>