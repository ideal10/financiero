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
		<title>:: IDEAL 10 - Tesorería</title>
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
				<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>

		<form name="form2" method="post" action="">
			<section id="myapp" v-cloak >
                <div id="cargando" v-show="isLoading" class="loading" style="z-index: 10000;">
                    <span>Cargando...</span>
                </div>
				<nav>
					<table>
						<tr><?php menu_desplegable("teso");?></tr>
                        <tr>
							<td colspan="3" class="cinta">
                                <img src="imagenes/add.png"  @click="window.location.href='teso-ingresosOtrosTributosCrear'" class="mgbt" title="Nuevo">
								<img @click="save()" src="imagenes/guarda.png"   title="Guardar"  class="mgbt">
								<img src="imagenes/busca.png" @click="window.location.href='teso-ingresosOtrosTributosBuscar.php'"   class="mgbt" title="Buscar">
								<img src="imagenes/nv.png" @click="mypop=window.open('teso-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
                                <a href="teso-ingresosOtrosTributosBuscar.php"  class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
							</td>
						</tr>
					</table>
				</nav>
				<article>
                    <!--TABS-->
                    <div ref="rTabs" class="nav-tabs inicio">
                        <div class="nav-item active" @click="showTab(1)">Información General</div>
                        <div class="nav-item" @click="showTab(2)">Representantes y actividades</div>
                        <div class="nav-item" @click="showTab(3)">Establecimientos</div>
                        <div class="nav-item" @click="showTab(4)">Formularios y anexos</div>
                    </div>
                    <!--CONTENIDO TABS-->
                    <div ref="rTabsContent" class="nav-tabs-content">
                        <div class="nav-content active">
                            <div class="inicio">
                                <div>
                                    <h2 class="titulos m-0">.: Información contribuyente</h2>
                                    <div class="d-flex justify-between">
                                        <div class="form-control">
                                            <label class="form-label">.: Consecutivo:</label>
                                            <input type="text"  style="text-align:center;" disabled readonly>
                                        </div>
                                        <div class="form-control">
                                            <label class="form-label" for="">.: Fecha de registro:</label>
                                            <input type="text" id="fechaReg" name="fechaReg" onKeyUp="return tabular(event,this)" id="fechaReg" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaReg');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                                        </div>
                                        <div class="form-control">
                                            <label class="form-label" for="">.: Fecha matrícula mercantil:</label>
                                            <input type="text" id="fechaMatricula" name="fechaMatricula" onKeyUp="return tabular(event,this)" id="fechaMatricula" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaMatricula');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                                        </div>
                                        <div class="form-control">
                                            <label class="form-label" for="">.: Fecha inicio de actividades:</label>
                                            <input type="text" id="fechaInicio" name="fechaInicio"  onKeyUp="return tabular(event,this)" id="fechaInicio" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaInicio');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                                        </div>
                                    </div>
                                    <div class="d-flex">
                                        <div class="form-control flex-fill">
                                            <label class="form-label" for="">.: Representante:</label>
                                            <div class="d-flex">
                                                <input type="text"  class="colordobleclik" disabled readonly>
                                                <input type="text" disabled readonly>
                                            </div>
                                        </div>
                                        <div class="form-control flex-fill">
                                            <label class="form-label" for="">.: Régimen:</label>
                                            <select>
                                                <option disabled selected>Seleccione</option>
                                                <option value="1" >No aplica</option>
                                                <option value="2">Simplificado</option>
                                                <option value="3">Común</option>
                                                <option value="4">Simple</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-between">
                                        <div class="form-checkbox ">
                                            <label  for="labelCheckName1">¿Gran Contribuyente?</label>
                                            <input type="checkbox" id="labelCheckName1">
                                        </div>
                                        <div class="form-checkbox">
                                            <label  for="labelCheckName2">¿Declara Alumbrado?</label>
                                            <input type="checkbox" id="labelCheckName2">
                                        </div>
                                        <div class="form-checkbox">
                                            <label  for="labelCheckName3">¿Agente Retenedor?</label>
                                            <input type="checkbox" id="labelCheckName3">
                                        </div>
                                        <div class="form-checkbox">
                                            <label  for="labelCheckName4">¿Agente Auto-Retenedor?</label>
                                            <input type="checkbox" id="labelCheckName4">
                                        </div>
                                        <div class="form-checkbox">
                                            <label  for="labelCheckName5">¿Contribuyente Temporal?</label>
                                            <input type="checkbox" id="labelCheckName5">
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <h2 class="titulos m-0">.: Información del contador o revisor fiscal</h2>
                                    <div class="d-flex">
                                        <div class="form-control">
                                            <label class="form-label" for="labelSelectName2">.: Tipo documento:</label>
                                            <select id="labelSelectName2">
                                                <option disabled selected>Seleccione</option>
                                                <option value="1" >Cedula de ciudadania</option>
                                                <option value="2">Cedula extranjera</option>
                                                <option value="3">NIT</option>
                                                <option value="4">Pasaporte</option>
                                            </select>
                                        </div>
                                        <div class="form-control">
                                            <label class="form-label" for="">.: Nro. documento:</label>
                                            <input type="text">
                                        </div>
                                        <div class="form-control">
                                            <label class="form-label" for="">.: Nombres y apellidos:</label>
                                            <input type="text">
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <h2 class="titulos m-0">.: Información de notificación judicial</h2>
                                    <div class="d-flex">
                                        <div class="form-control">
                                            <label class="form-label" for="">.: Dirección:</label>
                                            <input type="text" disabled readonly>
                                        </div>
                                        <div class="form-control">
                                            <label class="form-label" for="">.: Teléfono:</label>
                                            <input type="text" disabled readonly>
                                        </div>
                                        <div class="form-control">
                                            <label class="form-label" for="">.: Celular:</label>
                                            <input type="text" disabled readonly>
                                        </div>
                                        <div class="form-control">
                                            <label class="form-label" for="">.: Correo electrónico:</label>
                                            <input type="email" disabled readonly>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="nav-content">
                            <div class="inicio">
                                <div>
                                    <h2 class="titulos m-1">.: Representantes secundarios</h2>
                                    <div class="form-control">
                                        <div class="d-flex me-3">
                                            <input type="text"  class="colordobleclik w-25" @dblclick="isModal =true" v-model="objTerceroSec.documento" readonly>
                                            <input type="text" disabled readonly v-model="objTerceroSec.nombre">
                                            <button type="button" @click="addTercero" class="btn btn-primary">Agregar</button>
                                        </div>
                                    </div>
                                    <div class="overflow-auto max-vh-15 overflow-x-hidden p-2" >
                                        <table class="table fw-normal">
                                            <thead>
                                                <tr>
                                                    <th>Número de documento</th>
                                                    <th>Nombre completo</th>
                                                    <th>Opciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="(data,index) in arrTerceros" :key="data.id">
                                                    <td>{{ data.documento }}</td>
                                                    <td>{{ data.nombre }}</td>
                                                    <td>
                                                        <button type="button" @click="delItem(index,'tercero')" class="btn btn-danger m-1">Eliminar</button>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="inicio">
                                <div>
                                    <h2 class="titulos m-1">.: Actividad Económica</h2>
                                    <div class="d-flex">
                                        <div class="form-control">
                                            <label class="form-label dbl" for="">.: Actividad:</label>
                                            <div class="d-flex">
                                                <input type="text"  class="colordobleclik w-25" @dblclick="isModalActividad =true" v-model="objActividad.codigo" readonly>
                                                <input type="text" disabled readonly v-model="objActividad.nombre">
                                            </div>
                                        </div>
                                        <div class="form-control">
                                            <label class="form-label" for="labelSelectName2">.: Tipo de actividad:</label>
                                            <div class="d-flex">
                                                <select id="labelSelectName2" v-model="selectActividad">
                                                    <option disabled selected>Seleccione</option>
                                                    <option value="Principal" >Principal</option>
                                                    <option value="Secundaria">Secundaria</option>
                                                </select>
                                                <button type="button" @click="addActividad" class="btn btn-primary">Agregar</button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="overflow-auto max-vh-15 overflow-x-hidden p-2" >
                                        <table class="table fw-normal">
                                            <thead>
                                                <tr>
                                                    <th>Código</th>
                                                    <th>Nombre</th>
                                                    <th>Tipo</th>
                                                    <th>Opciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="(data,index) in arrCodigos" :key="data.codigo">
                                                    <td>{{ data.codigo }}</td>
                                                    <td>{{ data.nombre }}</td>
                                                    <td>{{ data.tipo }}</td>
                                                    <td>
                                                        <button type="button" @click="delItem(index,'actividad')" class="btn btn-danger m-1">Eliminar</button>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>

                                </div>
                            </div>
                        </div>
                        <div class="nav-content"></div>
                        <div class="nav-content"></div>
                    </div>
				</article>
                <!--MODALES-->
                <div v-show="isModal">
                    <transition name="modal">
                        <div class="modal-mask">
                            <div class="modal-wrapper">
                                <div class="modal-container">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos" colspan="2" >.: Buscar tercero</td>
                                            <td class="cerrar" style="width:7%" @click="isModal = false">Cerrar</td>
                                        </tr>
                                    </table>
                                    <div class="bg-white">
                                        <div class="form-control m-0 p-2 w-inherit">
                                            <input type="search" placeholder="Buscar" @keyup="search('modal_terceros')" v-model="txtSearch">
                                        </div>
                                        <p class="fw-bolder m-0 p-2">Resultados de búsqueda: {{txtResultsTerceros}}</p>
                                        <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                                            <table class="table table-hover fw-normal">
                                                <thead>
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Documento</th>
                                                        <th>Nombre/Razón social</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr v-for="data in arrTercerosModal" :key="data.id_tercero" @dblclick="selectItemModal(data,'tercero')">
                                                        <td>{{ data.id_tercero }}</td>
                                                        <td>{{ data.documento }}</td>
                                                        <td>{{ data.nombre }}</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </transition>
                </div>
                <div v-show="isModalActividad">
                    <transition name="modal">
                        <div class="modal-mask">
                            <div class="modal-wrapper">
                                <div class="modal-container">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos" colspan="2" >.: Buscar actividad</td>
                                            <td class="cerrar" style="width:7%" @click="isModalActividad = false">Cerrar</td>
                                        </tr>
                                    </table>
                                    <div class="bg-white">
                                        <div class="form-control m-0 p-2 w-inherit">
                                            <input type="search" placeholder="Buscar" @keyup="search('modal_actividad')" v-model="txtSearch">
                                        </div>
                                        <p class="fw-bolder m-0 p-2">Resultados de búsqueda: {{txtResults}}</p>
                                        <div class="overflow-auto max-vh-50 overflow-x-hidden p-2">
                                            <table class="table table-hover fw-normal">
                                                <thead>
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Código</th>
                                                        <th>Nombre</th>
                                                        <th>Estado</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr v-for="data in arrCodigosModal" :key="data.id" @dblclick="selectItemModal(data,'actividad')">
                                                        <td>{{data.id}}</td>
                                                        <td>{{data.codigo}}</td>
                                                        <td>{{data.nombre}}</td>
                                                        <td>{{data.porcentaje}}</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </transition>
                </div>
			</section>
		</form>

		<script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
		<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="tesoreria/inscripcion_industria/crear/teso-inscripcionCrear.js?<?= date('d_m_Y_h_i_s');?>"></script>

	</body>
</html>
