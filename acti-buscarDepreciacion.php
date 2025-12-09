<?php

    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require 'comun.inc';
	require 'funciones.inc';
	if(!checkPermisoLegacy("r","acti-buscarDepreciacion.php")){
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
            <div class="loading-container" v-show="isLoading" >
                <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <nav>
                <table>
                    <tr><?php menu_desplegable("acti");?></tr>
                </table>
                <?php
                    $data['botones'] = [
                        "nuevo" => ["mostrar"=>checkPermisoLegacy("w"),"evento"=>"onclick","funcion"=>"window.location.href='acti-creaDepreciacion'"],
                        "buscar" => ["mostrar"=>true,"evento"=>"@click","funcion"=>"window.location.reload()"],
                        "ventana" => ["mostrar"=>true],
                        "atras" => ["mostrar"=>true,"url"=>"acti-gestiondelosactivos"],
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
                                <input type="search" v-model="txtSearch" @keyup="searchData" placeholder="buscar por consecutivo">
                            </div>
                        </div>
                        <h2 class="titulos m-0">Depreciaciones creadas:</h2>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Consecutivo</th>
                                    <th>Fecha</th>
                                    <th>Mes</th>
                                    <th>Año</th>
                                    <th>Descripcion</th>
                                    <th>Estado depreciacion</th>
                                    <th>Eliminar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(data,index) in arrDepreciacionesCopy" :key="index" @dblclick="window.location.href='acti-visualizarDepreciacion.php?id='+data.consecutivo">
                                    <td class="text-center">{{data.consecutivo}}</td>
                                    <td class="text-center">{{data.fecha}}</td>
                                    <td class="text-center">{{data.mes}}</td>
                                    <td class="text-center">{{data.vigencia}}</td>
                                    <td class="text-center">{{data.descripcion}}</td>
                                    <td class="text-center">
                                        <span :class="[data.estado == 'Reversado' ? 'badge-danger' : data.estado == 'Activo' ? 'badge-success' : data.estado == 'Anulado' ? 'badge-danger' : 'badge-danger']"class="badge">
                                            {{ data.estado }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button v-show="data.estado == 'Activo' && data.fecha >= fechaBloqueo" type="button" class="btn btn-danger btn-sm m-1" @click="anulaDocument(data.consecutivo, data.fecha, index)">
                                            Eliminar
                                        </button>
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
		<script type="module" src="activos_fijos/depreciacion/buscar/acti-buscarDepreciacion.js"></script>

	</body>
</html>
