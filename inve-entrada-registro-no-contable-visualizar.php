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
cargarcodigopag($_GET['codpag'], $_SESSION["nivel"]);
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "inve-menu-registro-no-contable.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang=es>

<head>
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>:: IDEAL 10</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
    <script src="sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
    <style>
        [v-cloak] {
            display: none;
        }
    </style>
</head>

<body>
    <header>
        <table>
            <tr>
                <script>
                    barra_imagenes("inve");
                </script><?php cuadro_titulos(); ?>
            </tr>
        </table>
    </header>

    <section id="myapp" v-cloak>
        <!-- variables -->
        <input type="hidden" value="3" ref="pageType">

        <!-- loading -->
        <div class="loading-container" v-show="isLoading">
            <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
        </div>

        <nav>
            <table>
                <tr><?php menu_desplegable("inve"); ?></tr>
            </table>
            <div class="bg-white group-btn p-1" id="newNavStyle">
                <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="location.href='inve-entrada-registro-no-contable-crear  '">
                    <span>Nuevo</span>
                    <svg viewBox="0 -960 960 960">
                        <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z" />
                    </svg>
                </button>
                <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="location.href='inve-entrada-registro-no-contable-buscar'">
                    <span>Buscar</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960">
                        <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z" />
                    </svg>
                </button>
                <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('inve-principal','',''); mypop.focus();">
                    <span>Nueva ventana</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960">
                        <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
                    </svg>
                </button>
                <button type="button" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center" @click="pdf()">
                    <span>Exportar PDF</span>
                    <svg viewBox="0 0 512 512">
                        <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z" />
                    </svg>
                </button>
                <button type="button" class="btn btn-success d-flex justify-between align-items-center" @click="window.location.href='inve-menu-registro-no-contable'">
                    <span>Atrás</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z" />
                    </svg>
                </button>
            </div>
        </nav>
        <article class="bg-white">
            <div>
                <div>
                    <h2 class="titulos m-0">Visualizar - Entrada registro no contable</h2>

                    <div class="d-flex">
                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Consecutivo:</label>
                            <div class="d-flex">
                                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                                <input type="text" style="text-align:center;" :value="arrViewCab.consecutivo" @change="nextItem()" readonly>
                                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
                            </div>
                        </div>

                        <div class="form-control w-15">
                            <label class="form-label m-0" for="">Fecha</label>
                            <input type="date" class="text-center" :value="arrViewCab.fecha" disabled>
                        </div>

                        <div class="form-control w-15">
                            <label class="form-label m-0" for="">Vigencia</label>
                            <input type="text" class="text-center" :value="arrViewCab.vig_rp" disabled>
                        </div>

                        <div class="form-control">
                            <label class="form-label m-0" for="">Observaciones</label>
                            <input type="text" :value="arrViewCab.observaciones" disabled>
                        </div>

                        <div class="form-control w-15">
                            <label class="form-label m-0" for="">Estado:</label>
                            <div class="text-center">
                                <span :class="arrViewCab.estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                                    {{ arrViewCab.estado == 'S' ? "Activo" : "Anulado" }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <h2 class="titulos m-0">Información registro presupuestal</h2>

                    <div class="d-flex">
                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Registro presupuestal</label>
                            <input type="text" class="text-center" :value="arrViewCab.rp" disabled>
                        </div>

                        <div class="form-control">
                            <label class="form-label m-0" for="">Objeto</label>
                            <input type="text" :value="arrViewCab.objeto" disabled>
                        </div>

                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Valor RP</label>
                            <input type="text" class="text-right" :value="viewFormatNumber(arrViewCab.valor_total)" disabled>
                        </div>

                        <div class="form-control justify-between text-center w-15">
                            <label class="form-label m-0" for=""></label>
                            <button type="button" @click="viewContrato()" class="btn btn-primary">Ver contrato</button>
                        </div>
                    </div>

                    <h2 class="titulos m-0">Detalle articulos</h2>
                </div>
            </div>

            <div class="table-responsive overflow-auto" style="height:33vh">
                <table class="table table-hover fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Unidad</th>
                            <th>Marca</th>
                            <th>Referencia</th>
                            <th>Serie</th>
                            <th>Bodega</th>
                            <th>Valor unitario</th>
                            <th>Cantidad</th>
                            <th>Valor subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item, index) in arrViewDet" :key="index">
                            <td class="text-center">{{ item.cod_articulo }}</td>
                            <td>{{ item.nombre_articulo }}</td>
                            <td class="text-center">{{ item.unidad }}</td>
                            <td>{{ item.marca }}</td>
                            <td>{{ item.modelo }}</td>
                            <td>{{ item.serie }}</td>
                            <td class="text-center">{{ item.nombre_bodega }}</td>
                            <td class="text-right">{{ viewFormatNumber(item.valor_unitario) }}</td>
                            <td class="text-center">{{ item.cantidad_entrada }}</td>
                            <td class="text-right">{{ viewFormatNumber(item.valor_total) }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="bg-secondary fw-bold text-right">
                            <td colspan="9">Total</td>
                            <td>{{viewFormatNumber(arrViewCab.valor_total)}}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </article>

    </section>

    <script src="Librerias/vue/vue.min.js"></script>
    <script src="Librerias/vue/axios.min.js"></script>
    <script type="module" src="almacen/js/functions_entrada_no_contable.js?<?= date('d_m_Y_h_i_s'); ?>"></script>

</body>

</html>