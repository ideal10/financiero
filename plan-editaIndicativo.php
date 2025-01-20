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
		<title>:: IDEAL 10 - Planeación estrategica</title>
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
				<tr><script>barra_imagenes("plan");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>

        <section id="myapp" v-cloak>
            <input type="hidden" value = "3" ref="pageType">
            <div class="loading-container" v-show="isLoading" >
                <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <nav>
                <table>
                    <tr><?php menu_desplegable("plan");?></tr>
                </table>
                <div class="bg-white group-btn p-1" id="newNavStyle">
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="location.href='plan-creaIndicativo'">
                        <span>Nuevo</span>
                        <svg viewBox="0 -960 960 960" ><path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"/></svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="saveEdit()">
                        <span>Guardar</span>
                        <svg viewBox="0 -960 960 960" ><path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"/></svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="location.href='plan-buscaIndicativo'">
                        <span>Buscar</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960" ><path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"/></svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('plan-principal.php','',''); mypop.focus();">
                        <span>Nueva ventana</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" viewBox="0 -960 960 960" ><path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"/></svg>
                    </button>
                    <button type="button" class="btn btn-success d-flex justify-between align-items-center" @click="window.location.href='plan-menuPlanIndicativo'">
                        <span>Atrás</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"/></svg>
                    </button>
                </div>
            </nav>
            <article>
                <div class="bg-white">
                    <div>
                        <h2 class="titulos m-0">Creación plan indicativo</h2>

                        <div class="d-flex w-50">
                            <div class="form-control">
                                <label class="form-label m-0" for="">Plan de desarrollo territorial<span class="text-danger fw-bolder">*</span></label>
                                <select v-model="pdtId" @change="getData()">
                                    <option value="" selected>Seleccione</option>
                                    <option v-for="(pdt, index) in planes" :value="pdt.id">{{pdt.nombre_pdt}}</option>
                                </select>
                            </div>
                            <div class="form-control w-50">
                                <label class="form-label m-0" for="">Id:</label>
                                <div class="d-flex">
                                    <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                                    <input type="text" style="text-align:center;" v-model="id" @change="nextItem()" readonly>
                                    <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
                                </div>
                            </div>    
                        </div>

                        <div ref="rTabs" class="nav-tabs bg-white p-1">
                            <div class="nav-item" :class="tabInformacion == true ? 'active' : ''" @click="tabInformacion=true;tabValores=false;">Plan plurianual</div>
                            <div class="nav-item" :class="tabValores == true ? 'active' : ''" @click="tabValores=true;tabInformacion=false;">Valores por vigencia</div>
                        </div>

                        <div v-show="tabInformacion == true">
                            <div class="d-flex">
                                <div class="form-control w-25">
                                    <label class="form-label m-0" for="">Indicador producto<span class="text-danger fw-bolder">*</span></label>
                                    <input type="text" v-model="indicadorProductoId" @dblclick="modalIndicadorProducto=true;" class="colordobleclik" readonly>
                                </div>

                                <div class="form-control w-50">
                                    <label class="form-label m-0" for="">Código indicador producto</label>
                                    <input type="text" v-model="indicadorProductoCod" class="text-center" readonly>
                                </div>

                                <div class="form-control">
                                    <label class="form-label m-0" for="">Nombre indicador producto</label>
                                    <input type="text" v-model="indicadorProductoName" readonly>
                                </div>

                                <div class="form-control">
                                    <label class="form-label m-0" for="">Nombre personalizado</label>
                                    <input type="text" v-model="nombrePersonalizado" readonly>
                                </div>
                            </div>

                            <div class="d-flex">
                                <div class="form-control">
                                    <label class="form-label m-0" for="">Lineas estrategicas</label>
                                    <textarea v-model="lineasEstrategicas" readonly></textarea>
                                </div>

                                <div class="form-control w-25">
                                    <label class="form-label m-0" for="">Meta cuatrienio</label>
                                    <input type="text" v-model="metaCuatrienio" class="text-right" readonly>
                                </div>

                                <div class="form-control w-50">
                                    <label class="form-label m-0" for="">Tipo de acumulación<span class="text-danger fw-bolder">*</span></label>
                                    <select v-model="tipoAcumulacion">
                                        <option value="">Seleccione</option>
                                        <option value="acumulativo">Acumulativo</option>
                                        <option value="no acumulativo">No acumulativo</option>
                                    </select>
                                </div>
                            </div>

                            <div class="d-flex">
                                <div class="form-control">
                                    <label class="form-label m-0" for="">Valor producto o servicio {{vig01}}<span class="text-danger fw-bolder">*</span></label>
                                    <input type="number" v-model="valorProdServ01" class="text-right">
                                </div>

                                <div class="form-control">
                                    <label class="form-label m-0" for="">Valor producto o servicio {{vig02}}<span class="text-danger fw-bolder">*</span></label>
                                    <input type="number" v-model="valorProdServ02" class="text-right">
                                </div>

                                <div class="form-control">
                                    <label class="form-label m-0" for="">Valor producto o servicio {{vig03}}<span class="text-danger fw-bolder">*</span></label>
                                    <input type="number" v-model="valorProdServ03" class="text-right">
                                </div>

                                <div class="form-control">
                                    <label class="form-label m-0" for="">Valor producto o servicio {{vig04}}<span class="text-danger fw-bolder">*</span></label>
                                    <input type="number" v-model="valorProdServ04" class="text-right">
                                </div>
                            </div>

                            <div class="d-flex">
                                <div class="form-control w-25">
                                    <label class="form-label m-0" for="">BPIN</label>
                                    <div class="d-flex">
                                        <input type="number" v-model="txtBpin">
                                        <button type="button" @click="addBpin()" class="btn btn-primary">Agregar</button>
                                    </div>
                                </div>
                            </div>

                            <div class="w-25">
                                <div class="table-responsive" style="height: 25%;">
                                    <table class="table table-hover fw-normal">
                                        <tbody>
                                            <ul v-for="(bpin, index) in bpins">
                                                <li class="mb-0">{{bpin.bpin}}<button @click="delBpin(index)" class="btn btn-warning">X</button></li>
                                            </ul>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div v-show="tabValores == true">
                            <div class="table-responsive">
                                <table class="table table-hover fw-normal">
                                    <thead>
                                        <tr>
                                            <th class="text-center">Id</th>
                                            <th>Nombre fuente</th>
                                            <th class="text-right">Valor vigencia {{vig01}}</th>
                                            <th class="text-right">Valor vigencia {{vig02}}</th>
                                            <th class="text-right">Valor vigencia {{vig03}}</th>
                                            <th class="text-right">Valor vigencia {{vig04}}</th>
                                            <th class="text-right">Valor total fuente</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(fuente,index) in fuentes" :key="index">
                                            <td>{{fuente.id}}</td>
                                            <td>{{fuente.nombre}}</td>
                                            <td>
                                                <div class="form-number number-primary">
                                                    <span></span>
                                                    <input type="text" v-model="fuente.valor_01_format" @input="formatInputNumberArray('valor_01_format', 'valor_01', index)" class="text-right">
                                                </div>
                                            </td>
                                            <td>
                                                <div class="form-number number-primary">
                                                    <span></span>
                                                    <input type="text" v-model="fuente.valor_02_format" @input="formatInputNumberArray('valor_02_format', 'valor_02', index)" class="text-right">
                                                </div>
                                            </td>
                                            <td>
                                                <div class="form-number number-primary">
                                                    <span></span>
                                                    <input type="text" v-model="fuente.valor_03_format" @input="formatInputNumberArray('valor_03_format', 'valor_03', index)" class="text-right">
                                                </div>
                                            </td>
                                            <td>
                                                <div class="form-number number-primary">
                                                    <span></span>
                                                    <input type="text" v-model="fuente.valor_04_format" @input="formatInputNumberArray('valor_04_format', 'valor_04', index)" class="text-right">
                                                </div>
                                            </td>
                                            <td style="width: 150px; overflow: hidden;" class="text-right">{{viewFormatNumber(fuente.valor_total_fuente)}}</td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr class="fw-bold">
                                            <td class="text-right" colspan="2">Valor total vigencia:</td>
                                            <td class="text-right">{{viewFormatNumber(valor_total_01)}}</td>
                                            <td class="text-right">{{viewFormatNumber(valor_total_02)}}</td>
                                            <td class="text-right">{{viewFormatNumber(valor_total_03)}}</td>
                                            <td class="text-right">{{viewFormatNumber(valor_total_04)}}</td>
                                            <td class="text-right">{{viewFormatNumber(valor_total_fuente_vigencia)}}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>                       
                </div>

                <!-- modales -->
                <div v-show="modalIndicadorProducto" class="modal">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Indicador producto creados</h5>
                                <button type="button" @click="modalIndicadorProducto=false;" class="btn btn-close"><div></div><div></div></button>
                            </div>
                            <div class="modal-body">
                                <div class="d-flex flex-column">
                                    <div class="form-control m-0 mb-3">
                                        <input type="search" v-model="txtSearch" @keyup="searchData('modalIndicador')" placeholder="Busca id, código o nombre">
                                    </div>
                                </div>
                                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                                    <table class="table table-hover fw-normal">
                                        <thead>
                                            <tr>
                                                <th class="text-center">Id</th>
                                                <th>Nombre personalizado</th>
                                                <th>Código indicador</th>
                                                <th>Nombre indicador</th>
                                                <th>Meta cuatrienio</th>
                                                <th>Funcionario</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(ind,index) in indProductos" :key="index" @click="selectItem('selectIndicador', ind)">
                                                <td class="text-center">IP{{ind.id}}</td>
                                                <td>{{ind.nombre}}</td>
                                                <td>{{ind.codigo_indicador}}</td>
                                                <td>{{ind.nombre_producto}}</td>
                                                <td>{{ind.meta_cuatrienio}}</td>
                                                <td>{{ind.nombre_funcionario}}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
            </article>
        </section>

        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="planeacion/planIndicativo/js/planIndicativo_functions.js"></script>

	</body>
</html>
