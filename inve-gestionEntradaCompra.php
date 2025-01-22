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
		<title>:: IDEAL 10 - Almacén</title>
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
				<tr><script>barra_imagenes("inve");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>

		<form name="form2" method="post" action="">
			<section id="myapp" v-cloak >
                <div id="cargando" v-show="isLoading" class="loading" style="z-index: 10000;">
                    <span>Cargando...</span>
                </div>
				<nav>
					<table>
						<tr><?php menu_desplegable("inve");?></tr>
					</table>
                    <div class="bg-white group-btn p-1">
                        <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Nuevo</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                            </svg>
                        </button>
                        <button type="button" @click="save" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Guardar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path
                                    d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z">
                                </path>
                            </svg>
                        </button>
                        <button type="button" @click="window.location.href='inve-buscarGestionEntradaCompra'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Buscar</span>
                            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z">
                                </path>
                            </svg>
                        </button>
                        <button type="button" @click="mypop=window.open('inve-principal','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Nueva ventana</span>
                            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 -960 960 960">
                                <path
                                    d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                                </path>
                            </svg>
                        </button>
                        <button type="button" onclick="location.href='inve-menuEntradas'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
                        <div class="nav-item active" @click="showTab(1);selectMovimiento=1">Entrada por compra</div>
                        <div class="nav-item" @click="showTab(2);selectMovimiento=3">Reversar entrada por compra</div>
                    </div>
                    <!--CONTENIDO TABS-->
                    <div ref="rTabsContent" class="nav-tabs-content">
                        <div class="nav-content active">
                            <table class="inicio">
                                <tbody>
                                    <tr>
                                        <td class="titulos" colspan="9">.: Cabecera Documento</td>
                                    </tr>
                                    <tr>
                                        <td style="width:10%;">.: Consecutivo:</td>
                                        <td><input type="text" v-model="intConsecutivo" style="width:60%;text-align:center" disabled readonly></td>
                                        <td style="width:10%;">.: Fecha:</td>
                                        <td><input style="width:60%;" type="text" id="fechaInicial" name="fechaInicial" value="<?=date("d/m/Y")?>"  onKeyUp="return tabular(event,this)" id="fechaInicial" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaInicial');" class="colordobleclik" autocomplete="off" onChange=""  readonly></td>
                                        <td style="width:10%;">.: Vigencia:</td>
                                        <td>
                                            <select style="width:60%" v-model="selectVigencia" @change="getRegistros()">
                                                <option disabled selected>Seleccione</option>
                                                <option v-for="(v,index) in arrVigencias" :key="index" :value="v">{{ v }}</option>
                                            </select>
                                        </td>
                                        <td style="width:10%;">.: Descripción:</td>
                                        <td><textarea type="text" v-model="strDescripcion" style="width:100%"></textarea></td>
                                    </tr>
                                    <tr>
                                        <td class="titulos" colspan="9">.: Información registro</td>
                                    </tr>
                                    <tr>
                                        <td style="width:10%;">.: Registro presupuestal:</td>
                                        <td><input type="text" class="colordobleclik" v-model="objRegistro.consvigencia" readonly @dblclick="isModalRegistro = true;" style="width:60%"></td>
                                        <td style="width:10%;">.: Descripción registro:</td>
                                        <td><textarea v-model="objRegistro.detalle" rows="2" style="width:100%" readonly disabled></textarea></td>
                                        <td style="width:10%;">.: Valor:</td>
                                        <td><input type="text" v-model="objRegistro.valor" style="width:60%" readonly disabled></td>
                                    </tr>
                                    <tr>
                                        <td style="width:10%;">.: Centro de costos:</td>
                                        <td>
                                            <select style="width:60%" id="selectCosto" v-model="selectCostos" >
                                                <option disabled selected>Seleccione</option>
                                                <option v-for="centro in arrCentros" :key="centro.id_cc" :value="{id:centro.id_cc, text:centro.nombre}">{{ centro.id_cc }} - {{centro.nombre}}</option>
                                            </select>
                                        </td>
                                        <td style="width:10%;">.: Bodega:</td>
                                        <td>
                                            <select style="width:60%" id="selectBodega" v-model="selectBodegas">
                                                <option disabled selected>Seleccione</option>
                                                <option v-for="bodega in arrBodegas" :key="bodega.id_cc" :value="{id:bodega.id_cc, text:bodega.nombre}">{{ bodega.id_cc }} - {{bodega.nombre}}</option>
                                            </select>
                                        </td>
                                        <td style="width:10%;">.: Saldo:</td>
                                        <td><input type="text" v-model="saldo" style="width:60%" readonly disabled></td>
                                    </tr>
                                    <tr>
                                        <td class="titulos" colspan="9">.: Detalle artículos</td>
                                    </tr>
                                    <tr>
                                        <td style="width:10%;" >.: Código artículo:</td>
                                        <td><input type="text" class="colordobleclik" v-model="strBuscarCodArticulo"  @change="search(1,'cod_articulo')" @keyup.enter="search(1,'cod_articulo')" @dblclick="isModalArticulos = true" style="width:60%"></td>
                                        <td style="width:10%;">.: Nombre artículo:</td>
                                        <td ><textarea type="text" v-model="objArticulo.nombre" rows="1" style="width:100%" disabled readonly></textarea></td>
                                        <td style="width:10%;">.: Cantidad:</td>
                                        <td><input type="number" @change="validInteger(intCantidad)" v-model="intCantidad"style="width:60%"></td>
                                        <td style="width:10%;">.: Valor unitario:</td>
                                        <td><input type="number" v-model="intValor" style="width:60%"></td>
                                    </tr>
                                    <tr>
                                        <td style="width:10%;">.: Unidad de medida:</td>
                                        <td><input type="text" v-model="strMedida" disabled readonly style="width:60%"></td>
                                        <td style="width:10%;">.: Modelo:</td>
                                        <td><input type="text" v-model="strModelo" style="width:60%"></td>
                                        <td style="width:10%;">.: Marca:</td>
                                        <td><input type="text" v-model="strMarca" style="width:60%"></td>
                                        <td style="width:10%;">.: Serie:</td>
                                        <td>
                                            <input type="text" v-model="strSerie" style="width:60%">
                                        </td>
                                        <td>
                                            <input @click="addProducto" type="button" style="width:100%" class="btn btn-primary" value="Agregar producto">
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <div   class='subpantalla' style='height:30vh; width:100%; margin-top:0px;  overflow-x:hidden'>
                                <table class='inicio'>
                                    <thead>
                                        <tr>
                                            <th class="titulosnew00" style="width: 7.69%;">Código</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Nombre</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Bodega</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Centro</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Unidad</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Modelo</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Marca</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Serie</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Valor</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Cantidad</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Valor total</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Crédito</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Débito</th>
                                            <th class="titulosnew00" style="width: 7.69%;"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-if="arrProductos < 1">
                                            <td colspan="13" align="center">No hay articulos, por favor agrega al menos uno</td>
                                        </tr>
                                        <tr v-else  style="height:50px;" v-for="(producto,index) in arrProductos" :key="index" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                            <td style="text-align:center">{{ producto.codigo }}</td>
                                            <td style="text-align:center">{{ producto.nombre }}</td>
                                            <td style="text-align:center">{{ producto.obj_bodega.id}} - {{producto.obj_bodega.text}}</td>
                                            <td style="text-align:center">{{ producto.obj_centro.id}} - {{producto.obj_centro.text}}</td>
                                            <td style="text-align:center">{{ producto.unidad}}</td>
                                            <td style="text-align:center">{{ producto.modelo}}</td>
                                            <td style="text-align:center">{{ producto.marca}}</td>
                                            <td style="text-align:center">{{ producto.serie}}</td>
                                            <td style="text-align:center">{{formatNumero(producto.valor)}}</td>
                                            <td style="text-align:center">{{producto.cantidad}}</td>
                                            <td style="text-align:center">{{ formatNumero(producto.total)}}</td>
                                            <td style="text-align:center">{{producto.credito}}</td>
                                            <td style="text-align:center">{{producto.debito}}</td>
                                            <td style="text-align:center;"><img src="imagenes/eliminar.png" width="40px" height="40px" @click="delProducto(producto)"></td>
                                        </tr>
                                        <tr>
                                            <td colspan="10" align="right">Total:</td>
                                            <td align="center">{{formatNumero(total)}}</td>
                                            <td align="right">Saldo:</td>
                                            <td align="center">{{formatNumero(saldo)}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="nav-content">
                            <table class="inicio">
                                <tbody>
                                    <tr>
                                        <td class="titulos" colspan="9">.: Cabecera Documento</td>
                                    </tr>
                                    <tr>
                                        <td style="width:10%;">.: Consecutivo:</td>
                                        <td><input type="text" v-model="intRevConsecutivo" style="width:60%;text-align:center;" disabled readonly></td>
                                        <td style="width:10%;">.: Fecha:</td>
                                        <td><input style="width:60%;" type="text" name="fechaR" value="<?=date("d/m/Y")?>"  onKeyUp="return tabular(event,this)" id="fechaR" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaR');" class="colordobleclik" autocomplete="off" onChange=""  readonly></td>
                                        <td style="width:10%;">.: Motivo de reversión:</td>
                                        <td><textarea type="text" v-model="strRevDescripcion" style="width:100%"></textarea></td>
                                    </tr>
                                    <tr>
                                        <td class="titulos" colspan="9">.: Información compra</td>
                                    </tr>
                                    <tr>
                                        <td style="width:10%;">.: Nro Documento:</td>
                                        <td><input type="text" v-model="objDocumento.consec" style="width:60%" class="colordobleclik" @dblclick="isModalDocumento = true;" readonly></td>
                                        <td colspan="7"><textarea type="text" readonly disabled v-model="objDocumento.nombre" style="width:100%"></textarea></td>
                                    </tr>
                                </tbody>
                            </table>
                            <div   class='subpantalla' style='height:30vh; width:100%; margin-top:0px;  overflow-x:hidden'>
                                <table class='inicio' align='center'>
                                    <tbody>
                                        <tr>
                                            <td colspan='13' class='titulos'>.: Detalles:</td>
                                        </tr>
                                    </tbody>
                                </table>
                                <table v-show="this.objDocumento.consec > 0" class='inicio'>
                                    <thead>
                                        <tr>
                                            <th class="titulosnew00" style="width: 7.69%;">Código</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Nombre</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Bodega</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Centro</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Unidad</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Modelo</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Marca</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Serie</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Valor</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Cantidad</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Valor total</th>
                                            <th class="titulosnew00" style="width: 7.69%;">Crédito</th>
                                            <th class="titulosnew00" style="width: 11.69%;">Débito</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr style="height:50px;" v-for="(producto,index) in arrRevProductos" :key="index" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                            <td style="text-align:center">{{ producto.codigo }}</td>
                                            <td style="text-align:center">{{ producto.nombre }}</td>
                                            <td style="text-align:center">{{ producto.bodega}} - {{producto.bodega_nombre}}</td>
                                            <td style="text-align:center">{{ producto.centro}} - {{producto.cc_nombre}}</td>
                                            <td style="text-align:center">{{ producto.unidad}}</td>
                                            <td style="text-align:center">{{ producto.modelo}}</td>
                                            <td style="text-align:center">{{ producto.marca}}</td>
                                            <td style="text-align:center">{{ producto.serie}}</td>
                                            <td style="text-align:center">{{formatNumero(producto.valor)}}</td>
                                            <td style="text-align:center">{{producto.cantidad}}</td>
                                            <td style="text-align:center">{{ formatNumero(producto.total)}}</td>
                                            <td style="text-align:center">{{producto.credito}}</td>
                                            <td style="text-align:center">{{producto.debito}}</td>
                                        </tr>
                                        <tr>
                                            <td colspan="10" align="right">Total:</td>
                                            <td align="center">{{formatNumero(objDocumento.valortotal)}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
				</article>
                <!--MODALES-->
                <div v-show="isModalArticulos">
                    <transition name="modal">
                        <div class="modal-mask">
                            <div class="modal-wrapper">
                                <div class="modal-container">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos" colspan="2" >.: Artículos</td>
                                            <td class="cerrar" style="width:7%" @click="isModalArticulos = false">Cerrar</td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <input type="search" v-model="strSearch" @keyup="search(1,'articulo')" placeholder="Buscar por código o nombre" style="width: 100%;">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="titulos" colspan="3" >.: Resultados de búsqueda</td>
                                        </tr>
                                        <tr>
                                            <td>Total: {{intResults}}</td>
                                        </tr>
                                    </table>
                                    <table class='tablamv'>
                                        <thead>
                                            <th style="width:20%"class="titulosnew00" >Código</th>
                                            <th align="start" class="titulosnew00">Nombre</th>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrArticulos" @click="selectItem(data,'articulo');isModalArticulos = false"  :key="index" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                                <td align="center" style="width:20%">{{ data.codigo_articulo}}</td>
                                                <td >{{ data.nombre}}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <div  v-if="arrArticulos !=''" class="inicio">
                                        <p style="text-align:center">Página {{ intPage }} de {{ intTotalPages }}</p>
                                        <ul style="list-style:none; padding:0;display:flex;justify-content: center;align-items:center">
                                            <li v-show="intPage > 1" @click="search(intPage = 1)" style="cursor:pointer;padding:4px 10px;background:#fff; border:1px solid #39c"><< </li>
                                            <li v-show="intPage > 1" @click="search(--intPage)" style="cursor:pointer;padding:4px 10px;background:#fff; border:1px solid #39c" ><</li>
                                            <li v-show="intPage < intTotalPages" @click="search(++intPage)" style="cursor:pointer;padding:4px 10px;background:#fff; border:1px solid #39c" >></li>
                                            <li v-show="intPage < intTotalPages" @click="search(intPage = intTotalPages)" style="cursor:pointer;padding:4px 10px;background:#fff; border:1px solid #39c">>></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </transition>
                </div>

                <div v-show="isModalRegistro">
                    <transition name="modal">
                        <div class="modal-mask">
                            <div class="modal-wrapper">
                                <div class="modal-container">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos" colspan="2" >.: Documentos</td>
                                            <td class="cerrar" style="width:7%" @click="isModalRegistro = false">Cerrar</td>
                                        </tr>
                                    </table>
                                    <table class='tablamv'>
                                        <thead>
                                            <tr>
                                                <th style="width:10%" class="titulosnew00" >Rp</th>
                                                <th style="width:10%" class="titulosnew00" >Fecha</th>
                                                <th style="width:60%" class="titulosnew00" >Detalle</th>
                                                <th style="width:20%" class="titulosnew00" >Valor</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrRegistros" @click="selectItem(data,'registro');isModalRegistro = false"  :key="index" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                                <td align="center" style="width:10%">{{data.consvigencia}}</td>
                                                <td align="center" style="width:10%">{{data.fecha}}</td>
                                                <td style="width:60%">{{data.detalle}}</td>
                                                <td align="right" style="width:20%">{{formatNumero(data.valor)}}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </transition>
                </div>
                <div v-show="isModalDocumento">
                    <transition name="modal">
                        <div class="modal-mask">
                            <div class="modal-wrapper">
                                <div class="modal-container">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos" colspan="2" >.: Documentos</td>
                                            <td class="cerrar" style="width:7%" @click="isModalDocumento = false">Cerrar</td>
                                        </tr>
                                    </table>
                                    <table class='tablamv'>
                                        <thead>
                                            <tr>
                                                <th style="width:20%" class="titulosnew00" >Código</th>
                                                <th style="width:60%" class="titulosnew00" >Nombre</th>
                                                <th style="width:20%" class="titulosnew00" >Fecha registro</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrDocumentos" @click="selectItem(data,'documento');isModalDocumento = false"  :key="index" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                                <td align="center" style="width:20%">{{data.consec}}</td>
                                                <td align="left" style="width:60%">{{data.nombre}}</td>
                                                <td align="center" style="width:20%">{{data.fecha}}</td>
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
		<script type="module" src="almacen/EntradaCompra/crear/inve-gestionEntradaCompra.js?<?= date('d_m_Y_h_i_s');?>"></script>

	</body>
</html>
