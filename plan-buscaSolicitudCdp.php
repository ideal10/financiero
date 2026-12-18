<?php
/**
 * RETIRED: Presupuesto > Buscar solicitud de CDP now lives at
 * presupuesto/procesos/solicitud-cdp/buscar
 * (app/Http/Controllers/Presupuesto/Procesos/SolicitudCdp/SolicitudCdpController.php,
 * Modules\Presupuesto\SolicitudCdp\BusquedaSolicitudCdpQuery), which lists,
 * opens and exports the same requests (annulling moved to the request view).
 * This page only forwards old links there; the code below is kept only as a
 * record.
 */
header('Location: presupuesto/procesos/solicitud-cdp/buscar');
exit;
?>
<?php

header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!checkPermisoLegacy("r", "plan-creaSolicitudCdp")) {
    header("location: index2");
    die();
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
    <title>IDEAL 10 - Presupuesto</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
    <script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>

    <section id="myapp" v-cloak>
        <input type="hidden" value="2" ref="pageType">
        <div class="loading-container" v-show="isLoading">
            <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
        </div>
        <nav>
            <?php
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermisoLegacy("w"), "url" => URL_LEGACY . "/plan-creaSolicitudCdp"],
                "excel" => ["mostrar" => checkPermisoLegacy("r", "plan-creaSolicitudCdp"), "evento" => "@click", "funcion" => "excel()"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL_LEGACY . "/plan-buscaSolicitudCdp"],
            ];
            getTemplateLegacy('navButtons', $data);
            ?>
        </nav>
        <article>
            <div class="bg-white">
                <h2 class="titulos m-0">Buscar solicitudes de CDP</h2>
                
                <div class="d-flex">
                    <div class="form-control W-25">
                        <label class="form-label">Fecha inicial:</label>
                        <input type="date" class="text-center" v-model="searchFechaIni">
                    </div>

                    <div class="form-control W-25">
                        <label class="form-label">Fecha final:</label>
                        <input type="date" class="text-center" v-model="searchFechaFin">
                    </div>

                    <div class="form-control">
                        <label class="form-label">Objeto:</label>
                        <input type="search" v-model="searchObjeto" @keyup.enter="getSearch()" placeholder="buscar por objeto">
                    </div>

                    <div class="form-control W-35">
                        <label class="form-label">Consecutivo:</label>
                        <input type="search" class="text-center" v-model="searchConsecutivo" @keyup.enter="getSearch()">
                    </div>

                    <div class="form-control W-25">
                        <label class="form-label">Estado:</label>
                        <select v-model="searchEstado">
                            <option value="">Seleccione</option>
                            <option value="S">Pendiente</option>
                            <option value="A">Aprobado</option>
                            <option value="N">Anulado</option>
                        </select>
                    </div>
    
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select class="text-center" v-model="selectPorPagina">
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                            <option value="1000">1000</option>
                            <option value="">Todo</option>
                        </select>
                    </div>
    
                    <div class="form-control text-center w-15">
                        <label class="form-label" for=""><span class="text-danger fw-bolder">*</span></label>
                        <button type="button" class="btn btn-primary" @click="getSearch()">Buscar</button>
                    </div>  
                </div>


                <div class="table-responsive" style="height:55vh">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Vigencia</th>
                                <th>Consecutivo</th>
                                <th>Fecha solicitud</th>
                                <th>Fecha vencimiento</th>
                                <th>Area solicitante</th>
                                <th>Objeto</th>
                                <th>Estado</th>
                                <th>Anular</th>
                                <th>CDP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in dataSearch" :key="index" @dblclick="location.href='plan-visualizarSolicitudCdp?id='+data.id" class="text-center">
                                <td>{{data.vigencia}}</td>
                                <td>{{data.consecutivo}}</td>
                                <td>{{formatFecha(data.fecha_solicitud)}}</td>
                                <td>{{formatFecha(data.fecha_vencimiento)}}</td>
                                <td>{{data.nombre_area}}</td>
                                <td class=text-left>{{data.objeto}}</td>
                                <td class="text-center">
                                    <span :class="[data.estado == 'S' ? 'badge-warning' : ((data.estado == 'N') ? 'badge-danger' : 'badge-success')]" class="badge">
                                        {{ (data.estado == 'S') ? "Pendiente" : ((data.estado == 'N') ? "Anulado" : "Aprobado") }}
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex justify-center gap-2" v-if="data.estado == 'S'">
                                        <button type="button" class="btn btn-danger btn-sm m-0" @click="anulaSolicitud(data.id, index)">Anular</button>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex justify-center gap-2" v-if="data.estado == 'A'">
                                        <button type="button" class="btn btn-primary btn-sm m-0" @click="verCdp(data.consecutivo)">Ver CDP</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="dataSearch.length > 0" class="list-pagination-container">
                    <p>Página {{ intPagina }} de {{ intTotalPaginas }}</p>
                    <ul class="list-pagination">
                        <li v-show="intPagina > 1" @click="getSearch(intPagina = 1)"><< </li>
                        <li v-show="intPagina > 1" @click="getSearch(--intPagina)"><</li>
                        <li v-for="(pagina,index) in arrBotones" :class="intPagina == pagina ? 'active' : ''" @click="getSearch(intPagina)" :key="index">{{pagina}}</li>
                        <li v-show="intPagina < intTotalPaginas" @click="getSearch(++intPagina)">></li>
                        <li v-show="intPagina < intTotalPaginas" @click="getSearch(intPagina = intTotalPaginas)" >>></li>
                    </ul>
                </div>
            </div>
        </article>
    </section>

    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="planeacion/solicitudCdp/js/cdp_functions.js"></script>

    </div>
    </div>
</body>

</html>