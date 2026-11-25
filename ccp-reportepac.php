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

                <div ref="tabla" class="nav-tabs p-1"  style="overflow-x: auto;" >
                    <div class="nav-item active" @click="showTab(1)">Tabla</div>
                    <div class="nav-item"  @click="showTab(2)">Graficas</div>
                    <div class="nav-item"  @click="showTab(3)">Graficas Predictivas</div>
                </div>

                <div ref="rTabsContent" class="nav-tabs-content">
                    <div class="nav-content active ">
                        <div class="workstation-display" ref="tablaDatos">

                            <div class="table-responsive" style="height:60vh">
                                <h2 class="title">Resumen de Recaudos y Pagos</h2>
                                <!-- Tabla de Recaudos -->
                                <h2 class="section-title"> Recaudos</h2>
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
                                <h2 class="section-title"> Pagos</h2>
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
                                <h2 class="section-title"> Diferencias (Recaudo - Pago)</h2>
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
                    </div>


                    <div class="nav-content graficas-scroll"> 
                        <div class="d-flex w-100 justify-center">
                            <div class="w-25 cursor-pointer cards" style="--card-color: #419278;">
                                <div class="d-flex align-items-center">
                                    <div class="me-2 p-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" height="25px" viewBox="0 0 512 512">
                                            <path fill="#419278" d="M512 80c0 18-14.3 34.6-38.4 48c-29.1 16.1-72.5 27.5-122.3 30.9c-3.7-1.8-7.4-3.5-11.3-5C300.6 137.4 248.2 128 192 128c-8.3 0-16.4 .2-24.5 .6l-1.1-.6C142.3 114.6 128 98 128 80c0-44.2 86-80 192-80S512 35.8 512 80zM160.7 161.1c10.2-.7 20.7-1.1 31.3-1.1c62.2 0 117.4 12.3 152.5 31.4C369.3 204.9 384 221.7 384 240c0 4-.7 7.9-2.1 11.7c-4.6 13.2-17 25.3-35 35.5c0 0 0 0 0 0c-.1 .1-.3 .1-.4 .2c0 0 0 0 0 0s0 0 0 0c-.3 .2-.6 .3-.9 .5c-35 19.4-90.8 32-153.6 32c-59.6 0-112.9-11.3-148.2-29.1c-1.9-.9-3.7-1.9-5.5-2.9C14.3 274.6 0 258 0 240c0-34.8 53.4-64.5 128-75.4c10.5-1.5 21.4-2.7 32.7-3.5zM416 240c0-21.9-10.6-39.9-24.1-53.4c28.3-4.4 54.2-11.4 76.2-20.5c16.3-6.8 31.5-15.2 43.9-25.5l0 35.4c0 19.3-16.5 37.1-43.8 50.9c-14.6 7.4-32.4 13.7-52.4 18.5c.1-1.8 .2-3.5 .2-5.3zm-32 96c0 18-14.3 34.6-38.4 48c-1.8 1-3.6 1.9-5.5 2.9C304.9 404.7 251.6 416 192 416c-62.8 0-118.6-12.6-153.6-32C14.3 370.6 0 354 0 336l0-35.4c12.5 10.3 27.6 18.7 43.9 25.5C83.4 342.6 135.8 352 192 352s108.6-9.4 148.1-25.9c7.8-3.2 15.3-6.9 22.4-10.9c6.1-3.4 11.8-7.2 17.2-11.2c1.5-1.1 2.9-2.3 4.3-3.4l0 3.4 0 5.7 0 26.3zm32 0l0-32 0-25.9c19-4.2 36.5-9.5 52.1-16c16.3-6.8 31.5-15.2 43.9-25.5l0 35.4c0 10.5-5 21-14.9 30.9c-16.3 16.3-45 29.7-81.3 38.4c.1-1.7 .2-3.5 .2-5.3zM192 448c56.2 0 108.6-9.4 148.1-25.9c16.3-6.8 31.5-15.2 43.9-25.5l0 35.4c0 44.2-86 80-192 80S0 476.2 0 432l0-35.4c12.5 10.3 27.6 18.7 43.9 25.5C83.4 438.6 135.8 448 192 448z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h2 class="fs-3 fw-bold m-0">Total Recaudado </h2>
                                        <h1 class="fs-3">{{formatNumero(totalRecaudo)}}</h1>
                                        <p>Ingresos recaudados en el período.</p>
                                    </div>
                                </div>   
                            </div>

                            <div class="w-25 cursor-pointer cards " style="--card-color: #A24401;">
                                <div class="d-flex align-items-center">
                                    <div class="me-2 p-2">
                                        <svg xmlns="http://www.w3.org/2000/svg"  height="35px" viewBox="0 0 640 640">
                                            <path fill="#A24401" d="M128 128C128 92.7 156.7 64 192 64L341.5 64C358.5 64 374.8 70.7 386.8 82.7L493.3 189.3C505.3 201.3 512 217.6 512 234.6L512 512C512 547.3 483.3 576 448 576L192 576C156.7 576 128 547.3 128 512L128 128zM336 122.5L336 216C336 229.3 346.7 240 360 240L453.5 240L336 122.5zM192 152C192 165.3 202.7 176 216 176L264 176C277.3 176 288 165.3 288 152C288 138.7 277.3 128 264 128L216 128C202.7 128 192 138.7 192 152zM192 248C192 261.3 202.7 272 216 272L264 272C277.3 272 288 261.3 288 248C288 234.7 277.3 224 264 224L216 224C202.7 224 192 234.7 192 248zM304 324L304 328C275.2 328.3 252 351.7 252 380.5C252 406.2 270.5 428.1 295.9 432.3L337.6 439.3C343.6 440.3 348 445.5 348 451.6C348 458.5 342.4 464.1 335.5 464.1L280 464C269 464 260 473 260 484C260 495 269 504 280 504L304 504L304 508C304 519 313 528 324 528C335 528 344 519 344 508L344 503.3C369 499.2 388 477.6 388 451.5C388 425.8 369.5 403.9 344.1 399.7L302.4 392.7C296.4 391.7 292 386.5 292 380.4C292 373.5 297.6 367.9 304.5 367.9L352 367.9C363 367.9 372 358.9 372 347.9C372 336.9 363 327.9 352 327.9L344 327.9L344 323.9C344 312.9 335 303.9 324 303.9C313 303.9 304 312.9 304 323.9z"/>
                                        </svg>

                                    </div>
                                    <div>
                                        <h2 class="fs-3 fw-bold m-0">Total Pagado</h2>
                                        <h1 class="fs-3">{{formatNumero(totalPagos)}}</h1>
                                        <p>Gastos pagado en el periodo.</p>
                                    </div>
                                </div>   
                            </div>

                            <div class="w-12 cursor-pointer cards " style="--card-color: #4f345ea1;">
                                <div class="d-flex align-items-center">
                                    <div class="me-2 p-1">
                                        <svg xmlns="http://www.w3.org/2000/svg" height="35px" viewBox="0 0 640 640">
                                            <path fill="#4f345ea1" d="M264.5 64C251.2 64 240.5 74.7 240.5 88C240.5 101.3 251.2 112 264.5 112L296.5 112L296.5 137.3C188.5 149.2 104.5 240.8 104.5 352C104.5 471.3 201.2 568 320.5 568C439.8 568 536.5 471.3 536.5 352C536.5 312.2 525.7 274.9 506.9 242.8L535.1 214.6C547.6 202.1 547.6 181.8 535.1 169.3C522.6 156.8 502.3 156.8 489.8 169.3L466.4 192.7C433.5 162.5 391.2 142.4 344.4 137.2L344.4 111.9L376.4 111.9C389.7 111.9 400.4 101.2 400.4 87.9C400.4 74.6 389.7 63.9 376.4 63.9L264.4 63.9zM344.5 248L344.5 352C344.5 365.3 333.8 376 320.5 376C307.2 376 296.5 365.3 296.5 352L296.5 248C296.5 234.7 307.2 224 320.5 224C333.8 224 344.5 234.7 344.5 248z"/>
                                    </svg>
                                    </div>
                                    <div>
                                        <h2 class="fs-3 fw-bold m-0">Tiempo de Respuesta</h2>
                                        <h1 class="fs-3">{{tiempoRespuesta}} s </h1>
                                    </div>
                                </div>   
                            </div>

                        </div>

                        <div class="w-100 justify-center m-4">
                            <h2 style="text-align: center;">Comparación Acumulada Recaudo vs Pagos</h2>
                            <div class="d-flex w-100 justify-center">
                                <div class="w-100 h-100">
                                    <div class="w-100">
                                        <line-chart2 :datos-mensuales="arrTotalMensuales"></line-chart2>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                    </div>
                    
                    <div class="nav-content" >

                         <div class="w-100 justify-center m-4">
                            <h2 style="text-align: center;">Proyección de Brecha Fiscal</h2>
                            <p style="text-align: center;">Predicción mensual de los meses de la vigencia 2026 donde los gastos proyectados superarán a los ingresos previstos.</p>
                            <div class="d-flex w-100 justify-center">
                                <div class="w-100 h-100">
                                    <div class="w-100">
                                        <line-chart3 :datos-mensuales="arrDatosPredictivos"></line-chart3>
                                    </div>
                                </div>
                            </div>
                        </div>
                                    
                    </div>
                        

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
    <script src="node_modules/vue3/dist/vue.global.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="presupuesto_ccpet/reporte_pac/ccp-reportepac.js?<?= date('d_m_Y_h_i_s'); ?>"></script>
    </div>
    </div>
</body>

<script src="node_modules/chart.js/dist/Chart.min.js"></script>
<script src="node_modules/chartjs-plugin-datalabels/dist/chartjs-plugin-datalabels.min.js"></script>
</html>