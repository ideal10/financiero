<?php

    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require 'comun.inc';
	require 'funciones.inc';
	session_start();

    if(!checkPermisoLegacy("r","plan-creaSolicitudCdp")){
		header("location: index2");
		die();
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
		<title>:: IDEAL 10 - Presupuesto</title>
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
				<tr><script>barra_imagenes("ccpet");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>

        <section id="myapp" v-cloak>
            <input type="hidden" value = "2" ref="pageType">
            <div class="loading-container" v-show="isLoading" >
                <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <nav>
                <table>
                    <tr><?php menu_desplegable("ccpet");?></tr>
                </table>
                <?php
                    $data['botones'] = [
                        "nuevo" => ["mostrar"=>checkPermisoLegacy("w"),"url"=>URL_LEGACY."/plan-creaSolicitudCdp"],
                        "excel" => ["mostrar"=>checkPermisoLegacy("r","plan-creaSolicitudCdp"),"evento"=>"@click","funcion"=>"excel()"],
                        "duplicar_ventana" => ["mostrar"=>true,"url"=>URL_LEGACY."/plan-buscaSolicitudCdp"],
                    ];
                    getTemplateLegacy('navButtons',$data);
                ?>
            </nav>
            <article>
                <div class="bg-white">
                    <h2 class="titulos m-0">Buscar solicitudes de CDP</h2>

                    <div class="form-control">
                        <label class="form-label">Buscar:</label>
                        <input type="search" v-model="txtSearch" @keyup="searchData('inputSearch')" placeholder="buscar por código de solicitud, nombre de area o objeto">
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Vigencia</th>
                                    <th>Consecutivo</th>
                                    <th>Fecha solicitud</th>
                                    <th>Fecha vencimiento</th>
                                    <th>Area solicitante</th>
                                    <th>Objeto</th>
                                    <th>Estado</th>
                                    <th>Opciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(data,index) in dataSearch" :key="index" @dblclick="location.href='plan-visualizarSolicitudCdp?id='+data.id" class="text-center">
                                    <td>{{data.vigencia}}</td>
                                    <td>{{data.consecutivo}}</td>
                                    <td>{{formatFecha(data.fecha_solicitud)}}</td>
                                    <td>{{formatFecha(data.fecha_vencimiento)}}</td>
                                    <td>{{data.nombre_area}}</td>
                                    <td class=text-left>{{data.objeto}}</td>
                                    <td class="text-center">
                                        <span :class="[data.estado == 'S' ? 'badge-warning' : ((data.estado == 'N') ? 'badge-danger' : 'badge-success')]" class="badge">
                                            {{ (data.estado == 'S') ? "Activo" : ((data.estado == 'N') ? "Anulado" : "Aprobado") }}
                                        </span>
                                    </td>
                                    <td v-show="data.estado == 'S'">
                                        <button type="button" class="btn btn-danger btn-sm m-0" @click="anulaSolicitud(data.id, index)">Anular</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
        
                </div>
            </article>
        </section>

        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="planeacion/solicitudCdp/js/cdp_functions.js"></script>

	</body>
</html>
