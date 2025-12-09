<?php

    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require 'comun.inc';
	require 'funciones.inc';
    if(!checkPermisoLegacy("r","acti-buscaCertificadoDevolucionActivos.php")){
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
                        "nuevo" => ["mostrar"=>checkPermisoLegacy("w"),"evento"=>"@click","funcion"=>"location.href='acti-certificadoDevolucionActivos'"],
                        "guardar" => ["mostrar"=>checkPermisoLegacy("w","acti-buscaCertificadoDevolucionActivos.php"),"evento"=>"@click","funcion"=>"saveCreate()"],
                        "buscar" => ["mostrar"=>true,"evento"=>"@click","funcion"=>"window.location.reload()"],
                        "ventana" => ["mostrar"=>true],
                        "atras" => ["mostrar"=>true,"url"=>"acti-menuCertificados"],
                    ];
                    getTemplateLegacy('navButtons',$data);
                ?>
            </nav>
            <article>
                <div class="bg-white">
                    <div>
                        <div class="d-flex">
                            <div class="form-control w-50">
                                <label class="form-label">Buscar certificado de devolución:</label>
                                <input type="search" v-model="txtSearch" @keyup="searchDataCertificados()" placeholder="Buscar por N. de certificado, documento o nombre">
                            </div>
                        </div>
                        <h2 class="titulos m-0">Certificados de devolución de activos encontrados: {{txtResultados}}</h2>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Item</th>
                                    <th>N. Certificado</th>
									<th>Fecha</th>
									<th>Documento</th>
									<th class="text-left">Nombre</th>
                                    <th class="text-left">Observaciones generales</th>
                                    <th>Estado</th>
                                    <th>Anular</th>
                                    <th>PDF</th>
                                </tr>
                            </thead>
                            <tbody>
                                 <tr v-for="(data,index) in dataCertificadosCopy" :key="index" class="text-center">
                                    <td>{{index+1}}</td>
                                    <td>{{data.numCertificado}}</td>
									<td>{{formatFecha(data.fecha)}}</td>
                                    <td>{{data.documento}}</td>
                                    <td class="text-left">{{data.nombre}}</td>
                                    <td class="text-left">{{data.observaciones}}</td>
									<td class="text-center">
                                        <span :class="[data.estado == 'S' ? 'badge-success' : 'badge-danger']" class="badge">
                                            {{ data.estado == "S" ? "Activo" : "Anulado" }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button v-show="data.estado == 'S'" type="button" class="btn btn-danger btn-sm m-1" @click="anulaCertificado(data.numCertificado, index)">
                                            Anular
                                        </button>
                                    </td>

                                    <td class="d-flex justify-center">
                                        <div v-show="data.estado == 'S'">
                                            <button type="button" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center" @click="pdf(data)">
                                                <span>Generar PDF</span>
                                                <svg viewBox="0 0 512 512"><path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"/></svg>
                                            </button>
                                        </div>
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
		<script type="module" src="activos_fijos/certificadoDevolucionActivos/js/certificado_functions.js"></script>

	</body>
</html>
