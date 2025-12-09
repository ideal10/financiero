<?php

    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require 'comun.inc';
	require 'funciones.inc';
    if(!checkPermisoLegacy("r","acti-certificadoDevolucionActivos.php")){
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
            <input type="hidden" value = "1" ref="pageType">
            <div class="loading-container" v-show="isLoading" >
                <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <nav>
                <table>
                    <tr><?php menu_desplegable("acti");?></tr>
                </table>
                <?php
                    $data['botones'] = [
                        "nuevo" => ["mostrar"=>checkPermisoLegacy("w"),"evento"=>"@click","funcion"=>"window.location.reload()"],
                        "guardar" => ["mostrar"=>checkPermisoLegacy("w","acti-CertificadoDevolucionActivos.php"),"evento"=>"@click","funcion"=>"saveCreate()"],
                        "buscar" => ["mostrar"=>true,"evento"=>"@click","funcion"=>"location.href='acti-buscaCertificadoDevolucionActivos'"],
                        "ventana" => ["mostrar"=>true],
                        "atras" => ["mostrar"=>true,"url"=>"acti-menuCertificados"],
                    ];
                    getTemplateLegacy('navButtons',$data);
                ?>
            </nav>
            <article>
                <div class="bg-white">
                    <div>
                        <h2 class="titulos m-0">Certificado de devolución de activos</h2>
                        <p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>

                        <div class="d-flex">
                            <div class="form-control w-15">
                                <label class="form-label m-0" for="">N. acta:</label>
                                <input type="text" class="text-center" v-model="consecutivo" readonly>
                            </div>

                            <div class="form-control w-15">
                                <label class="form-label m-0" for="">Fecha creación <span class="text-danger fw-bolder">*</span>:</label>
                                <input type="date" class="text-center" v-model="fecha">
                            </div>

                            <div class="form-control w-15">
                                <label class="form-label m-0" for="">Tercero <span class="text-danger fw-bolder">*</span>:</label>
                                <input type="text" class="colordobleclik" v-model="tercero.documento" @dblclick="modalTerceros = true;" readonly>
                            </div>

                            <div class="form-control justify-between w-50">
								<label for=""></label>
								<input type="text" v-model="tercero.nombre" readonly>
							</div>
                        </div>

                        <div class="d-flex">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Observaciones <span class="text-danger fw-bolder">*</span>:</label>
                                <textarea v-model="observaciones" style="resize: none;"></textarea>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th>Placa</th>
                                        <th>Nombre</th>
                                        <th>Dependencia</th>
                                        <th>Ubicación</th>
                                        <th>Estado del activo</th>
                                        <th>Observaciones</th>
                                        <th>Seleccionar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(activo,index) in activos" :key="index" class="text-center">
                                        <td>{{activo.placa}}</td>
                                        <td class="text-left">{{activo.nombre}}</td>
                                        <td>{{activo.nameDependencia}}</td>
                                        <td>{{activo.nameUbicacion}}</td>
                                        <td>
                                            <div class="form-control">
                                                <select v-model="activo.estado">
                                                    <option value="">Seleccionar:</option>
                                                    <option value="Bueno">Bueno</option>
                                                    <option value="Regular">Regular</option>
                                                    <option value="Malo">Malo</option>
                                                </select>
                                            </div>
                                            <!-- <input type="text" v-model="activo.estado"> -->
                                        </td>
                                        <td>
                                            <input type="text" v-model="activo.observacion">
                                        </td>
                                        <td class="text-center">
                                            <input type="checkbox" @change="cambioCheck(index)" :checked="activo.check">
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </article>

            <div v-show="modalTerceros" class="modal">
                <div class="modal-dialog modal-lm" >
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Listado de terceros</h5>
                            <button type="button" @click="modalTerceros=false;" class="btn btn-close"><div></div><div></div></button>
                        </div>
                        <div class="modal-body">
                            <div class="d-flex flex-column">
                                <div class="form-control m-0 mb-3">
                                    <input type="search" v-model="txtSearch" @keyup="searchDataTercero('modal')" placeholder="Busca por documento o nombre">
                                </div>
                                <div class="form-control m-0 p-2">
                                    <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultados}}</span></label>
                                </div>
                            </div>
                            <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                                <table class="table table-hover fw-normal">
                                    <thead>
                                        <tr>
                                            <th>Id</th>
                                            <th>Documento</th>
                                            <th>Nombre</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(data,index) in dataTercerosCopy" :key="index" @click="selectTercero(data)">
                                            <td>{{index+1}}</td>
                                            <td>{{data.documento}}</td>
                                            <td>{{data.nombre}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </section>

        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="activos_fijos/certificadoDevolucionActivos/js/certificado_functions.js"></script>

	</body>
</html>
