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
		<title>:: IDEAL 10 - Parametrización</title>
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
				<tr><script>barra_imagenes("para");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>

        <section id="myapp" v-cloak>
            <input type="hidden" value = "2" ref="pageType">
            <div class="loading-container" v-show="isLoading" >
                <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <nav>
                <table>
                    <tr><?php menu_desplegable("para");?></tr>
                </table>
                <div class="bg-white group-btn p-1" id="newNavStyle">
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="location.href='acti-tipo'">
                        <span>Nuevo</span>
                        <svg viewBox="0 -960 960 960" ><path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"/></svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="window.location.reload()">
                        <span>Buscar</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960" ><path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"/></svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('para-principal.php','',''); mypop.focus();">
                        <span>Nueva ventana</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960" ><path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"/></svg>
                    </button>
                </div>
            </nav>
            <article>
				<h1 class="titulos m-0">Clasificación de activos</h>
				<br><br>
				<div ref="rTabs" class="nav-tabs bg-white p-1">
                    <div class="nav-item" :class="tabClases == true ? 'active' : ''" @click="tabs('clase')">Clases</div>
                    <div class="nav-item" :class="tabGrupos == true ? 'active' : ''" @click="tabs('grupo')">Grupos</div>
					<div class="nav-item" :class="tabTipos == true ? 'active' : ''" @click="tabs('tipos')">Tipos</div>
                </div>

                <div class="bg-white" v-show="tabClases == true">
                    <div class="table-responsive">
						<div class="table-responsive">
							<table class="table table-hover fw-normal">
								<thead>
									<tr>
										<th colspan="5" class="bg-primary text-white">Clases</th>
									</tr>
									<tr class="text-center">
										<th>Id</th>
										<th>Código</th>
										<th>Placa IDEAL</th>
										<th class="text-left">Nombre</th>
									</tr>
								</thead>
								<tbody>
									<tr v-for="(clase,index) in clases" :key="index" class="text-center" @dblclick="selectClase(clase)">
										<td>{{index+1}}</td>
										<td>{{clase.codigo}}</td>
										<td>{{clase.codigo}}</td>
										<td class="text-left">{{clase.nombre}}</td>
									</tr>
								</tbody>
							</table>
						</div>
                    </div>                       
                </div>

				<div class="bg-white" v-show="tabGrupos == true">
					<div class="table-responsive">
						<table class="table table-hover fw-normal">
							<thead>
								<tr>
									<th colspan="5" class="bg-primary text-white">Grupos</th>
								</tr>
								<tr class="text-center">
									<th>Id</th>
									<th>Código</th>
									<th>Placa IDEAL</th>
									<th class="text-left">Nombre</th>
								</tr>
							</thead>
							<tbody>
								<tr v-for="(grupo,index) in grupos" v-if="grupo.niveluno == codClase" :key="index" class="text-center" @dblclick="selectGrupo(grupo)">
									<td>{{index+1}}</td>
									<td>{{grupo.codigo}}</td>
									<td>{{codClase}}{{grupo.codigo}}</td>
									<td class="text-left">{{grupo.nombre}}</td>
								</tr>
							</tbody>
						</table>
					</div>
				</div>

				<div class="bg-white" v-show="tabTipos == true">
					<div class="table-responsive">
						<table class="table table-hover fw-normal">
							<thead>
								<tr>
									<th colspan="6" class="bg-primary text-white">Tipos</th>
								</tr>
								<tr class="text-center">
									<th>Id</th>
									<th>Código</th>
									<th>Placa IDEAL</th>
									<th class="text-left">Nombre</th>
									<th>Deprecia</th>
									<th>% Salvamento</th>
								</tr>
							</thead>
							<tbody>
								<tr v-for="(tipo,index) in tipos" v-if="tipo.niveluno == codGrupo && tipo.niveldos == codClase" :key="index" class="text-center">
									<td>{{index+1}}</td>
									<td>{{tipo.codigo}}</td>
									<td>{{codClase}}{{codGrupo}}{{tipo.codigo}}</td>
									<td class="text-left">{{tipo.nombre}}</td>
									<td class="w-15">
										<input type="text" class="colordobleclik" @dblclick="saveEdit(tipo, index, 'depreciacion')" :value="tipo.deprecia"  readonly>
									</td>
									<td class="w-15">
										<input type="text" class="colordobleclik" @dblclick="saveEdit(tipo, index, 'salvamento')" :value="tipo.salv_rate+'%'" readonly>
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
		<script type="module" src="activos_fijos/clasificacion/js/clasificacion_functions.js"></script>

	</body>
</html>
