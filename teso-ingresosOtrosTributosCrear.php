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
                        <tr>
							<td colspan="3" class="cinta">
                                <img src="imagenes/add2.png"  class="mgbt" title="Nuevo">
								<img @click="" src="imagenes/guarda.png"   title="Guardar"  class="mgbt">
								<img src="imagenes/busca.png" @click="window.location.href='teso-ingresosOtrosTributosBuscar.php'"   class="mgbt" title="Buscar">
								<img src="imagenes/nv.png" @click="mypop=window.open('teso-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
                                <a href="teso-ingresosOtrosTributosBuscar.php"  class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
							</td>
						</tr>
					</table>
				</nav>
				<article>
                    <table class="inicio">
                        <tbody>
                            <tr>
                                <td>
                                    <select style="width:17%" v-model="selectTipo" >
                                        <option value="1" selected>Agregar ingreso</option>
                                        <option value="2">Agregar fuente</option>
                                    </select>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div v-show="selectTipo == 1">
                        <table class="inicio">
                            <tbody>
                                <tr>
                                    <td class="titulos" colspan="9">.: Agregar ingreso</td>
                                </tr>
                                <tr>
                                    <td>.: Código:</td>
                                    <td><input type="text"  style="width:100%;text-align:center" v-model="intIdConsecutivo" disabled readonly></td>
                                    <td >.: Nombre ingreso:</td>
                                    <td><input style="width:100%;" type="text"></td>
                                    <td >.: Precio Venta:</td>
                                    <td><input style="width:100%;" type="text"></td>
                                    <td>.: Terceros:</td>
                                    <td>
                                        <select style="width:100%" v-model="selectTerceros">
                                            <option value="1" >Si</option>
                                            <option value="2" selected>No</option>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="width:10%;">.: Tipo:</td>
                                    <td>
                                        <select style="width:100%" v-model="selectSimple">
                                            <option value="S" selected>Simple</option>
                                            <option value="C">Compuesto</option>
                                        </select>
                                    </td>
                                    <td style="width:10%;" v-show="selectTerceros == 1">.: Destino:</td>
                                    <td v-show="selectTerceros == 1">
                                        <select style="width:100%">
                                            <option disabled selected >Seleccione</option>
                                            <option value="D" >Departamental</option>
                                            <option value="N">Nacional</option>
                                            <option value="M">Municipal</option>
                                        </select>
                                    </td>
                                    <td style="width:10%;">.: Tipo ingreso:</td>
                                    <td>
                                        <select style="width:100%">
                                            <option disabled selected>Seleccione</option>
                                            <option value="normal">Normal</option>
                                            <option value="sgr">SGR</option>
                                            <option value="sgp">SGP</option>
                                            <option value="salud">Salud ssf</option>
                                            <option value="educacion">Educacion ssf</option>
                                        </select>
                                    </td>
                                    <td style="width:10%;">.: Contabilizar liquidación:</td>
                                    <td>
                                        <select style="width:100%">
                                            <option value="S" selected>Si</option>
                                            <option value="N">No</option>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="titulos" colspan="9">.: Detalle ingreso</td>
                                </tr>
                                <tr>
                                    <td style="width:10%;">.: Concepto contable:</td>
                                    <td>
                                        <select style="width:100%" v-model="selectConcepto">
                                            <option disabled selected>Seleccione</option>
                                            <option v-for="data in arrConceptos" :key="data.codigo" :value="data.codigo">{{ data.codigo+"-"+data.tipo+"-"+data.nombre}}</option>
                                        </select>
                                    </td>
                                    <td v-show="selectTerceros == 2" style="width:10%;">.: Cuenta presupuestal:</td>
                                    <td v-show="selectTerceros == 2"><input type="text" class="colordobleclik" @dblclick="isModal=true" readonly  style="width:100%"></td>
                                    <td v-show="selectTerceros == 2" colspan="2"><input style="width:100%;" type="text"></td>
                                    <td style="width:10%;">.: Porcentaje:</td>
                                    <td><input type="number" style="width:100%"></td>
                                </tr>
                                <tr v-show="selectSimple == 'C'" style="height:10px;"><td></td></tr>
                                <tr v-show="selectSimple == 'C'">
                                    <td colspan="9" align="center"><input @click="addProducto" type="button" style="width:30%" class="btn btn-primary" value="Agregar"></td>
                                </tr>
                            </tbody>
                        </table>
                        <div v-show="selectSimple == 'C'"  class='subpantalla' style='height:50vh; width:100%; margin-top:0px;  overflow-x:hidden'>
                            <table class='inicio' align='center'>
                                <tbody>
                                    <tr>
                                        <td colspan='13' class='titulos'>.: Detalles:</td>
                                    </tr>
                                </tbody>
                            </table>
                            <table class='inicio'>
                                <thead>
                                    <tr>
                                        <th class="titulosnew00" style="width: 7.69%;">Cuenta</th>
                                        <th class="titulosnew00" style="width: 7.69%;">Nombre cuenta</th>
                                        <th class="titulosnew00" style="width: 7.69%;">Concepto</th>
                                        <th class="titulosnew00" style="width: 7.69%;">Cuenta clasificadora</th>
                                        <th class="titulosnew00" style="width: 7.69%;">Porcentaje</th>
                                        <th class="titulosnew00" style="width: 7.69%;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr >
                                        <td colspan="13" align="center">No hay articulos, por favor agrega al menos uno</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div v-show="selectTipo == 2">
                        <table class="inicio">
                            <tbody>
                                <tr>
                                    <td class="titulos" colspan="9">.: Agregar fuente</td>
                                </tr>
                            </tbody>
                        </table>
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
                                                <th style="width:5%" class="titulosnew00" >Item</th>
                                                <th style="width:25%" class="titulosnew00" >Cuenta</th>
                                                <th style="width:55%" class="titulosnew00" >Descripción</th>
                                                <th style="width:10%" class="titulosnew00" >Tipo</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(data,index) in arrModalCuentas" @click=""  :key="index" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                                <td align="center" style="width:5%">{{ index+1}}</td>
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
			</section>
		</form>

		<script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
		<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="tesoreria/otros_tributos/crear/teso-ingresosOtrosTributosCrear.js?<?= date('d_m_Y_h_i_s');?>"></script>

	</body>
</html>
