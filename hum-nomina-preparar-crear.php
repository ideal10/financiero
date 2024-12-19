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
            <input type="hidden" value = "1" ref="pageType">
            <div class="loading-container" v-show="isLoading" >
                <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <nav>
                <table>
                    <tr><?php menu_desplegable("hum");?></tr>
                </table>
                <div class="bg-white group-btn p-1" id="newNavStyle">
                    <button type="button" @click="window.location.href='hum-nomina-preparar-crear'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Nuevo</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path></svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('hum-principal.php','',''); mypop.focus();">
                        <span>Nueva ventana</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"/></svg>
                    </button>
                    <button type="button" @click="mypop=window.open('hum-nomina-preparar-buscar','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
                    <h2 class="titulos m-0">Preparar liquidacion</h2>
                    <div class="d-flex">
                        <div class="form-control w-25">
                            <label class="form-label">Fecha:</label>
                            <input type="date" v-model="searchFechaInicial">
                        </div>
                        <div class="form-control">
                            <label class="form-label">Novedades:</label>
                            <select v-model="selectNovedad" @change="getSelectedNovedad">
                                <option v-for="(data,index) in arrNovedades" :value="data.id">{{data.id+" - "+data.nombre+" - "+data.vigencia+" - "+data.descripcion}}</option>
                            </select>
                        </div>
                    </div>
                    <!--TABS-->
                    <div ref="rTabs" class="nav-tabs p-1">
                        <div class="nav-item" :class="[index+1 == 1 ? 'active' : '']"
                            v-if="data.codigo != '04' && data.codigo != '05'" v-for="(data,index) in objNovedad.det" :key="index" @click="showTab(index+1)">
                            {{ data.nombre}}
                        </div>
                    </div>
                    <div ref="rTabsContent" class="nav-tabs-content">
                        <div class="nav-content" :class="[index+1 == 1 ? 'active' : '']" v-if="data.codigo != '04' && data.codigo != '05'" v-for="(data,index) in objNovedad.det" :key="index" @click="showTab(index+1)">
                            <div class="overflow-auto" style="height:60vh">
                                <table class="table fw-normal">
                                    <thead class="text-center">
                                        <tr>
                                            <th>Contrato</th>
                                            <th>Documento</th>
                                            <th>Empleado</th>
                                            <th v-if="data.codigo == '01' || data.codigo == '02'">Básico</th>
                                            <th v-if="data.codigo == '01'">Auxilio de transporte</th>
                                            <th v-if="data.codigo == '01'">Subsidio de alimentación</th>
                                            <th>Dias</th>
                                            <th v-if="data.codigo == '02'">Horas</th>
                                            <th v-if="data.codigo == '01'">Dias incapacidad</th>
                                            <th v-if="data.codigo == '01'">Dias vacaciones</th>
                                            <th v-if="data.codigo == '01'">Devengado</th>
                                            <th v-if="data.codigo == '02'">Total extra</th>
                                            <th v-if="data.codigo == '02'">Total recargos</th>
                                            <th v-if="data.codigo == '02'">Total</th>
                                            <th v-if="data.codigo != '02' && data.codigo != '01'">Valor</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(det,i) in data.detalle" :key="i">
                                            <td class="text-center">{{det.contrato.codigo}}</td>
                                            <td>{{det.contrato.tercero}}</td>
                                            <td>{{det.contrato.nombre}}</td>
                                            <td class="text-right" v-if="data.codigo == '01' || data.codigo == '02'">{{formatMoney(det.salario)}}</td>
                                            <td class="text-right" v-if="data.codigo == '01'">{{formatMoney(det.transporte)}}</td>
                                            <td class="text-right" v-if="data.codigo == '01'">{{formatMoney(det.alimentacion)}}</td>
                                            <td class="text-center">{{det.dias}}</td>
                                            <td class="text-center" v-if="data.codigo == '02'">{{det.total_horas}}</td>
                                            <td class="text-center" v-if="data.codigo == '01'">{{det.dias}}</td>
                                            <td class="text-center" v-if="data.codigo == '01'">{{det.dias}}</td>
                                            <td class="text-right" v-if="data.codigo == '01'">{{formatMoney(det.total_salario)}}</td>
                                            <td class="text-right" v-if="data.codigo == '02'">{{formatMoney(det.total_extra)}}</td>
                                            <td class="text-right" v-if="data.codigo == '02'">{{formatMoney(det.total_recargo)}}</td>
                                            <td class="text-right" v-if="data.codigo == '02'">{{formatMoney(det.total)}}</td>
                                            <td class="text-right" v-if="data.codigo != '02' && data.codigo != '01'">{{formatMoney(det.valor_otros)}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                        </div>
                    </div>
                </div>
            </section>
        </main>
		<script src="Librerias/vue/vue.min.js"></script>
		<script type="module" src="gestion_humana/nomina/js/functions_preparar.js?<?= date('d_m_Y_h_i_s');?>"></script>
	</body>
</html>
