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
                        <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
                        <button type="button" @click="mypop=window.open('teso-historicoPredial.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Duplicar pantalla</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
                            </svg>
                        </button>
                        <button type="button" @click="printPDF()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
                            <span>Exportar PDF</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
                            </svg>
                        </button>
                    </div>
            </nav>
            <article>
                <!--TABS-->
                <div ref="rTabs" class="nav-tabs bg-white p-1">
                    <div class="nav-item active" @click="showTab(1)">Información general</div>
                    <div class="nav-item" @click="showTab(2)">Propietarios</div>
                </div>
                <!--CONTENIDO TABS-->
                <div ref="rTabsContent" class="nav-tabs-content bg-white">
                    <div class="nav-content active">
                        <h2 class="titulos m-0">Buscar predio</h2>
                        <div class="form-control w-50">
                            <div class="d-flex">
                                <input type="search" placeholder="Buscar por código catastral, documento o nombre" @keyup="search()" v-model="txtSearch">
                            </div>
                        </div>
                        <div>

                            <h2 class="titulos m-0">Información general: </h2>
                            <div class="d-flex">
                                <div class="form-control">
                                    <label class="form-label">Código catastral:</label>
                                    <input type="text" style="text-align:center;" v-model="txtCodigo" disabled readonly>
                                </div>
                                <div class="form-control">
                                    <label class="form-label">Nro Documento:</label>
                                    <input type="text" style="text-align:center;" v-model="txtDocumento" disabled readonly>
                                </div>
                                <div class="form-control">
                                    <label class="form-label">Nombre propietario:</label>
                                    <input type="text" style="text-align:center;" v-model="txtNombre" disabled readonly>
                                </div>
                                <div class="form-control">
                                    <label class="form-label">Área del terreno:</label>
                                    <input type="text" style="text-align:center;" v-model="txtArea" disabled readonly>
                                </div>
                                <div class="form-control">
                                    <label class="form-label">Área construida:</label>
                                    <input type="text" style="text-align:center;" v-model="txtConstruida" disabled readonly>
                                </div>
                                <div class="form-control">
                                    <label class="form-label">Dirección:</label>
                                    <input type="text" style="text-align:center;" v-model="txtDireccion" disabled readonly>
                                </div>
                            </div>
                            <div class="d-flex">
                                <div class="form-control">
                                    <label class="form-label">Total:</label>
                                    <input type="text" style="text-align:center;" v-model="txtTotal" disabled readonly>
                                </div>
                                <div class="form-control">
                                    <label class="form-label">Orden:</label>
                                    <input type="text" style="text-align:center;" v-model="txtOrden" disabled readonly>
                                </div>
                                <div class="form-control">
                                    <label class="form-label">Vigencia:</label>
                                    <input type="text" style="text-align:center;" v-model="txtVigencia" disabled readonly>
                                </div>
                                <div class="form-control">
                                    <label class="form-label">Avaluo vigente:</label>
                                    <input type="text" style="text-align:center;" v-model="txtAvaluo" disabled readonly>
                                </div>
                                <div class="form-control">
                                    <label class="form-label">Tipo predio:</label>
                                    <input type="text" style="text-align:center;" v-model="txtTipo" disabled readonly>
                                </div>
                                <div class="form-control">
                                    <label class="form-label">Destino económico:</label>
                                    <input type="text" style="text-align:center;" v-model="txtDestino" disabled readonly>
                                </div>
                            </div>
                        </div>
                        <h2 class="titulos m-0">Histórico: </h2>
                        <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                            <table v-show="arrData.length > 0" class="table fw-normal">
                                <thead>
                                    <tr>
                                        <th>No Liquidación</th>
                                        <th>Fecha liquidación</th>
                                        <th>Recibo</th>
                                        <th>Fecha recibo</th>
                                        <th>Cuenta</th>
                                        <th>Periodo</th>
                                        <th>Avaluo</th>
                                        <th>Tasa x mil</th>
                                        <th>Predial</th>
                                        <th>Interés predial</th>
                                        <th>Bomberil</th>
                                        <th>Interés bomberil</th>
                                        <th>Ambiente</th>
                                        <th>Interés ambiente</th>
                                        <th>Descuentos</th>
                                        <th>Total liquidado</th>
                                        <th class="text-center">Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(data,index) in arrData" :key="index">
                                        <td>{{data.idpredial}}</td>
                                        <td>{{data.fechali}}</td>
                                        <td>{{data.estado == 'P' ? data.recibo.id_recibos : " - " }}</td>
                                        <td>{{data.estado == 'P' ? data.recibo.fecha : " - " }}</td>
                                        <td>{{data.estado == 'P' ? data.recibo.cuenta : " - " }}</td>
                                        <td>{{data.vigliquidada}}</td>
                                        <td>{{formatNumero(data.avaluo)}}</td>
                                        <td>{{data.tasav}}</td>
                                        <td>{{formatNumero(data.predial)}}</td>
                                        <td>{{formatNumero(data.intpredial)}}</td>
                                        <td>{{formatNumero(data.bomberil)}}</td>
                                        <td>{{formatNumero(data.intbomb)}}</td>
                                        <td>{{formatNumero(data.medioambiente)}}</td>
                                        <td>{{formatNumero(data.intmedioambiente)}}</td>
                                        <td>{{formatNumero(data.descuentos)}}</td>
                                        <td>{{formatNumero(data.totaliquidavig)}}</td>
                                        <td class="text-center">
                                            <span class="badge badge-success" v-show="data.estado == 'P'">Pago</span>
                                            <span class="badge badge-danger" v-show="data.estado == 'N'">Anulado</span>
                                            <span class="badge badge-warning" v-show="data.estado == 'S'">Por pagar</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <table v-show="arrData.length == 0" class="table fw-normal">
                                <tbody>
                                    <tr>
                                        <td class="fw-bolder text-center">No hay información =( </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="nav-content">
                        <table class="table fw-normal">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Documento</th>
                                    <th class="text-center">Orden</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(data,index) in arrPropietarios" :key="index">
                                    <td>{{data.nombre}}</td>
                                    <td>{{data.documento}}</td>
                                    <td class="text-center">{{data.orden}}</td>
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
    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="tesoreria/historico_predial/buscar/teso-historicoBuscar.js?<?= date('d_m_Y_h_i_s'); ?>"></script>

</body>

</html>