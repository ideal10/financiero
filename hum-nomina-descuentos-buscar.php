<?php

    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require 'comun.inc';
	require 'funciones.inc';
    require_once 'Librerias/core/Helpers.php';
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
    <meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Gestión humana</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
        <script type="text/javascript" src="css/programas.js"></script>
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
	</head>
	<body>
		<header>
			<table>
				<tr><script>barra_imagenes("hum");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>

        <main id="myapp" v-cloak>
            <input type="hidden" value = "3" ref="pageType">
            <div class="loading-container" v-show="isLoading" >
                <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <nav>
                <table>
                    <tr><?php menu_desplegable("hum");?></tr>
                </table>
                <div class="bg-white group-btn p-1" id="newNavStyle">
                    <button type="button" @click="window.location.href='hum-nomina-descuentos-crear'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Nuevo</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path></svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('hum-principal.php','',''); mypop.focus();">
                        <span>Nueva ventana</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"/></svg>
                    </button>
                    <button type="button" @click="mypop=window.open('hum-nomina-descuentos-buscar','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span class="group-hover:text-white">Duplicar pantalla</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path></svg>
                    </button>
                    <button type="button" @click="window.location.href='hum-nomina-menu'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                        <span>Atras</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path></svg>
                    </button>
                </div>
            </nav>
            <section class="bg-white">
                <div>
                    <h2 class="titulos m-0">Buscar descuentos de nomina</h2>
                    <div class="d-flex">
                        <div class="form-control w-25">
                            <label class="form-label">Fecha Inicial:</label>
                            <input type="date" v-model="searchFechaInicial">
                        </div>
                        <div class="form-control w-25">
                            <label class="form-label">Fecha Final:</label>
                            <input type="date" v-model="searchFechaFinal">
                        </div>
                        <div class="form-control w-25">
                            <label class="form-label">CC/NIT:</label>
                            <input type="text" v-model="searchDocumento">
                        </div>
                        <div class="form-control w-25">
                            <label class="form-label">No. Contrato:</label>
                            <input type="number" v-model="searchContrato">
                        </div>
                        <div class="form-control">
                            <label class="form-label">Descripcion:</label>
                            <input type="text" v-model="searchDescripcion">
                        </div>
                        <div class="form-control w-25">
                            <label class="form-label" for="">Por página:</label>
                            <select v-model="selectPorPagina">
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                                <option value="250">250</option>
                                <option value="500">500</option>
                                <option value="1000">1000</option>
                                <option value="">Todo</option>
                            </select>
                        </div>
                        <div class="form-control justify-between w-25">
                            <label class="form-label"></label>
                            <button type="button" class="btn btn-primary" @click="getSearch()">Buscar</button>
                        </div>
                    </div>
                </div>
                <div class="table-responsive overflow-auto" style="height:55vh">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Código</th>
                                <th>Descripción</th>
                                <th>CC/NIT</th>
                                <th>No. Contrato</th>
                                <th>Fecha</th>
                                <th>Total deuda</th>
                                <th>Cuotas</th>
                                <th>Total pagado</th>
                                <th>Estado</th>
                                <th>Opciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='hum-nomina-descuentos-editar?id='+data.id">
                                <td class="text-center">{{data.id}}</td>
                                <td>{{data.descripcion}}</td>
                                <td>{{data.empleado}}</td>
                                <td class="text-center">{{data.idfuncionario}}</td>
                                <td class="text-center">{{data.fecha}}</td>
                                <td class="text-right">{{formatNum(data.deuda)}}</td>
                                <td class="text-center">{{data.cuotas_pagas+"/"+data.ncuotas}}</td>
                                <td class="text-right">{{formatNum(data.total_pagado)}}</td>
                                <td class="text-center">
                                    <span :class="[data.cuotas_pagas > 0 && data.cuotas_pagas != data.ncuotas  ? 'badge-warning' : data.estado == 'P' ? 'badge-primary' : data.estado=='S' ? 'badge-success' : 'badge-danger']"class="badge">{{ data.cuotas_pagas > 0 && data.cuotas_pagas !=data.ncuotas ? "Pagando" : data.estado == "P" ? "Pagado" : data.estado=="S" ? "Activo" : "Inactivo" }}</span>
                                </td>
                                <td >
                                    <div class="d-flex justify-center" v-if="data.estado != 'P' && data.cuotas_pagas <= 0">
                                        <div class="d-flex align-items-center" >
                                            <label :for="'labelCheckName'+index" class="form-switch">
                                                <input type="checkbox" :id="'labelCheckName'+index" :checked="data.is_status" @change="changeStatus(data)">
                                                <span></span>
                                            </label>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion")?>
            </section>
        </main>
		<script src="Librerias/vue/vue.min.js"></script>
		<script type="module" src="gestion_humana/nomina/js/functions_autorizacion_descuentos.js?<?= date('d_m_Y_h_i_s');?>"></script>
	</body>
</html>
