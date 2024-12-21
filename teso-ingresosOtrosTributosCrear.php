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
        <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
        <script type="text/javascript" src="css/programas.js"></script>
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>

        <style>
            .checkbox-wrapper-31:hover .check {
                stroke-dashoffset: 0;
            }

            .checkbox-wrapper-31 {
                position: relative;
                display: inline-block;
                width: 40px;
                height: 40px;
            }
            .checkbox-wrapper-31 .background {
                fill: #ccc;
                transition: ease all 0.6s;
                -webkit-transition: ease all 0.6s;
            }
            .checkbox-wrapper-31 .stroke {
                fill: none;
                stroke: #fff;
                stroke-miterlimit: 10;
                stroke-width: 2px;
                stroke-dashoffset: 100;
                stroke-dasharray: 100;
                transition: ease all 0.6s;
                -webkit-transition: ease all 0.6s;
            }
            .checkbox-wrapper-31 .check {
                fill: none;
                stroke: #fff;
                stroke-linecap: round;
                stroke-linejoin: round;
                stroke-width: 2px;
                stroke-dashoffset: 22;
                stroke-dasharray: 22;
                transition: ease all 0.6s;
                -webkit-transition: ease all 0.6s;
            }
            .checkbox-wrapper-31 input[type=checkbox] {
                position: absolute;
                width: 100%;
                height: 100%;
                left: 0;
                top: 0;
                margin: 0;
                opacity: 0;
                -appearance: none;
            }
            .checkbox-wrapper-31 input[type=checkbox]:hover {
                cursor: pointer;
            }
            .checkbox-wrapper-31 input[type=checkbox]:checked + svg .background {
                fill: #6cbe45;
            }
            .checkbox-wrapper-31 input[type=checkbox]:checked + svg .stroke {
                stroke-dashoffset: 0;
            }
            .checkbox-wrapper-31 input[type=checkbox]:checked + svg .check {
                stroke-dashoffset: 0;
            }
            .nav-tabs{
                display: flex;
                align-items: center;
                font-size: 14px;
            }
            .nav-item{
                padding: 5px;
                border-radius: 5px;
                background-color: #99ddff;
                color:#000;
                cursor: pointer;
                margin: 4px 4px 10px 0;
                font-weight: bold;
            }
            .nav-item.active{
                color:#fff;
                background-color: #3399cc;
            }
            .nav-content{
                display: none;
            }
            .nav-content.active{
                display: block;
            }
        </style>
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
					</table>
                    <div class="bg-white group-btn p-1">
                        <button type="button" @click="window.location.href='teso-ingresosOtrosTributosCrear'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Nuevo</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                            </svg>
                        </button>
                        <button type="button" @click="save()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Guardar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path
                                    d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z">
                                </path>
                            </svg>
                        </button>
                        <button type="button" @click="window.location.href='teso-ingresosOtrosTributosBuscar'"  class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Buscar</span>
                            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 -960 960 960">
                                <path
                                    d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z">
                                </path>
                            </svg>
                        </button>
                        <button type="button" onclick="mypop=window.open('teso-principal','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Nueva ventana</span>
                            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 -960 960 960">
                                <path
                                    d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                                </path>
                            </svg>
                        </button>
                        <button type="button" @click="window.location.href='teso-ingresosOtrosTributosBuscar'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                            <span>Atras</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path
                                    d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z">
                                </path>
                            </svg>
                        </button>
                    </div>
				</nav>
				<article>
                    <!--TABS-->
                    <div ref="rTabs" class="nav-tabs inicio">
                        <div class="nav-item active" @click="showTab(1)">Ingresos</div>
                        <div v-show="selectSimple == 'S'" class="nav-item" @click="showTab(2)">Fuentes</div>
                    </div>
                    <!--CONTENIDO TABS-->
                    <div ref="rTabsContent" class="nav-tabs-content">
                        <div class="nav-content active">
                            <div >
                                <table class="inicio">
                                    <tbody>
                                        <tr>
                                            <td class="titulos" colspan="12">.: Agregar ingreso</td>
                                        </tr>
                                        <tr>
                                            <td style="width:5%">.: Código:</td>
                                            <td style="width:10%"><input type="text"  style="width:100%;text-align:center" v-model="intIdConsecutivo" disabled readonly></td>
                                            <td style="width:10%">.: Nombre ingreso:</td>
                                            <td style="width:20%"><input style="width:100%;" type="text" v-model="strNombre"></td>
                                            <td style="width:10%">.: Precio Venta:</td>
                                            <td style="width:10%"><input style="width:100%;" type="number" v-model="intPrecio"></td>
                                            <td style="width:10%">.: Terceros:</td>
                                            <td style="width:15%">
                                                <select style="width:100%" v-model="selectTerceros">
                                                    <option value="1" >Si</option>
                                                    <option value="2" selected>No</option>
                                                </select>
                                            </td>
                                        </tr>

                                        <tr>
                                            <td>.: Tipo:</td>
                                            <td>
                                                <select style="width:100%" v-model="selectSimple">
                                                    <option value="S" selected>Simple</option>
                                                    <option value="C">Compuesto</option>
                                                </select>
                                            </td>
                                            <td>.: Destino:</td>
                                            <td>
                                                <select style="width:100%" v-model="selectDestino">
                                                    <option value="" selected>Otros</option>
                                                    <option value="D" selected>Departamental</option>
                                                    <option value="N">Nacional</option>
                                                    <option value="M">Municipal</option>
                                                </select>
                                            </td>
                                            <td>.: Tipo ingreso:</td>
                                            <td>
                                                <select style="width:100%" v-model="selectTipoIngreso">
                                                    <option value="" selected>Otro</option>
                                                    <option value="normal" selected>Normal</option>
                                                    <option value="sgr">SGR</option>
                                                    <option value="sgp">SGP</option>
                                                    <option value="salud">Salud ssf</option>
                                                    <option value="educacion">Educacion ssf</option>
                                                </select>
                                            </td>
                                            <td>.: Contabilizar liquidación:</td>
                                            <td>
                                                <select style="width:100%" v-model="selectContabilizar">
                                                    <option value="S" selected>Si</option>
                                                    <option value="N">No</option>
                                                </select>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="titulos" colspan="9">.: Detalle ingreso</td>
                                        </tr>
                                        <tr>
                                            <td>.: Concepto contable:</td>
                                            <td colspan="2">
                                                <select style="width:100%" v-model="selectConcepto">
                                                    <option disabled selected>Seleccione</option>
                                                    <option v-for="(data,index) in arrConceptos" :key="index" :value="data.codigo+'-'+data.nombre">
                                                        {{ data.codigo+"-"+data.nombre}}
                                                    </option>
                                                </select>
                                            </td>
                                            <td v-show="selectTerceros == 2">.: ¿Afecta presupuesto?</td>
                                            <td v-show="selectTerceros == 2">
                                                <select style="width:100%" v-model="selectIsPresupuesto" @change="afectaPresupuesto">
                                                    <option value="1">No</option>
                                                    <option value="2">Si</option>
                                                </select>
                                            </td>
                                            <td v-show="selectIsPresupuesto == 2 && selectTerceros == 2">.: Cuenta presupuestal:</td>
                                            <td v-show="selectIsPresupuesto == 2 && selectTerceros == 2">
                                                <input type="text" class="colordobleclik" v-model="objCuenta.codigo" @dblclick="isModal=true" readonly  style="width:100%">
                                            </td>
                                            <td v-show="selectIsPresupuesto == 2 && selectTerceros == 2" colspan="4" >
                                                <input disabled readonly style="width:100%;" v-model="objCuenta.nombre" type="text">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td v-show="intType == 1 && selectIsPresupuesto == 2 && selectTerceros == 2" style="width:10%;">.: CUIN:</td>
                                            <td v-show="intType == 1 && selectIsPresupuesto == 2 && selectTerceros == 2"><input type="text" class="colordobleclik" v-model="objCuin.codigo" @dblclick="isModalCuin=true" readonly  style="width:100%"></td>
                                            <td v-show="intType == 1 && selectIsPresupuesto == 2 && selectTerceros == 2" colspan="2" ><input disabled readonly style="width:100%;" v-model="objCuin.nombre" type="text"></td>

                                            <td v-show="intType == 2 && selectIsPresupuesto == 2 && selectTerceros == 2" style="width:10%;">.: Bienes transportables:</td>
                                            <td v-show="intType == 2 && selectIsPresupuesto == 2 && selectTerceros == 2"><input type="text" class="colordobleclik" v-model="objBienes.codigo" @dblclick="isModalBienes=true" readonly  style="width:100%"></td>
                                            <td v-show="intType == 2 && selectIsPresupuesto == 2 && selectTerceros == 2" colspan="2" ><input disabled readonly style="width:100%;" v-model="objBienes.nombre" type="text"></td>

                                            <td v-show="intType == 3 && selectIsPresupuesto == 2 && selectTerceros == 2" style="width:10%;">.: Servicios:</td>
                                            <td v-show="intType == 3 && selectIsPresupuesto == 2 && selectTerceros == 2"><input type="text" class="colordobleclik" v-model="objServicio.codigo" @dblclick="isModalServicios=true" readonly  style="width:100%"></td>
                                            <td v-show="intType == 3 && selectIsPresupuesto == 2 && selectTerceros == 2" colspan="2" ><input disabled readonly style="width:100%;" v-model="objServicio.nombre" type="text"></td>

                                            <td style="width:10%;">.: Porcentaje:</td>

                                            <td><input type="number" v-model="intPorcentaje" style="width:100%"></td>

                                            <td v-show="selectSimple == 'C'">.: Fuente:</td>
                                            <td v-show="selectSimple == 'C'">
                                                <input type="text" class="colordobleclik" v-model="objFuenteComp.codigo" @dblclick="isModalFuenteComp=true" readonly  style="width:100%">
                                            </td>
                                            <td v-show="selectSimple == 'C'" colspan="2">
                                                <input style="width:100%;" v-model="objFuenteComp.nombre" type="text" disabled readonly>
                                            </td>

                                            <td v-show="selectSimple == 'C'"><input @click="add" type="button" style="width:100%" class="btn btn-primary" value="Agregar"></td>
                                        </tr>
                                    </tbody>
                                </table>
                                <div v-show="selectSimple == 'C'"  class='subpantalla' style='height:30vh; width:100%; margin-top:0px;  overflow-x:hidden'>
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
                                                <th class="titulosnew00" style="width: 20.6%;">Cuenta CCPET</th>
                                                <th class="titulosnew00" style="width: 20.6%;">Fuente</th>
                                                <th class="titulosnew00" style="width: 20.6%;">Concepto</th>
                                                <th class="titulosnew00" style="width: 16.6%;">Cuenta clasificadora</th>
                                                <th class="titulosnew00" style="width: 16.6%;">Porcentaje</th>
                                                <th class="titulosnew00" style="width: 5.6%;"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr align='center' style="height:50px;" v-for="(data,index) in arrDetalleIngreso" :key="index" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                                <td>{{ data.cuenta }} - {{ data.nombre_cuenta }}</td>
                                                <td>{{ data.fuente }} - {{ data.nombre_fuente }}</td>
                                                <td>{{ data.concepto }}</td>
                                                <td>{{ data.cuenta_clasificadora }}</td>
                                                <td>{{ data.porcentaje }}%</td>
                                                <td style="text-align:center;"><img src="imagenes/eliminar.png" width="40px" height="40px" @click="del(index)"></td>
                                            </tr>
                                        </tbody>
                                    </table>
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
                <div v-show="isModalFuenteComp">
                    <transition name="modal">
                        <div class="modal-mask">
                            <div class="modal-wrapper">
                                <div class="modal-container">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos" colspan="2" >.: Buscar fuente</td>
                                            <td class="cerrar" style="width:7%" @click="isModalFuenteComp = false">Cerrar</td>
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
                                            <tr v-for="(data,index) in arrModalFuente" @click="selectItem(data,'fuenteComp');isModalFuenteComp=false;"  :key="index" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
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
		<script type="module" src="tesoreria/otros_tributos/crear/teso-ingresosOtrosTributosCrear.js?<?= date('d_m_Y_h_i_s');?>"></script>

	</body>
</html>
