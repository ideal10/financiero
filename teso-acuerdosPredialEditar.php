<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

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
    <title>IDEAL 10 - Tesoreria</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script src="sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
    <script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

    <form name="form2" method="post" action="">
        <section id="myapp" v-cloak>
            <div class="loading-container" v-show="isLoading">
                <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <nav>
                <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
                	<div class="d-flex">
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="window.location.href='teso-acuerdosPredialCrear'">
                        <span>Nuevo</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z" />
                        </svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="window.location.href='teso-acuerdosPredialBuscar'">
                        <span>Buscar</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z" />
                        </svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('teso-principal.php','',''); mypop.focus();">
                        <span>Nueva ventana</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
                        </svg>
                    </button>
                    <button type="button" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center" @click="printPDF()">
                        <span>Exportar PDF</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!-- !Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. -->
                            <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z" />
                        </svg>
                    </button>
                    <button type="button" class="btn btn-success d-flex justify-between align-items-center" @click="window.location.href='teso-acuerdosPredialBuscar'">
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
                <!--TABS-->
                <div ref="rTabs" class="nav-tabs bg-white p-1">
                    <div class="nav-item active" @click="showTab(1)">Acuerdo predial</div>
                    <div class="nav-item exclude" @click="isModal=true">Ver cuotas</div>
                </div>
                <!--CONTENIDO TABS-->
                <div ref="rTabsContent" class="nav-tabs-content bg-white">
                    <div class="nav-content active">
                        <div v-show="objData.codigo_catastro">
                            <h2 class="titulos m-0">Información acuerdo</h2>
                            <div class="d-flex w-75">
                                <div class="form-control">
                                    <label class="form-label m-0 fw-bold" for="">No. Acuerdo:</label>
                                    <div class="d-flex">
                                        <button type="button" class="btn btn-primary" @click="editItem('prev')"><</button>
                                        <input type="text" style="text-align:center;" v-model="txtConsecutivo" @change="editItem()">
                                        <button type="button" class="btn btn-primary" @click="editItem('next')">></button>
                                    </div>
                                </div>
                                <div class="form-control">
                                    <label class="form-label fw-bold">Fecha de acuerdo:</label>
                                    <p class="m-0">{{objData.codigo_catastro ? objCab.fecha :""}}</p>
                                </div>
                                <div class="form-control">
                                    <label class="form-label fw-bold">Total cuotas:</label>
                                    <p class="m-0">{{objData.codigo_catastro ? objCab.cuotas :""}}</p>
                                </div>
                                <div class="form-control">
                                    <label class="form-label fw-bold">Total acuerdo:</label>
                                    <p class="m-0">{{objData.codigo_catastro ? formatNumero(objCab.valor_pago) :""}}</p>
                                </div>
                                <div class="form-control">
                                    <label class="form-label fw-bold">Estado:</label>
                                    <span :class="[objCab.estado =='S' ? 'badge-success' : 'badge-danger']" class="badge w-25">{{ objCab.estado == "S" ? "Activo" : "Anulado"}}</span>
                                </div>
                            </div>
                            <h2 class="titulos m-0">Información predial</h2>
                            <div>
                                <div class="d-flex">
                                    <div class="form-control">
                                        <label class="form-label fw-bold">Código catastral:</label>
                                        <p class="m-0">{{objData.codigo_catastro ? objData.codigo_catastro : ""}}</p>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label fw-bold">Nro Documento:</label>
                                        <p class="m-0">{{objData.codigo_catastro ? objData.documento :""}}</p>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label fw-bold">Nombre propietario:</label>
                                        <p class="m-0">{{objData.codigo_catastro ? objData.nombre_propietario :""}}</p>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label fw-bold">Área del terreno:</label>
                                        <p class="m-0">{{objData.codigo_catastro ? objData.hectareas+" ha "+objData.metros_cuadrados+" m²" : ""}}</p>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label fw-bold">Área construida:</label>
                                        <p class="m-0">{{objData.codigo_catastro ? objData.area_construida+" m²" : ""}}</p>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label fw-bold">Dirección:</label>
                                        <p class="m-0">{{objData.codigo_catastro ? objData.direccion : ""}}</p>
                                    </div>
                                </div>
                                <div class="d-flex">
                                    <div class="form-control">
                                        <label class="form-label fw-bold">Total:</label>
                                        <p class="m-0">{{objData.codigo_catastro ? objData.total :""}}</p>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label fw-bold">Orden:</label>
                                        <p class="m-0">{{objData.codigo_catastro ? objData.orden : ""}}</p>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label fw-bold">Vigencia:</label>
                                        <p class="m-0">{{objData.codigo_catastro ? arrVigencias[0].vigencia : ""}}</p>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label fw-bold">Avaluo vigente:</label>
                                        <p class="m-0">{{objData.codigo_catastro ? formatNumero(arrVigencias[0].valor_avaluo) : ""}}</p>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label fw-bold">Tipo predio:</label>
                                        <p class="m-0">{{objData.codigo_catastro ? objData.predio_tipo+" ( Codigo: "+objData.predio_tipo_codigo+")" : ""}}</p>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label fw-bold">Destino económico:</label>
                                        <p class="m-0">{{objData.codigo_catastro ? objData.destino_economico+" ( Codigo: "+objData.codigo_destino_economico+")" : ""}}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div v-show="objData.codigo_catastro">
                            <h2 class="titulos m-0">Periodos liquidados: </h2>
                            <div class="table-responsive">
                                <table class="table fw-normal">
                                    <thead>
                                        <tr>
                                            <th>Vigencia</th>
                                            <th>Avaluo</th>
                                            <th>Tasa x mil</th>
                                            <th>Valor predial</th>
                                            <th>Descuento incentivo</th>
                                            <th>Recaudo predial</th>
                                            <th>Intereses predial</th>
                                            <th>Descuento intereses predial</th>
                                            <th>Bomberil</th>
                                            <th>Intereses bomberil</th>
                                            <th>Ambiental</th>
                                            <th>Intereses ambiental</th>
                                            <th>Alumbrado</th>
                                            <th>Liquidación</th>
                                            <th>Dias de mora</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(data,index) in arrVigencias" :key="index">
                                            <td>{{data.vigencia}}</td>
                                            <td>{{formatNumero(data.valor_avaluo)}}</td>
                                            <td>{{data.tasa_por_mil}}</td>
                                            <td>{{formatNumero(data.predial+data.predial_descuento)}}</td>
                                            <td>{{formatNumero(data.predial_descuento)}}</td>
                                            <td>{{formatNumero(data.predial)}}</td>
                                            <td>{{formatNumero(data.predial_intereses)}}</td>
                                            <td>{{formatNumero(data.predial_descuento_intereses)}}</td>
                                            <td>{{formatNumero(data.bomberil)}}</td>
                                            <td>{{formatNumero(data.bomberil_intereses)}}</td>
                                            <td>{{formatNumero(data.ambiental)}}</td>
                                            <td>{{formatNumero(data.ambiental_intereses)}}</td>
                                            <td>{{formatNumero(data.alumbrado)}}</td>
                                            <td>{{formatNumero(data.total_liquidacion)}}</td>
                                            <td>{{data.dias_mora}}</td>
                                        </tr>
                                        <tr class="bg-white fw-bold">
                                            <td>Totales</td>
                                            <td>{{formatNumero(objTotales.total_avaluo)}}</td>
                                            <td></td>
                                            <td>{{formatNumero(objTotales.total_predial)}}</td>
                                            <td>{{formatNumero(objTotales.total_incentivo)}}</td>
                                            <td>{{formatNumero(objTotales.total_recaudo)}}</td>
                                            <td>{{formatNumero(objTotales.total_predial_intereses)}}</td>
                                            <td>{{formatNumero(objTotales.total_predial_descuento_intereses)}}</td>
                                            <td>{{formatNumero(objTotales.total_bomberil)}}</td>
                                            <td>{{formatNumero(objTotales.total_intereses_bomberil)}}</td>
                                            <td>{{formatNumero(objTotales.total_ambiental)}}</td>
                                            <td>{{formatNumero(objTotales.total_intereses_ambiental)}}</td>
                                            <td>{{formatNumero(objTotales.total_alumbrado)}}</td>
                                            <td>{{formatNumero(objTotales.total_liquidacion)}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- MODALES -->
                <div v-show="isModal" class="modal">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Cuotas</h5>
                                <button type="button" @click="isModal=false;" class="btn btn-close">
                                    <div></div>
                                    <div></div>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="d-flex">
                                    <div class="form-control">
                                        <label class="form-label">Total a pagar:</label>
                                        <p class="m-0 fw-bold">{{formatNumero(objTotales.total_liquidacion)}}</p>
                                    </div>
                                </div>
                                <div class="overflow-auto max-vh-50 overflow-x-hidden ">
                                    <table class="table fw-normal p-2">
                                        <thead>
                                            <tr>
                                                <th class="text-center">Cuota</th>
                                                <th>Fecha</th>
                                                <th>Valor</th>
                                                <th class="w-25">PDF</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrCuotas" :key="index">
                                                <td class="text-center">{{ data.cuota}}</td>
                                                <td class="text-center">{{ data.fecha }}</td>
                                                <td class="text-center">{{ formatNumero(data.valor_pago)}}</td>
                                                <td>
                                                    <div class="d-flex justify-center">
                                                        <button type="button" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center" @click="generaPdfCuota(data.cuota)">
                                                            <span>Exportar PDF</span>
                                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!-- !Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. -->
                                                                <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z" />
                                                            </svg>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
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
    <script type="module" src="tesoreria/predial_acuerdos/editar/teso-acuerdosPredialEditar.js?<?= date('d_m_Y_h_i_s'); ?>"></script>

    </div>
    </div>
</body>

</html>