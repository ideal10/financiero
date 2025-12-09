<?php

    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require 'comun.inc';
	require 'funciones.inc';
	if(!checkPermisoLegacy("r","acti-buscarUbicacion.php")){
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
		<title>:: IDEAL 10 - Activos fijos</title>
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
				<tr><script>barra_imagenes("acti");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>

        <section id="myapp" v-cloak>
            <input type="hidden" value = "2" ref="pageType">
            <div class="loading-container" v-show="isLoading" >
                <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <nav>
                <table>
                    <tr><?php menu_desplegable("acti");?></tr>
                </table>
                <?php
                    $data['botones'] = [
                        "nuevo" => ["mostrar"=>checkPermisoLegacy("w"),"evento"=>"@click","funcion"=>"window.location.href='acti-creaUbicacion'"],
                        "buscar" => ["mostrar"=>true,"evento"=>"@click","funcion"=>"location.href='window.location.reload()'"],
                        "ventana" => ["mostrar"=>true],
                    ];
                    getTemplateLegacy('navButtons',$data);
                ?>
            </nav>
            <article>
                <div class="bg-white">
                    <div>
                        <div class="d-flex">
                            <div class="form-control w-50">
                                <label class="form-label">Buscar:</label>
                                <input type="search" v-model="txtSearch" @keyup="searchData()" placeholder="buscar por consecutivo o nombre">
                            </div>
                        </div>
                        <h2 class="titulos m-0">Ubicaciones creadas:</h2>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Consecutivo</th>
                                    <th>Nombre</th>
                                    <th>Estado</th>
                                    <th>Opciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(data,index) in ubicaciones_copy" :key="index" @dblclick="window.location.href='acti-editaUbicacion?id='+data.consecutivo">
                                    <td class="text-center">{{data.consecutivo}}</td>
                                    <td class="text-left">{{data.nombre}}</td>
                                    <td class="text-center">
                                        <span :class="[data.estado == 'S' ? 'badge-success' : 'badge-danger']" class="badge">
                                            {{ data.estado == "S" ? "Activo" : "Desactivado" }}
                                        </span>
                                    </td>
                                    <td class="d-flex justify-center">
                                        <div class="d-flex align-items-center ">
                                            <label :for="'labelCheckName'+index" class="form-switch">
                                                <input type="checkbox" :id="'labelCheckName'+index" :checked="data.is_status" @change="changeStatus(data, index)">
                                                <span></span>
                                            </label>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </article>
        </section>

		<script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
		<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="activos_fijos/ubicacion/js/acti-ubicacion.js"></script>

	</body>
</html>
