<?php

header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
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
    <title>IDEAL 10 SAS - Presupuesto</title>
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
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>

    <main id="myapp" v-cloak>
        <div class="loading-container" v-show="isLoading">
            <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
        </div>
        <nav>
            <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
            	<div class="d-flex">
                <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('ccp-principal.php','',''); mypop.focus();">
                    <span>Nueva ventana</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
                    </svg>
                </button>
                <button type="button" @click="mypop=window.open('ccp-reportepac.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span class="group-hover:text-white">Duplicar pantalla</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
                    </svg>
                </button>
                <button type="button" @click="exportData(1)" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
                    <span>Exportar PDF</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!-- !Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. -->
                        <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z" />
                    </svg>
                </button>
                <button type="button" @click="exportData(2)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                    <span>Exportar Excel</span>
                    <svg class="fill-black group-hover:fill-white w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. -->
                        <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z" />
                    </svg>
                </button>
                <button type="button" @click="window.location.href='ccp-ejecucionpresupuestal'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                    <span>Atrás</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z" />
                    </svg>
                </button>
            </div>
            	<?php getTemplateLegacy('legacyMenuSearch'); ?>
            </div>
        </nav>
        <section class="bg-white">
            <div>
                <h2 class="titulos m-0">Reporte por fuente de recursos</h2>
                <div class="d-flex w-75">
                    <div class="form-control">
                        <label class="form-label">Fecha inicial:</label>
                        <input type="date" v-model="txtFechaInicial">
                    </div>
                    <div class="form-control">
                        <label class="form-label">Fecha final:</label>
                        <input type="date" v-model="txtFechaFinal">
                    </div>
                    <div class="form-control">
                        <label class="form-label">Vigencia de gasto:</label>
                        <select v-model="selectGasto" @change="getData">
                            <option value="1">1. Vigencia actual</option>
                            <option value="2">2. Reservas</option>
                            <option value="3">3. Cuentas por pagar</option>
                            <option value="4">4. Vigencias futuras - vigencia actual</option>
                            <option value="5">5. Vigencias futuras - reservas</option>
                            <option value="6">6. Vigencias futuras - cuentas por pagar</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="form-label">Fuentes: </label>
                        <button type="button" class="btn btn-white text-left" @click="isModal=true">Seleccionar fuentes</button>
                    </div>
                    <div class="form-control justify-between">
                        <label class="form-label"></label>
                        <button type="button" class="btn btn-primary" @click="generate()">Generar</button>
                    </div>
                </div>
                <div class="table-responsive" style="height:60vh">
                    <h2 class="title">Resumen de Recaudos y Pagos</h2>
                    <!-- Tabla de Recaudos -->
                    <h2 class="section-title">📊 Recaudos</h2>
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Fuente</th>
                                <th v-for="mes in mesesUnicos" :key="mes">{{ mes }}</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="fuente in sumatorias" :key="fuente.codigo">
                                <td>{{ fuente.nombre }} ({{ fuente.codigo }})</td>
                                <td v-for="mes in mesesUnicos" :key="mes">{{ (fuente.recaudos[mes] || 0).toLocaleString() }}</td>
                                <td>{{ fuente.sumaRecaudos.toLocaleString() }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- Tabla de Pagos -->
                    <h2 class="section-title">💰 Pagos</h2>
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Fuente</th>
                                <th v-for="mes in mesesUnicos" :key="mes">{{ mes }}</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="fuente in sumatorias" :key="fuente.codigo">
                                <td>{{ fuente.nombre }} ({{ fuente.codigo }})</td>
                                <td v-for="mes in mesesUnicos" :key="mes">{{ (fuente.pagos[mes] || 0).toLocaleString() }}</td>
                                <td>{{ fuente.sumaPagos.toLocaleString() }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- Tabla de Diferencias -->
                    <h2 class="section-title">🔴 Diferencias (Recaudo - Pago)</h2>
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Fuente</th>
                                <th v-for="mes in mesesUnicos" :key="mes">{{ mes }}</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="fuente in sumatorias" :key="fuente.codigo">
                                <td>{{ fuente.nombre }} ({{ fuente.codigo }})</td>
                                <td v-for="mes in mesesUnicos" :key="mes" :class="{'negative': fuente.diferencias[mes] < 0}">
                                    {{ (fuente.diferencias[mes] || 0).toLocaleString() }}
                                </td>
                                <td>{{ fuente.sumaDiferencias.toLocaleString() }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- <div v-for="(fuentes, mes) in arrDataIngresos" :key="mes" class="month-section">
                            <h3 class="month-title">📅 Mes: {{ mes }}</h3>
                        
                            <table class="data-table">
                                <thead>
                                <tr>
                                    <th>Fuente</th>
                                    <th>Recaudo</th>
                                    <th>Pago</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr v-for="(data, codigo) in fuentes" :key="codigo">
                                    <td>{{ data.nombre }} ({{ codigo }})</td>
                                    <td>{{ data.recaudo.toLocaleString() }}</td>
                                    <td>{{ data.pago.toLocaleString() }}</td>
                                </tr>
                                </tbody>
                            </table>
                        </div> -->

                    <!-- <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Fuente</th>
                                    <th>Enero</th>
                                    <th>Febrero</th>
                                    <th>Marzo</th>
                                    <th>Abril</th>
                                    <th>Mayo</th>
                                    <th>Junio</th>
                                    <th>Julio</th>
                                    <th>Agosto</th>
                                    <th>Septiembre</th>
                                    <th>Octubre</th>
                                    <th>Noviembre</th>
                                    <th>Diciembre</th>
                                    <th>Total</th>
                                </tr>
                                <tr class="text-center">
                                    <th class="bg-primary text-white">Ingresos</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(data,index) in arrData" :key="index">
                                    <td class="text-nowrap">{{data.vigencia}}</td>
                                    <td>{{data.codigo}}</td>
                                    <td>{{data.nombre}}</td>
                                    <td  class="text-right":class="data.inicial_estado == 0 ? 'bg-danger text-white' : ''">{{formatNumero(data.inicial_ingresos)}}</td>
                                    <td  class="text-right":class="data.inicial_estado == 0 ? 'bg-danger text-white' : ''">{{formatNumero(data.inicial_gastos)}}</td>
                                    <td  class="text-right":class="data.adiciones_estado == 0 ? 'bg-danger text-white' : ''">{{formatNumero(data.adiciones_ingresos)}}</td>
                                    <td  class="text-right":class="data.adiciones_estado == 0 ? 'bg-danger text-white' : ''">{{formatNumero(data.adiciones_gastos)}}</td>
                                    <td  class="text-right":class="data.reducciones_estado == 0 ? 'bg-danger text-white' : ''">{{formatNumero(data.reducciones_ingresos)}}</td>
                                    <td  class="text-right":class="data.reducciones_estado == 0 ? 'bg-danger text-white' : ''">{{formatNumero(data.reducciones_gastos)}}</td>
                                    <td  class="text-right":class="data.traslados_estado == 0 ? 'bg-danger text-white' : ''">{{formatNumero(data.traslados_credito)}}</td>
                                    <td  class="text-right":class="data.traslados_estado == 0 ? 'bg-danger text-white' : ''">{{formatNumero(data.traslados_contracredito)}}</td>
                                    <td  class="text-right":class="data.definitivo_estado == 0 ? 'bg-danger text-white' : ''">{{formatNumero(data.definitivo_ingresos)}}</td>
                                    <td  class="text-right":class="data.definitivo_estado == 0 ? 'bg-danger text-white' : ''">{{formatNumero(data.definitivo_gastos)}}</td>
                                    <td class="text-right">{{formatNumero(data.recaudo)}}</td>
                                    <td class="text-right">{{formatNumero(data.pago)}}</td>
                                    <td class="text-right" :class="data.diferencia_estado == 0 ? 'bg-danger text-white' : ''">{{formatNumero(data.diferencia)}}</td>
                                </tr>
                            </tbody>
                        </table> -->
                </div>
            </div>
        </section>
        <div v-show="isModal" class="modal">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Buscar fuentes</h5>
                        <button type="button" @click="isModal=false;" class="btn btn-close">
                            <div></div>
                            <div></div>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="d-flex flex-column">
                            <div class="form-control m-0 mb-3">
                                <input type="search" placeholder="Buscar" v-model="txtSearch" @keyup="search('modal')" id="labelInputName">
                            </div>
                            <div class="form-control m-0 mb-3">
                                <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultados}}</span></label>
                            </div>
                        </div>
                        <div class="overflow-auto max-vh-50 overflow-x-hidden ">
                            <table class="table table-hover fw-normal">
                                <thead>
                                    <tr>
                                        <th class="d-flex justify-center">
                                            <div class="d-flex align-items-center ">
                                                <label for="labelCheckAll" class="form-switch">
                                                    <input type="checkbox" id="labelCheckAll" v-model="isCheckAll" checked @change="changeAll()">
                                                    <span></span>
                                                </label>
                                            </div>
                                        </th>
                                        <th>Item</th>
                                        <th>Fuente</th>
                                        <th>Nombre</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(data,index) in arrFuentesCopy" :key="index">
                                        <td class="d-flex justify-center">
                                            <div class="d-flex align-items-center">
                                                <label :for="'labelCheckName'+index" class="form-switch">
                                                    <input type="checkbox" :id="'labelCheckName'+index" @change="changeStatus(data.codigo)" :checked="data.is_checked">
                                                    <span></span>
                                                </label>
                                            </div>
                                        </td>
                                        <td>{{index+1}}</td>
                                        <td>{{data.codigo}}</td>
                                        <td>{{data.nombre}}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
    <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="presupuesto_ccpet/reporte_pac/ccp-reportepac.js?<?= date('d_m_Y_h_i_s'); ?>"></script>
    </div>
    </div>
</body>

</html>