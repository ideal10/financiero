<?php

    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require 'comun.inc';
	require 'funciones.inc';
	session_start();
    if(empty($_SESSION)){
        header("location: index.php");
    }
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang=es>
	<head>
        <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        <style>
            [v-cloak]{
                display : none;
            }
        </style>
	</head>
	<body>
		<header>
			<table>
				<tr>
                    <script>barra_imagenes("inve");</script><?php cuadro_titulos();?>
                </tr>
			</table>
		</header>

        <section id="myapp" v-cloak>
            <!-- variables -->
            <input type="hidden" value = "1" ref="pageType">

            <!-- loading -->
            <div class="loading-container" v-show="isLoading" >
                <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
            </div>

            <nav>
                <table>
                    <tr><?php menu_desplegable("inve");?></tr>
                </table>
                <div class="bg-white group-btn p-1" id="newNavStyle">
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="save()">
                        <span>Guardar</span>
                        <svg viewBox="0 -960 960 960" ><path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"/></svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="location.href='inve-salida-registro-no-contable-buscar'">
                        <span>Buscar</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960" ><path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"/></svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('inve-principal','',''); mypop.focus();">
                        <span>Nueva ventana</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960" ><path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"/></svg>
                    </button>
                    <button type="button" class="btn btn-success d-flex justify-between align-items-center" @click="window.location.href='inve-menu-registro-no-contable'">
                        <span>Atrás</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"/></svg>
                    </button>
                </div>
            </nav>
            <article class="bg-white">
                <div>
                    <h2 class="titulos m-0">Crear - Salida registro no contable</h2>
                    
                    <div class="d-flex">
                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Fecha<span class="text-danger fw-bolder">*</span></label>
                            <input type="date" class="text-center" v-model="txtfecha">
                        </div>

                        <div class="form-control">
                            <label class="form-label m-0" for="">Observaciones<span class="text-danger fw-bolder">*</span></label>
                            <input type="text" v-model="txtObservaciones">
                        </div>

                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Tercero destinatario</label>
                            <input type="text" class="colordobleclik" v-model="txtTerceroDestinatario" @dblclick="isModalTerceros=true;" readonly>
                        </div>
                    </div>

                    <h2 class="titulos m-0">Detalle articulos</h2>         
                    
                    <div class="d-flex">
                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Bodega<span class="text-danger fw-bolder">*</span></label>
                            <select v-model="selectBodega" @change="getDataArticulos()">
                                <option value="">Selecione</option>
                                <option v-for="bod in bodegas" :value="bod">{{ bod.nombre }}</option>
                            </select>
                        </div>

                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Cod articulo<span class="text-danger fw-bolder">*</span></label>
                            <input type="text" class="colordobleclik" v-model="intCodArticulo" @dblclick="modalArticulos=true;" readonly>
                        </div>

                        <div class="form-control">
                            <label class="form-label m-0" for="">Nombre articulo</label>
                            <input type="text" v-model="txtNameArticulo" disabled>
                        </div>

                        <div class="form-control w-25">
                            <label class="form-label m-0" for="">Unidad</label>
                            <input type="text" class="text-center" v-model="txtUnidad" disabled>
                        </div>
                    </div>

                    <div class="d-flex">
                        <div class="form-control">
                            <label class="form-label m-0" for="">Cantidad en bodega</label>
                            <input type="text" class="text-center" v-model="intCantidadBodega" disabled>
                        </div>

                        <div class="form-control">
                            <label class="form-label m-0" for="">Cantidad salida</label>
                            <input type="number" class="text-center" v-model="intCantidadSalida" @change="calcularValorTotal()">
                        </div>

                        <div class="form-control">
                            <label class="form-label m-0" for="">Valor unitario</label>
                            <input type="text" class="text-right" v-model="viewFormatNumber(floatValorUnitario)" disabled>
                        </div>

                        <div class="form-control">
                            <label class="form-label m-0" for="">Valor total</label>
                            <input type="text" class="text-right" v-model="viewFormatNumber(floatValorTotal)" disabled>
                        </div>

                        <div class="form-control justify-between text-center w-50">
                            <label class="form-label m-0" for=""></label>
                            <button type="button" @click="addDet()" class="btn btn-primary">Agregar articulo</button>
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
                                <th>Bodega</th>
                                <th>Valor unitario</th>
                                <th>Cantidad salida</th>
                                <th>Cantidad disponible</th>
                                <th>Valor subtotal</th>
                                <th>Opción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, index) in arrItems" class="text-center">
                                <td>{{ item.codigo }}</td>
                                <td class="text-left">{{ item.nombre }}</td>
                                <td>{{ item.unidad }}</td>
                                <td>{{ item.nombreBodega }}</td>
                                <td>{{ viewFormatNumber(item.valorUnitario) }}</td>
                                <td>
                                    <div class="form-control">
                                        <input
                                            type="number"
                                            class="text-center"
                                            v-model.number="item.cantidad"
                                            min="0"
                                            @change="updateItem(index)"
                                        >
                                    </div>
                                </td>
                                <td>{{ item.cantidadDisponible }}</td>
                                <td>{{ viewFormatNumber(item.valorSubTotal) }}</td>
                                <td>
                                    <div class="d-flex justify-center">
                                        <button type="button" @click="delItem(index)" class="btn btn-danger">x</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="bg-secondary fw-bold text-right">
                                <td colspan="7">Total</td>
                                <td>{{ viewFormatNumber(floatTotalItems) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </article>

            <!-- Modales -->
            <div v-show="modalArticulos" class="modal">
                <div class="modal-dialog modal-xl">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Inventario disponible de {{ selectBodega.nombre }}</h5>
                            <button type="button" @click="modalArticulos=false;" class="btn btn-close"><div></div><div></div></button>
                        </div>
                        <div class="modal-body">
                            <div class="d-flex flex-column">
                                <div class="form-control m-0 mb-3">
                                    <input type="search" v-model="txtSearchArticulo" @keyup="arrFilter('Articulo')" placeholder="Busca por codigo o nombre de articulo">
                                </div>
                            </div>
                            <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                                <table class="table table-hover fw-normal">
                                    <thead>
                                        <tr class="text-center">
                                            <th>Codigo articulo</th>
                                            <th>Nombre articulo</th>
                                            <th>Unidad</th>
                                            <th>Unidades disponibles</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-show="arrArticulos.length == 0">
                                            <td colspan="4">
                                                <div style="text-align: center; font-size:large" class="h4 text-center">
                                                    Inventario no encontrados
                                                </div>
                                            </td>
                                        </tr>

                                        <tr v-for="(data,index) in arrArticulos" :key="index" @click="fillDataFromModal('Articulo', data)">
                                            <td class="text-center">{{ data.cod_articulo }}</td>
                                            <td>{{ data.nombre_articulo }}</td>
                                            <td class="text-center">{{ data.unidad }}</td>
                                            <td class="text-center">{{ data.cantidad_saldo }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div v-show="isModalTerceros" class="modal">
                <div class="modal-dialog modal-xl">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Terceros</h5>
                            <button type="button" @click="isModalTerceros=false;" class="btn btn-close"><div></div><div></div></button>
                        </div>
                        <div class="modal-body">
                            
                            <div class="d-flex">
                                <div class="form-control justify-between">
                                    <label class="form-label m-0" for=""></label>
                                    <input type="search" v-model="txtSearchTercero" placeholder="Busca por documento o nombre">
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
                                    <button type="button" @click="getDataTerceros()" class="btn btn-primary">Buscar</button>
                                </div>
                            </div>

                            <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                                <table class="table table-hover fw-normal">
                                    <thead>
                                        <tr class="text-center">
                                            <th>Documento</th>
                                            <th>Nombre</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-show="arrTerceros.length == 0">
                                            <td colspan="2">
                                                <div style="text-align: center; font-size:large" class="h4 text-center">
                                                    No hay terceros creados
                                                </div>
                                            </td>
                                        </tr>

                                        <tr v-for="(item,index) in arrTerceros" :key="index" @dblclick="fillDataFromModal('Tercero', item)">
                                            <td class="text-center">{{ item.cedulanit }}</td>
                                            <td>{{ item.nombre }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div v-if="arrTerceros.length > 0" class="list-pagination-container">
                                <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                                <ul class="list-pagination">
                                    <li v-show="paginaActual > 1" @click="getDataTerceros(paginaActual = 1)"><< </li>
                                    <li v-show="paginaActual > 1" @click="getDataTerceros(--paginaActual)"><</li>
                                    <li v-for="(pagina,index) in arrBotones" :class="getDataTerceros == pagina ? 'active' : ''" @click="getDataTerceros(pagina)" :key="index">{{pagina}}</li>
                                    <li v-show="paginaActual < intTotalPaginas" @click="getDataTerceros(++paginaActual)">></li>
                                    <li v-show="paginaActual < intTotalPaginas" @click="getDataTerceros(paginaActual = intTotalPaginas)" >>></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="almacen/js/functions_salida_no_contable.js?<?= date('d_m_Y_h_i_s');?>"></script>

	</body>
</html>
