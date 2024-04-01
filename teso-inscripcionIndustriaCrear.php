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
                        <div class="nav-item" @click="showTab(2)">Representante actividades</div>
                        <div class="nav-item" @click="showTab(3)">Formularios y anexos</div>
                    </div>
                    <!--CONTENIDO TABS-->
                    <div ref="rTabsContent" class="nav-tabs-content">
                        <div class="nav-content active">
                            <div class="inicio">
                                <div>
                                    <h2 class="titulos">.: Información contribuyente</h2>
                                    <div class="d-flex justify-between">
                                        <div class="form-control">
                                            <label class="form-label">.: Consecutivo:</label>
                                            <input type="text"  style="text-align:center;" v-model="intIdConsecutivo" disabled readonly>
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
                                    <h2 class="titulos">.: Información del contador o revisor fiscal</h2>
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
                                    <h2 class="titulos">.: Información de notificación judicial</h2>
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
                                    <h2 class="titulos">.: Representante legal</h2>
                                    <div class="overflow-auto max-vh-25 overflow-x-hidden p-2" >
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>Número de documento</th>
                                                    <th>Nombre completo</th>
                                                    <th>Tipo de representante</th>
                                                    <th>Opciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td>x</td>
                                                    <td>x</td>
                                                    <td>x</td>
                                                    <td>x</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="d-flex justify-center">
                                        <button type="button" class="btn btn-primary">Agregar representante</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="nav-content">
                            <div >
                                <table class="inicio">
                                    <tbody>
                                        <tr>
                                            <td class="titulos" colspan="9">.: Agregar fuente</td>
                                        </tr>
                                        <tr>
                                            <td style="width:10%;">.: Fuente:</td>
                                            <td style="width:15%;"><input type="text" class="colordobleclik" v-model="objFuente.codigo" @dblclick="isModalFuente=true" readonly  style="width:100%"></td>
                                            <td style="width:40%;"><input style="width:100%;" v-model="objFuente.nombre" type="text" disabled readonly></td>
                                            <td><input @click="addFuente" type="button" style="width:30%" class="btn btn-primary" value="Agregar fuente"></td>
                                        </tr>
                                    </tbody>
                                </table>
                                <div  class='subpantalla' style='height:30vh; width:100%; margin-top:0px;  overflow-x:hidden'>
                                    <table class='inicio' align='center'>
                                        <tbody>
                                            <tr>
                                                <td colspan='13' class='titulos'>.: Detalles:</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <table class='inicio' align='center'>
                                        <thead>
                                            <tr >
                                                <th class="titulosnew00" style="width: 30%;">Código</th>
                                                <th class="titulosnew00" style="width: 60%;">Nombre</th>
                                                <th class="titulosnew00" style="width: 10%;"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrDetalleFuentes" :key="index" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                                <td>{{ data.codigo}}</td>
                                                <td>{{ data.nombre}}</td>
                                                <td align="center" style="text-align:center;"><img src="imagenes/eliminar.png" width="40px" height="40px" @click="delFuente(index)"></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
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
                                            <td class="titulos" colspan="2" >.: Buscar Cuentas Presupuestales</td>
                                            <td class="cerrar" style="width:7%" @click="isModal = false">Cerrar</td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <input type="search" v-model="strSearch" @keyup="search('modal_cuenta')"placeholder="Buscar por cuenta o descripción" style="width: 100%;">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="titulos" colspan="3" >.: Resultados de búsqueda</td>
                                        </tr>
                                        <tr>
                                            <td>Total: {{ intResults}}</td>
                                        </tr>
                                    </table>
                                    <table class='tablamv'>
                                        <thead>
                                            <tr>
                                                <th style="width:25%" class="titulosnew00" >Cuenta</th>
                                                <th style="width:55%" class="titulosnew00" >Descripción</th>
                                                <th style="width:10%" class="titulosnew00" >Tipo</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrModalCuentas" @click="selectItem(data,'cuenta');isModal=false;"  :key="index" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                                <td style="width:25%">{{ data.codigo}}</td>
                                                <td style="width:55%">{{ data.nombre}}</td>
                                                <td align="center" style="width:10%">{{ data.tipo}}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </transition>
                </div>
                <div v-show="isModalServicios">
                    <transition name="modal">
                        <div class="modal-mask">
                            <div class="modal-wrapper">
                                <div class="modal-container">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos" colspan="2" >.: Buscar Servicios</td>
                                            <td class="cerrar" style="width:7%" @click="isModalServicios = false">Cerrar</td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <input type="search" v-model="strSearch" @keyup="search('modal_servicio')"placeholder="Buscar por código o nombre" style="width: 100%;">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="titulos" colspan="3" >.: Resultados de búsqueda</td>
                                        </tr>
                                        <tr>
                                            <td>Total: {{ intResultsServicios}}</td>
                                        </tr>
                                    </table>
                                    <table class='tablamv'>
                                        <thead>
                                            <tr>
                                                <th style="width:25%" class="titulosnew00" >Código</th>
                                                <th style="width:65%" class="titulosnew00" >Nombre</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrModalServicios" @click="selectItem(data,'servicio');isModalServicios=false;"  :key="index" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                                <td style="width:25%">{{ data.codigo}}</td>
                                                <td style="width:65%">{{ data.nombre}}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </transition>
                </div>
                <div v-show="isModalBienes">
                    <transition name="modal">
                        <div class="modal-mask">
                            <div class="modal-wrapper">
                                <div class="modal-container">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos" colspan="2" >.: Buscar bienes transportables</td>
                                            <td class="cerrar" style="width:7%" @click="isModalBienes = false">Cerrar</td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <input type="search" v-model="strSearch" @keyup="search('modal_bienes')"placeholder="Buscar por código o nombre" style="width: 100%;">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="titulos" colspan="3" >.: Resultados de búsqueda</td>
                                        </tr>
                                        <tr>
                                            <td>Total: {{ intResultsBienes}}</td>
                                        </tr>
                                    </table>
                                    <table class='tablamv'>
                                        <thead>
                                            <tr>
                                                <th style="width:25%" class="titulosnew00" >Código</th>
                                                <th style="width:65%" class="titulosnew00" >Nombre</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrModalBienes" @click="selectItem(data,'bienes');isModalBienes=false;"  :key="index" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                                <td style="width:25%">{{ data.codigo}}</td>
                                                <td style="width:65%">{{ data.nombre}}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </transition>
                </div>
                <div v-show="isModalCuin">
                    <transition name="modal">
                        <div class="modal-mask">
                            <div class="modal-wrapper">
                                <div class="modal-container">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos" colspan="2" >.: Buscar CUIN</td>
                                            <td class="cerrar" style="width:7%" @click="isModalCuin = false">Cerrar</td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <input type="search" v-model="strSearch" @keyup="search('modal_cuin')"placeholder="Buscar por código o nombre" style="width: 100%;">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="titulos" colspan="3" >.: Resultados de búsqueda</td>
                                        </tr>
                                        <tr>
                                            <td>Total: {{ intResultsCuin}}</td>
                                        </tr>
                                    </table>
                                    <table class='tablamv'>
                                        <thead>
                                            <tr>
                                                <th style="width:25%" class="titulosnew00" >Código</th>
                                                <th style="width:65%" class="titulosnew00" >Nombre</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrModalCuin" @click="selectItem(data,'cuin');isModalCuin=false;"  :key="index" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                                <td style="width:25%">{{ data.codigo}}</td>
                                                <td style="width:65%">{{ data.nombre}}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </transition>
                </div>
                <div v-show="isModalFuente">
                    <transition name="modal">
                        <div class="modal-mask">
                            <div class="modal-wrapper">
                                <div class="modal-container">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos" colspan="2" >.: Buscar fuente</td>
                                            <td class="cerrar" style="width:7%" @click="isModalFuente = false">Cerrar</td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <input type="search" v-model="strSearch" @keyup="search('modal_fuente')"placeholder="Buscar por código o nombre" style="width: 100%;">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="titulos" colspan="3" >.: Resultados de búsqueda</td>
                                        </tr>
                                        <tr>
                                            <td>Total: {{ intResultsFuente}}</td>
                                        </tr>
                                    </table>
                                    <table class='tablamv'>
                                        <thead>
                                            <tr>
                                                <th style="width:25%" class="titulosnew00" >Código</th>
                                                <th style="width:65%" class="titulosnew00" >Nombre</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrModalFuente" @click="selectItem(data,'fuente');isModalFuente=false;"  :key="index" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                                <td style="width:25%">{{ data.codigo}}</td>
                                                <td style="width:65%">{{ data.nombre}}</td>
                                            </tr>
                                        </tbody>
                                    </table>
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
