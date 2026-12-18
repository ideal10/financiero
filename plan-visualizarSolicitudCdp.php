<?php
/**
 * RETIRED: Presupuesto > Solicitud de CDP (ver) now lives at
 * presupuesto/procesos/solicitud-cdp/ver/{consecutivo}?vigencia=
 * (app/Http/Controllers/Presupuesto/Procesos/SolicitudCdp/SolicitudCdpController.php,
 * Modules\Presupuesto\SolicitudCdp\SolicitudCdpQuery and SolicitudCdpRecorder),
 * which shows, edits, annuls and prints the same requests. Old links named
 * the request by its id (?id=): this page looks up its number and year and
 * forwards there (to the search when the id is unknown); the code below is
 * kept only as a record.
 */
require_once __DIR__.'/vendor/autoload.php';
$target = 'presupuesto/procesos/solicitud-cdp/buscar';
$requestId = (int) ($_GET['id'] ?? 0);
if ($requestId > 0) {
    $statement = App\Database::mysqli()->prepare('SELECT consecutivo, vigencia FROM plan_solicitud_cdp WHERE id = ?');
    $statement->bind_param('i', $requestId);
    $statement->execute();
    $found = $statement->get_result()->fetch_assoc();
    if ($found !== null) {
        $target = 'presupuesto/procesos/solicitud-cdp/ver/'.(int) $found['consecutivo'].'?vigencia='.rawurlencode((string) $found['vigencia']);
    }
}
header('Location: '.$target);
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
    <style>
        [v-cloak] {
            display: none;
        }
    </style>
</head>

<body class="overflow-auto" style="max-height:100vh">
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>

    <section id="myapp" v-cloak>
        <input type="hidden" value="3" ref="pageType">
        <div class="loading-container" v-show="isLoading">
            <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
        </div>
        <nav>
            <?php
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermisoLegacy("w"), "url" => URL_LEGACY . "/plan-creaSolicitudCdp"],
                "guardar" => ["mostrar" => checkPermisoLegacy("u", "plan-creaSolicitudCdp"), "evento" => "@click", "funcion" => "update()"],
                "pdf" => ["mostrar" => checkPermisoLegacy("r", "plan-creaSolicitudCdp"), "evento" => "@click", "funcion" => "pdf()"],
                "buscar" => ["mostrar" => true, "url" => URL_LEGACY . "/plan-buscaSolicitudCdp"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL_LEGACY . "/plan-visualizarSolicitudCdp?id=" . $_GET['id']],
            ];
            getTemplateLegacy('navButtons', $data);
            ?>
        </nav>
        <article>
            <div class="bg-white">
                <div>
                    <h2 class="titulos m-0">Visualizar solicitud de CDP</h2>

                    <div class="d-flex">
                        <div class="w-50 d-flex">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Consecutivo:</label>
                                <div class="d-flex">
                                    <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                                    <input type="text" style="text-align:center;" v-model="consecutivo" readonly>
                                    <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
                                </div>
                            </div>
                            <div class="form-control">
                                <label class="form-label m-0" for="">Fecha solicitud<span class="text-danger fw-bolder">*</span></label>
                                <input type="date" class="text-center" v-model="fechaSolicitud" @change="sumaDias()">
                            </div>

                            <div class="form-control">
                                <label class="form-label m-0" for="">Fecha de vencimiento</label>
                                <input type="date" class="text-center" v-model="fechaVencimiento" readonly>
                            </div>

                            <div class="form-control">
                                <label class="form-label m-0" for="">Código PAA<span class="text-danger fw-bolder">*</span></label>
                                <input type="text" class="text-center" v-model="codPaa" readonly>
                            </div>
                        </div>
                        <div class="w-50 d-flex">
                            <div class="form-control w-50">
                                <label class="form-label m-0" for="">Modalidad de contratación</label>
                                <input type="text" v-model="modalidad" readonly>
                            </div>

                            <div class="form-control justify-between">
                                <label class="form-label m-0" for=""></label>
                                <input type="text" v-model="nomPaa" readonly>
                            </div>
                        </div>

                    </div>

                    <div class="d-flex">
                        <div class="w-50 d-flex">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Area solicitante<span class="text-danger fw-bolder">*</span></label>
                                <input type="text" v-model="nomArea" readonly>
                            </div>
                            <div class="form-control">
                                <label class="form-label m-0" for="">Tipo de presupuesto<span class="text-danger fw-bolder">*</span></label>
                                <select v-model="tipoPresupuesto" disabled>
                                    <option value="">Seleccione</option>
                                    <option value="1">Funcionamiento</option>
                                    <option value="2">Inversión</option>
                                    <option value="3">Funcionamiento/Inversión</option>
                                    <option value="4">Servicio a la deuda</option>
                                </select>
                            </div>
                            <div class="form-control" v-show="tipoPresupuesto==2">
                                <label class="form-label m-0" for="">Sector<span class="text-danger fw-bolder">*</span></label>
                                <div class="d-flex">
                                    <input type="text" class="text-center w-25" v-model="codSector" readonly>
                                    <input type="text" class="text-center" v-model="nomSector" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="w-50 d-flex">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Contrato / Act. Adm<span class="text-danger fw-bolder">*</span></label>
                                <select v-model="tipoDocumento" disabled>
                                    <option value="">Seleccione</option>
                                    <option value="1">Tipo de contrato</option>
                                    <option value="2">Acto administrativo</option>
                                </select>
                            </div>
                            <div class="form-control" v-show="tipoDocumento==1">
                                <label class="form-label m-0" for="">Tipo de contrato<span class="text-danger fw-bolder">*</span></label>
                                <select v-model="tipoContrato" disabled>
                                    <option value="">Seleccione</option>
                                    <option value="1">Obra</option>
                                    <option value="2">Consultora servicio</option>
                                    <option value="3">Suministro y/o compraventa</option>
                                </select>
                            </div>

                            <div class="form-control" v-show="tipoDocumento==2">
                                <label class="form-label m-0" for="">Número acto<span class="text-danger fw-bolder">*</span></label>
                                <input type="text" class="text-center" v-model="numeroActo" readonly>
                            </div>

                            <div class="form-control" v-show="tipoDocumento==2">
                                <label class="form-label m-0" for="">Fecha acto<span class="text-danger fw-bolder">*</span></label>
                                <input type="date" class="text-center" v-model="fechaActo" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex">
                        <div class="form-control">
                            <label class="form-label m-0" for="">Objeto<span class="text-danger fw-bolder">*</span></label>
                            <textarea class="form-control" v-model="objeto"></textarea>
                        </div>
                    </div>
                </div>

                <h5 class="titulos m-0">Cuenta CCPET y clasificadores complementarios</h5>
                <div ref="rTabs" class="nav-tabs p-1">
                    <div class="nav-item active" @click="showTab(1)">Vigencia actual</div>
                    <div class="nav-item" @click="showTab(2)">Vigencias futuras</div>
                </div>
                <div ref="rTabsContent" class="nav-tabs-content">
                    <div class="nav-content active">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Tipo de presupuesto</th>
                                    <th>Dependendencia</th>
                                    <th>Medio pago</th>
                                    <th>Vig de gasto</th>
                                    <th>Cuenta</th>
                                    <th>Fuente</th>
                                    <th>CPC</th>
                                    <th>Indicador</th>
                                    <th>Meta</th>
                                    <th>BPIN</th>
                                    <th>Detalle sectorial</th>
                                    <th>Sectorial gasto</th>
                                    <th>Politica</th>
                                    <th>Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr tr v-for="(det,index) in arrayDetalles" :key="index" class="text-center">
                                    <td>{{(det.tipoPresupuesto == 1) ? "Funcionamiento" : (det.tipoPresupuesto == 2) ? "Inversión" : "Fun/inv"}}</td>
                                    <td>{{det.nameDependencia}}</td>
                                    <td>{{det.medioPago}}</td>
                                    <td>{{det.nameVigGasto}}</td>
                                    <td>{{det.cuenta}}</td>
                                    <td>{{det.codFuente}}</td>
                                    <td>{{det.cpc}}</td>
                                    <td>{{det.codIndicador}}</td>
                                    <td>{{det.codMeta}}</td>
                                    <td>{{det.bpin}}</td>
                                    <td>{{det.codSectorial}}</td>
                                    <td>{{det.codSectorialGasto}}</td>
                                    <td>{{det.codPoliticaPublica}}</td>
                                    <td class="text-right">{{viewFormatNumber(det.valor)}}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td class="text-right" colspan="13">Total:</td>
                                    <td class="text-right">{{viewFormatNumber(valorTotalDet)}}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="nav-content">
                        <div class="d-flex">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Nùmero del acuerdo</label>
                                <input type="text" v-model="objVigenciaFutura.numero">
                            </div>
                            <div class="form-control">
                                <label class="form-label m-0" for="">Objeto</label>
                                <input type="text" v-model="objVigenciaFutura.objeto">
                            </div>
                        </div>
                        <h5 class="titulos m-0">Detalle</h5>
                        <div class="d-flex">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Vigencia</label>
                                <input type="number" v-model="objVigenciaFutura.vigencia">
                            </div>
                            <div class="form-control">
                                <label class="form-label m-0" for="">Sector</label>
                                <input type="text" v-model="objVigenciaFutura.sector">
                            </div>
                            <div class="form-control">
                                <label class="form-label m-0" for="">Fuente</label>
                                <input type="text" v-model="objVigenciaFutura.fuente">
                            </div>
                        </div>
                        <div class="d-flex">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Proyecto</label>
                                <input type="text" v-model="objVigenciaFutura.proyecto">
                            </div>
                            <div class="form-control">
                                <label class="form-label m-0" for="">Valor</label>
                                <div class="d-flex">
                                    <input type="number" v-model="objVigenciaFutura.valor">
                                    <button type="button" class="btn btn-primary" @click="addVigencia()">Agregar</button>
                                </div>
                            </div>
                        </div>
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Vigencia</th>
                                    <th>Sector</th>
                                    <th>Fuente</th>
                                    <th>Proyecto</th>
                                    <th>Valor</th>
                                    <th>Opciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr tr v-for="(det,index) in objVigenciaFutura.detalle" :key="index" class="text-center">
                                    <td>{{det.vigencia}}</td>
                                    <td>{{det.sector}}</td>
                                    <td>{{det.fuente}}</td>
                                    <td>{{det.proyecto}}</td>
                                    <td class="text-right">{{viewFormatNumber(det.valor)}}</td>
                                    <td>
                                        <button type="button" class="btn btn-danger btn-sm m-0" @click="delVigencia(index)">Eliminar</button>
                                    </td>
                                </tr>
                            </tbody>
                            <!-- <tfoot>
                                <tr class="fw-bold">
                                    <td class="text-right" colspan="13">Total:</td>
                                    <td class="text-right">{{viewFormatNumber(valorTotalDet)}}</td>
                                </tr>
                            </tfoot> -->
                        </table>
                    </div>
                </div>
            </div>
        </article>
    </section>

    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="planeacion/solicitudCdp/js/cdp_functions.js?<?= date('d_m_Y_h_i_s'); ?>"></script>

    </div>
    </div>
</body>

</html>