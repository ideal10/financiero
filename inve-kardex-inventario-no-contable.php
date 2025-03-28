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
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('inve-principal','',''); mypop.focus();">
                        <span>Nueva ventana</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960" ><path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"/></svg>
                    </button>
                </div>
            </nav>
            <article class="bg-white">
                <div>
                    <div>
                        <h2 class="titulos m-0">Kardex - registros no contables</h2>
                        
                        <div class="d-flex">
                            <div class="form-control w-50">
                                <label class="form-label m-0" for="">Bodega<span class="text-danger fw-bolder">*</span></label>
                                <select v-model="selectBodega">
                                    <option value="">Seleccione</option>
                                    <option v-for="bod in bodegas" :value="bod.id">{{ bod.nombre }}</option>
                                </select>
                            </div>

                            <div class="form-control w-25">
                                <label class="form-label m-0" for="">Fecha inicial</label>
                                <input type="date" class="text-center" v-model="txtFechaIni">
                            </div>

                            <div class="form-control w-25">
                                <label class="form-label m-0" for="">Fecha final</label>
                                <input type="date" class="text-center" v-model="txtFechaFin">
                            </div>

                            <div class="form-control w-25">
                                <label class="form-label m-0" for="">Codigo articulo</label>
                                <input type="text" class="text-center" v-model="txtCodArticulo" @change="SearchCodArticulo()">
                            </div>

                            <div class="form-control justify-between">
                                <label class="form-label m-0" for=""></label>
                                <input type="text" v-model="txtNameArticulo" disabled>
                            </div>

                            <div class="form-control justify-between text-center w-25">
                                <label class="form-label m-0" for=""></label>
                                <button type="button" class="btn btn-primary" @click="getDataKardex()">Generar reporte</button>
                            </div>
                        </div>
                    </div>                       
                </div>

                <div class="table-responsive overflow-auto" style="height:60vh">
                    <table v-for="(cab, i) in kardex" :key="i" class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th class="text-left text-wrap" style="width: 35% !important;" colspan="3">Articulo: {{ cab.articulo }}</th>
                                <th colspan="3">Entradas</th>
                                <th colspan="3">Salidas</th>
                                <th colspan="3">Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="bg-blue-water fw-bolder text-center">
                                <th>Fecha</th>
                                <th>Movimiento</th>
                                <th>Documento</th>
                                <th>Valor unitario</th>
                                <th>Cantidad</th>
                                <th>Valor total</th>
                                <th>Valor unitario</th>
                                <th>Cantidad</th>
                                <th>Valor total</th>
                                <th>Valor unitario</th>
                                <th>Cantidad</th>
                                <th>Valor total</th>
                            </tr>

                            <tr v-for="(mov,j) in cab.data" :key="j" class="text-center">
                                <td>{{ formatFecha(mov.fecha) }}</td>
                                <td>{{ mov.movimiento }}</td>
                                <td>{{ mov.documento }}</td>
                                <td class="text-right">{{ viewFormatNumber(mov.valor_unitario_entrada) }}</td>
                                <td>{{ mov.cantidad_entrada }}</td>
                                <td class="text-right">{{ viewFormatNumber(mov.valor_total_entrada) }}</td>
                                <td class="text-right">{{ viewFormatNumber(mov.valor_unitario_salida) }}</td>
                                <td>{{ mov.cantidad_salida }}</td>
                                <td class="text-right">{{ viewFormatNumber(mov.valor_total_salida) }}</td>
                                <td class="text-right">{{ viewFormatNumber(mov.valor_unitario_saldo) }}</td>
                                <td>{{ mov.cantidad_saldo }}</td>
                                <td class="text-right">{{ viewFormatNumber(mov.valor_total_saldo) }}</td>
                            </tr>

                            <tr class="fw-bold" :class="cab.cantidad_total < 0 ? 'bg-yellow' : ''">
                                <td class="text-right" colspan="10">TOTALES:</td>
                                <td class="text-center">{{ cab.cantidad_total }}</td>
                                <td class="text-right">{{ viewFormatNumber(cab.valor_total) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </article>
        </section>

        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="almacen/js/functions_kardex_no_contable.js?<?= date('d_m_Y_h_i_s');?>"></script>

	</body>
</html>
