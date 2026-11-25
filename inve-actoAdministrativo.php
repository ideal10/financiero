<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("w", "inve-menuactos.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang=es>

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 SAS - Almacen</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
    <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
    <script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>

    <style>
        input[type=number]::-webkit-inner-spin-button,
        input[type=number]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        input[type=number] {
            text-align: right;
            box-sizing: border-box;
            font: 120% sans-serif;
            /* width: 100% !important; */
        }

        [v-cloak] {
            display: none;
        }

        .centrarSelect {

            height: 30px !important;
            text-align-last: center !important;
        }

        .aumentarTamaño {

            font-size: 15px;
        }

        .tamano01 {
            text-align: center !important;
        }

        SELECT {
            font-size: 11px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji";
            font-weight: bold;
            outline: none;
            border-radius: 3px;
            border: 1px solid rgba(0, 0, 0, 0.2);
            color: 222;
            /* background-color:#AAC7B6; */
        }

        option {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji";
            font-size: 10px;
            color: 333;
            /* background-color:#eee; */
            color: #222;
        }
    </style>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'inve']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'inve']); ?>

    <form name="form2" method="post" action="">
        <section id="myapp" v-cloak>
            <nav>
                <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
                	<div class="d-flex">
                    <button type="button" v-on:click="location.href='inve-actoAdministrativo'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Nuevo</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                        </svg>
                    </button>
                    <button type="button" @click="guardar" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Guardar</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path
                                d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z">
                            </path>
                        </svg>
                    </button>
                    <button type="button" v-on:click="location.href='inve-buscaActoAdministrativo'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
                    <button type="button" onclick="location.href='inve-menuactos'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                        <span>Atrás</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                            <path
                                d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z">
                            </path>
                        </svg>
                    </button>
                </div>
                	<?php getTemplateLegacy('legacyMenuSearch'); ?>
                </div>
            </nav>

            <article>
                <div>
                    <table class="inicio">
                        <tr>
                            <td class="titulos" colspan="8">.: Acto administrativo</td>
                            <td class="cerrar" style="width:4%" onClick="location.href='inve-principal.php'">Cerrar</td>
                        </tr>

                        <tr>
                            <td class="textonew01" style="width:3.5cm;">.: Tipo de acto:</td>
                            <td>
                                <select style="width: 25%; font-size: 10px; margin-top:4px" v-model="movimiento" @change="buscaConsecutivo(movimiento)">
                                    <option v-bind:value="104">Acto administrativo por ajuste</option>
                                    <option v-bind:value="107">Acto administrativo por donación</option>
                                </select>
                            </td>
                        </tr>
                    </table>
                </div>

                <div>
                    <table class="inicio">
                        <tr>
                            <td class="titulos" colspan="12">.: Cabecera de acto administrativo</td>
                        </tr>

                        <tr>
                            <td class="textonew01" style="width:3.5cm;">.: Consecutivo:</td>
                            <td style="width: 11%;">
                                <input type="text" v-model="consecutivo" style="text-align: center;" readonly>
                            </td>

                            <td class="textonew01" style="width:2.5cm;">.: Fecha:</td>
                            <td style="width: 11%;">
                                <input type="text" name="fechaRegistro" value="<?php echo $_POST['fechaRegistro'] ?>" onKeyUp="return tabular(event,this)" id="fechaRegistro" title="DD/MM/YYYY" onclick="displayCalendarFor('fechaRegistro');" class="colordobleclik" autocomplete="off" onChange="" readonly>
                            </td>

                            <td class="textonew01" style="width:3.5cm;">.: Motivo:</td>
                            <td colspan="2">
                                <textarea v-model="motivo" style="width:100%"></textarea>
                            </td>
                        </tr>

                        <tr>
                            <td class="textonew01" style="width:3.5cm;">.: Ciudad:</td>
                            <td style="width: 11%;">
                                <input type="text" v-model="ciudad">
                            </td>

                            <td class="textonew01" style="width:3.5cm;">.: Lugar fisico:</td>
                            <td style="width: 11%;">
                                <input type="text" v-model="lugar">
                            </td>

                            <td class="textonew01" style="width:3.5cm;">.: Tercero:</td>
                            <td style="width: 11%;">
                                <input type="text" v-model="tercero" @dblclick="despliegaModalTerceros" class="colordobleclik" readonly>
                            </td>

                            <td>
                                <input type="text" v-model="nomTercero" style="width:100%" readonly>
                            </td>
                        </tr>

                        <tr>
                            <td class="textonew01" style="width:3.5cm;">.: Descripción:</td>
                            <td colspan="6">
                                <textarea v-model="descripcion" style="width:100%"></textarea>
                            </td>
                        </tr>
                    </table>

                    <table class="inicio">
                        <tr>
                            <td class="titulos2" colspan="12">Información de articulo: </td>
                        </tr>

                        <tr>
                            <td class="textonew01" style="width:3.5cm;">.: Articulo: </td>
                            <td style="width: 11%;">
                                <input type="text" v-model="codArticulo" @dblclick="despliegaModalArticulos" class="colordobleclik" readonly>
                            </td>
                            <td colspan="4">
                                <input type="text" v-model="nomArticulo" style="width: 98%;" readonly>
                            </td>

                            <td class="textonew01" style="width:3.5cm;">.: Unidad de medida:</td>
                            <td style="width: 11%;">
                                <input type="text" v-model="unidadMedida" style="text-align: center;" readonly>
                            </td>
                        </tr>

                        <tr>
                            <td class="textonew01" style="width:3.5cm;">.: Bodega:</td>
                            <td style="width: 11%;">
                                <select style="width: 93%; font-size: 10px; margin-top:4px" v-model="bodega">
                                    <option value="">Seleccionar bodega</option>
                                    <option v-for="bodegas in bodegas" v-bind:value="bodegas[0]">
                                        {{ bodegas[0] }} - {{ bodegas[1] }}
                                    </option>
                                </select>
                            </td>

                            <td class="textonew01" style="width:3.5cm;">.: Centro de costos:</td>
                            <td style="width: 11%;">
                                <select style="width: 93%; font-size: 10px; margin-top:4px" v-model="cc">
                                    <option value="">Seleccionar centro costo</option>
                                    <option v-for="centroCosto in centrocostos" v-bind:value="centroCosto[0]">
                                        {{ centroCosto[0] }} - {{ centroCosto[1] }}
                                    </option>
                                </select>
                            </td>

                            <td class="textonew01" style="width:3.5cm;">.: Estado:</td>
                            <td style="width: 11%;">
                                <select v-model="estadoArticulo" style="width: 90%; font-size: 10px; margin-top:4px">
                                    <option value="">Seleccionar estado</option>
                                    <option value="Nuevo">Nuevo</option>
                                    <option value="Usado">Usado</option>
                                </select>
                            </td>
                        </tr>

                        <tr>
                            <td class="textonew01" style="width:3.5cm;">.: Cantidad:</td>
                            <td style="width: 11%;">
                                <input type="number" v-model="cantidad" style="text-align: center;" @change="validaCantidad(cantidad)">
                            </td>

                            <td class="textonew01" style="width:3.5cm;">.: Valor unidad: </td>
                            <td style="width: 11%;">
                                <input type="number" v-model="valorUnidad" style="text-align: center;" @change="validaValorUnidad(valorUnidad)">
                            </td>
                            <td style="text-align: center;">
                                {{ formatonumero(valorUnidad) }}
                            </td>

                            <td class="textonew01" style="width:3.5cm;">.: Valor total: </td>
                            <td style="width: 11%;">
                                <input type="text" v-model="formatonumero(valorTotal)" style="text-align: center;" readonly>
                            </td>

                            <td>
                                <input type="button" class="btn btn-primary" value="Agregar Articulo" @click="agregaArticulo">
                            </td>
                        </tr>
                    </table>

                    <div class="subpantalla" style='height:33vh; width:100%; overflow-x:hidden; resize: vertical;'>
                        <table>
                            <thead>
                                <tr>
                                    <th width="6%" class="titulosnew00">Bodega</th>
                                    <th width="6%" class="titulosnew00">Centro costos</th>
                                    <th width="10%" class="titulosnew00">Articulo</th>
                                    <th width="25%" class="titulosnew00">Nombre articulo</th>
                                    <th width="10%" class="titulosnew00">Unidad medida</th>
                                    <th width="5%" class="titulosnew00">Estado</th>
                                    <th width="10%" class="titulosnew00">Cantidad</th>
                                    <th width="10%" class="titulosnew00">Valor unitario</th>
                                    <th width="10%" class="titulosnew00">Valor total</th>
                                    <th width="6%" class="titulosnew00">Eliminar</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr v-for="(articulo,index) in listaArticulos" v-bind:class="(index % 2 ? 'saludo1a' : 'saludo2')" style="font: 100% sans-serif;">
                                    <td style="text-align:center; width:6%;">{{ articulo[0] }}</td>
                                    <td style="text-align:center; width:6%;">{{ articulo[1] }}</td>
                                    <td style="text-align:center; width:10%;">{{ articulo[2] }}</td>
                                    <td style="text-align:center; width:25%;">{{ articulo[3] }}</td>
                                    <td style="text-align:center; width:10%;">{{ articulo[4] }}</td>
                                    <td style="text-align:center; width:5%;">{{ articulo[5] }}</td>
                                    <td style="text-align:center; width:10%;">{{ articulo[6] }}</td>
                                    <td style="text-align:center; width:10%;">{{ formatonumero(articulo[7]) }}</td>
                                    <td style="text-align:center; width:10%;">{{ formatonumero(articulo[8]) }}</td>
                                    <td style="text-align:center; width:6%;"><img src="imagenes/eliminar.png" width="40px" height="40px" @click="eliminarArticuloAgregado(articulo)"></td>
                                </tr>
                                <tr>
                                    <td class="titulosnew00" style="text-align:right;" colspan="8">Total: </td>
                                    <td style="text-align:center;">{{ formatonumero(totalValores) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="cargando" v-if="loading" class="loading">
                    <span>Cargando...</span>
                </div>

                <div v-show="showArticulos">
                    <transition name="modal">
                        <div class="modal-mask">
                            <div class="modal-wrapper">
                                <div class="modal-container2">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos" colspan="2">Articulos</td>
                                            <td class="cerrar" style="width:7%" @click="showArticulos = false">Cerrar</td>
                                        </tr>
                                        <tr>
                                            <td class="textonew01" style="text-align:center;">Articulo:</td>
                                            <td>
                                                <input type="text" v-model="searchArticulo" @keyup="filtroArticulos" placeholder="Buscar por código de articulo o nombre" style="width: 100%;">
                                            </td>
                                        </tr>
                                    </table>
                                    <table class='tablamv'>
                                        <thead>
                                            <tr style="text-align:center;">
                                                <th class="titulosnew00" style="width: 20%;">Código</th>
                                                <th class="titulosnew00">Nombre</th>
                                                <th class="titulosnew00" style="width: 20%;">Unidad</th>
                                                <th style="width: 1%;"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(articulo,index) in articulos" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" v-on:click="seleccionarArticulo(articulo[0],articulo[1],articulo[2])">
                                                <td style="width:20%; text-align:center;"> {{ articulo[0] }} </td>
                                                <td style="text-align:center;"> {{ articulo[1] }} </td>
                                                <td style="width:20%; text-align:center;"> {{ articulo[2] }} </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </transition>
                </div>

                <div v-show="showModalResponsables">
                    <transition name="modal">
                        <div class="modal-mask">
                            <div class="modal-wrapper">
                                <div class="modal-container">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos" colspan="2">Listado terceros</td>
                                            <td class="cerrar" style="width:7%" @click="showModalResponsables = false">Cerrar</td>
                                        </tr>

                                        <tr>
                                            <td class="textonew01" style="text-align:center;">Cedula:</td>
                                            <td>
                                                <input type="text" v-model="searchCedula" v-on:keyup="filtroCedulaResponsable" placeholder="Buscar por número de cedula" style="width: 100%;">
                                            </td>
                                        </tr>
                                    </table>
                                    <table class='tablamv'>
                                        <thead>
                                            <tr style="text-align:center;">
                                                <th class="titulosnew00" style="width: 20%;">Documento</th>
                                                <th class="titulosnew00">Nombre o razón social</th>
                                                <th style="width: 1%;"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(tercero,index) in terceros" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" v-on:click="seleccionaResponsable(tercero[0], tercero[1])">
                                                <td style="width:20%; text-align:center;"> {{ tercero[0] }} </td>
                                                <td style="text-align:left;"> {{ tercero[1] }} </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </transition>
                </div>

            </article>
        </section>
    </form>

    <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
    <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="almacen/actoAdministrativo/crear/inve-actoAdministrativo.js"></script>

    </div>
    </div>
</body>

</html>