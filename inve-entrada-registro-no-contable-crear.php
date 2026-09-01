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
if (!checkPermisoLegacy("w", "inve-menu-registro-no-contable.php")) {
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
        <input type="hidden" value="1" ref="pageType">

        <!-- loading -->
        <div class="loading-container" v-show="isLoading">
            <p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
        </div>

        <nav>
            <table>
                <tr><?php menu_desplegable("inve"); ?></tr>
            </table>
            <div class="bg-white group-btn p-1" id="newNavStyle">
                <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="save()">
                    <span>Guardar</span>
                    <svg viewBox="0 -960 960 960">
                        <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z" />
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
                    <h2 class="titulos m-0">Crear - Entrada registro no contable</h2>

                    <div class="d-flex">
                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Fecha<span class="text-danger fw-bolder">*</span></label>
                            <input type="date" class="text-center" v-model="fecha">
                        </div>

                        <div class="form-control w-15">
                            <label class="form-label m-0" for="">Vigencia<span class="text-danger fw-bolder">*</span></label>
                            <select v-model="selectVigencia" @change="getRpsByVigencia">
                                <option disabled selected>Seleccione</option>
                                <option v-for="(vig, index) in arrVigencias" :key="index" :value="vig">{{ vig }}</option>
                            </select>
                        </div>

                        <div class="form-control">
                            <label class="form-label m-0" for="">Observaciones<span class="text-danger fw-bolder">*</span></label>
                            <input type="text" v-model="txtObservaciones">
                        </div>
                    </div>

                    <h2 class="titulos m-0">Información registro presupuestal</h2>

                    <div class="d-flex">
                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Registro presupuestal<span class="text-danger fw-bolder">*</span></label>
                            <input type="text" class="colordobleclik" v-model="intRp" @dblclick="modalRps=true;" readonly>
                        </div>

                        <div class="form-control">
                            <label class="form-label m-0" for="">Objeto<span class="text-danger fw-bolder">*</span></label>
                            <input type="text" v-model="textObjetoRp" disabled>
                        </div>

                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Valor RP</label>
                            <input type="text" class="text-right" v-model="viewFormatNumber(floatValorRp)" disabled>
                        </div>

                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Saldo</label>
                            <input type="text" class="text-right" v-model="viewFormatNumber(floatSaldoRp)" disabled>
                        </div>

                        <div class="form-control justify-between text-center w-15">
                            <label class="form-label m-0" for=""></label>
                            <button type="button" @click="viewContrato()" class="btn btn-primary">Ver contrato</button>
                        </div>
                    </div>

                    <h2 class="titulos m-0">Detalle articulos</h2>

                    <div class="d-flex">
                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Cod articulo<span class="text-danger fw-bolder">*</span></label>
                            <input type="text" class="colordobleclik" v-model="intCodArticulo" @dblclick="modalArticulos=true;" readonly>
                        </div>

                        <div class="form-control">
                            <label class="form-label m-0" for="">Nombre articulo</label>
                            <input type="text" v-model="txtNombreArticulo" disabled>
                        </div>

                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Unidad</label>
                            <input type="text" v-model="txtUnidad" disabled>
                        </div>
                    </div>

                    <div class="d-flex">
                        <div class="form-control">
                            <label class="form-label m-0" for="">Marca</label>
                            <input type="text" v-model="txtMarca" maxlength="200">
                        </div>

                        <div class="form-control">
                            <label class="form-label m-0" for="">Referencia</label>
                            <input type="text" v-model="txtModelo" maxlength="200">
                        </div>

                        <div class="form-control">
                            <label class="form-label m-0" for="">Serie</label>
                            <input type="text" v-model="txtSerie" maxlength="200">
                        </div>
                    </div>

                    <div class="d-flex">
                        <div class="form-control">
                            <label class="form-label m-0" for="">Bodega<span class="text-danger fw-bolder">*</span></label>
                            <select v-model="selectBodega">
                                <option value="">Selecione</option>
                                <option v-for="bodega in arrBodegas" :value="bodega">{{ bodega.nombre }}</option>
                            </select>
                        </div>

                        <div class="form-control">
                            <label class="form-label m-0" for="">Valor unitario<span class="text-danger fw-bolder">*</span></label>
                            <div class="form-number number-primary">
                                <span></span>
                                <input type="text" class="text-right" v-model="txtValorUnitarioFormat" @input="formatInputNumber('txtValorUnitarioFormat', 'txtValorUnitario')" @change="calcularSubTotal()">
                            </div>
                        </div>

                        <div class="form-control w-50">
                            <label class="form-label m-0" for="">Cantidad<span class="text-danger fw-bolder">*</span></label>
                            <input type="number" class="text-center" v-model="intCantidad" min="0" @change="calcularSubTotal()">
                        </div>

                        <div class="form-control">
                            <label class="form-label m-0" for="">Valor subtotal<span class="text-danger fw-bolder">*</span></label>
                            <input type="text" class="text-right" v-model="viewFormatNumber(floatValorSubTotal)" readonly>
                        </div>

                        <div class="form-control justify-between text-center w-50">
                            <label class="form-label m-0" for=""></label>
                            <button type="button" @click="addDetalle()" class="btn btn-primary">Agregar articulo</button>
                        </div>
                    </div>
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
                            <th>Opción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item, index) in arrDetalle" :key="index">
                            <td class="text-center">{{ item.codigo }}</td>
                            <td>{{ item.nombre }}</td>
                            <td class="text-center">{{ item.unidad }}</td>
                            <td>
                                <div class="form-control">
                                    <input type="text" v-model="item.marca">
                                </div>
                            </td>
                            <td>
                                <div class="form-control">
                                    <input type="text" v-model="item.modelo">
                                </div>
                            </td>
                            <td>
                                <div class="form-control">
                                    <input type="text" v-model="item.serie">
                                </div>
                            </td>
                            <td class="text-center">{{ item.nombreBodega }}</td>
                            <td class="text-right">
                                <div class="form-control">
                                    <input type="text"
                                        class="text-right"
                                        v-model="item.valorUnitarioFormat"
                                        @input="formatInputNumberItem(item, 'valorUnitarioFormat', 'valorUnitario'); updateItemFromDetail(item)">
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="form-control">
                                    <input type="number"
                                        class="text-center"
                                        v-model.number="item.cantidad"
                                        min="0"
                                        @input="updateItemFromDetail(item)">
                                </div>
                            </td>
                            <td class="text-right">{{ viewFormatNumber(item.valorSubTotal) }}</td>
                            <td>
                                <div class="d-flex justify-center">
                                    <button type="button" @click="delItem(index)" class="btn btn-danger">x</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="bg-secondary fw-bold text-right">
                            <td colspan="9">Total</td>
                            <td>{{viewFormatNumber(floatTotalDet)}}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </article>

        <!-- Modales -->
        <div v-show="modalRps" class="modal">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Listado de registros presupuestales</h5>
                        <button type="button" @click="modalRps=false;" class="btn btn-close">
                            <div></div>
                            <div></div>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="d-flex flex-column">
                            <div class="form-control m-0 mb-3">
                                <input type="search" v-model="txtSearchRp" @keyup="arrFilter('Rp')" placeholder="Busca por RP o Objeto">
                            </div>
                        </div>
                        <div class="overflow-auto max-vh-50 overflow-x-hidden">
                            <table class="table table-hover fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th>RP</th>
                                        <th>Objeto</th>
                                        <th>Valor</th>
                                        <th>Saldo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-show="arrRps.length == 0">
                                        <td colspan="4">
                                            <div style="text-align: center; font-size:large" class="h4 text-center">
                                                Registros presupuestales no encontrados
                                            </div>
                                        </td>
                                    </tr>

                                    <tr v-for="(data,index) in arrRps" :key="index" @click="fillDataFromModal('Rp', data)">
                                        <td class="text-center">{{ data.idrp }}</td>
                                        <td>{{ data.objeto }}</td>
                                        <td class="text-right">{{ viewFormatNumber(data.valor) }}</td>
                                        <td class="text-right">{{ viewFormatNumber(data.saldo) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-show="modalArticulos" class="modal">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Articulos</h5>
                        <button type="button" @click="modalArticulos=false;" class="btn btn-close">
                            <div></div>
                            <div></div>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="d-flex">
                            <div class="form-control justify-between">
                                <label class="form-label m-0" for=""></label>
                                <input type="search" v-model="txtSearchArticulo" placeholder="Busca por código o nombre" @keyup.enter="getDataArticulos()">
                            </div>

                            <div class="form-control w-25">
                                <label class="form-label m-0" for="">Por página:</label>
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

                            <div class="form-control justify-between text-center w-25">
                                <label class="form-label m-0" for=""></label>
                                <button type="button" @click="getDataArticulos()" class="btn btn-primary">Buscar</button>
                            </div>
                        </div>
                        <div class="overflow-auto max-vh-50 overflow-x-hidden">
                            <table class="table table-hover fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th>Código</th>
                                        <th>Nombre</th>
                                        <th>Unidad</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-show="arrArticulos.length == 0">
                                        <td colspan="3">
                                            <div style="text-align: center; font-size:large" class="h4 text-center">
                                                Articulo no encontrados
                                            </div>
                                        </td>
                                    </tr>

                                    <tr v-for="(data,index) in arrArticulos" :key="index" @click="fillDataFromModal('Articulo', data)">
                                        <td class="text-center w-15">{{ data.cod_articulo }}</td>
                                        <td>{{ data.nombre }}</td>
                                        <td class="text-center w-15">{{ data.unidad }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div v-if="arrArticulos.length > 0" class="list-pagination-container">
                            <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                            <ul class="list-pagination">
                                <li v-show="paginaActual > 1" @click="getDataArticulos(paginaActual = 1)">
                                    << </li>
                                <li v-show="paginaActual > 1" @click="getDataArticulos(--paginaActual)">
                                    << /li>
                                <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDataArticulos(pagina)" :key="index">{{pagina}}</li>
                                <li v-show="paginaActual < intTotalPaginas" @click="getDataArticulos(++paginaActual)">></li>
                                <li v-show="paginaActual < intTotalPaginas" @click="getDataArticulos(paginaActual = intTotalPaginas)">>></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </section>

    <script src="Librerias/vue/vue.min.js"></script>
    <script src="Librerias/vue/axios.min.js"></script>
    <script type="module" src="almacen/js/functions_entrada_no_contable.js?<?= date('d_m_Y_h_i_s'); ?>"></script>

</body>

</html>