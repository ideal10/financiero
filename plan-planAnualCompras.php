<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
session_start();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'], $_SESSION["nivel"]);
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang=es>

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>:: IDEAL 10 - Planeación</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" />
    <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" />
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
    <script type="text/javascript" src="css/programas.js"></script>
    <script src="sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
    <script src="css/programas.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
    <script src="css/calendario.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>

    <style>
        [v-cloak] {
            display: none;
        }
    </style>
</head>

<body>
    <header>
        <table>
            <tr>
                <script>barra_imagenes("plan");</script><?php cuadro_titulos(); ?>
            </tr>
        </table>
    </header>

    <form name="form2" method="post" action="">
        <section id="myapp" v-cloak>
            <nav>
                <table>
                    <tr><?php menu_desplegable("plan"); ?></tr>
                </table>
            </nav>
            <div class="bg-white group-btn p-1">
                <button type="button" onclick="location.href='plan-planAnualCompras'"
                    class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
                <button type="button" v-on:click="location.href='plan-plancomprasbuscar'"
                    class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Buscar</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 -960 960 960">
                        <path
                            d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z">
                        </path>
                    </svg>
                </button>
                <button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()"
                    class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span class="group-hover:text-white">Agenda</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 -960 960 960">
                        <path
                            d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z">
                        </path>
                    </svg>
                </button>
                <button type="button" onclick="window.open('plan-principal');"
                    class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Nueva ventana</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 -960 960 960">
                        <path
                            d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                        </path>
                    </svg>
                </button>
            </div>

            <article>
                <div>
                    <table class="inicio">
                        <tr>
                            <td class="titulos" colspan="8">.: Datos de plan de adquisición</td>
                        </tr>

                        <tr>
                            <td class="textonew01" style="width:10%;">.: Fecha registro:</td>
                            <td style="width: 11%;">
                                <input type="text" name="fechaReg" value="<?php echo $_POST['fechaReg'] ?>"
                                    onKeyUp="return tabular(event,this)" id="fechaReg" title="DD/MM/YYYY"
                                    onDblClick="displayCalendarFor('fechaReg');" class="colordobleclik"
                                    autocomplete="off" onChange="" readonly>
                            </td>

                            <td class="textonew01" style="width:10%;">.: Fecha estimida inicio:</td>
                            <td style="width: 11%;">
                                <input type="text" name="fechaIni" value="<?php echo $_POST['fechaIni'] ?>"
                                    onKeyUp="return tabular(event,this)" id="fechaIni" title="DD/MM/YYYY"
                                    onDblClick="displayCalendarFor('fechaIni');" class="colordobleclik"
                                    autocomplete="off" onChange="" readonly>
                            </td>

                            <td class="textonew01" style="width:10%;">.: Duración contrato (días / meses):</td>
                            <td style="width: 11%;">
                                <input type="number" v-model="dias" style="text-align:center; width: 45%;">
                                <input type="number" v-model="meses" style="text-align:center; width: 45%;">
                            </td>

                            <td class="textonew01" style="width:10%;">.: Modalidad selección:</td>
                            <td style="width: 11%;">
                                <select v-model="modalidad" style="width: 100%;">
                                    <option value="">Seleccionar modalidad</option>
                                    <option v-for="moda in modalidades" v-bind:value="moda[0]">
                                        {{ moda[0] }} - {{ moda[1] }}
                                    </option>
                                </select>
                            </td>
                        </tr>

                        <tr>
                            <td class="textonew01" style="width:10%;">.: Descripción:</td>
                            <td colspan="7">
                                <textarea v-model="descripcion" style="width: 100%;"></textarea>
                            </td>
                        </tr>

                        <tr>
                            <td class="textonew01" style="width:10%;">.: Valor estimado:</td>
                            <td style="width: 11%; text-align:center;">
                                <input type="number" v-model="valorEstimado" style="width: 99%; text-align:center;">
                                {{ formatonumero(valorEstimado) }}
                            </td>

                            <td class="textonew01" style="width:10%;">.: Valor estimado <br> vigencia actual:</td>
                            <td style="width: 11%; text-align:center;">
                                <input type="number" v-model="valorEstimadoVigActual"
                                    style="width: 99%; text-align:center;">
                                {{ formatonumero(valorEstimadoVigActual) }}
                            </td>

                            <td class="textonew01" style="width:10%;">.: Requiere vigencias futuras:</td>
                            <td style="width: 11%;">
                                <select v-model="requiereVigFuturas">
                                    <option value="">Seleccionar vigencia</option>
                                    <option value="S">Si</option>
                                    <option value="N">No</option>
                                </select>
                            </td>

                            <td class="textonew01" style="width:10%;">.: Estado vigencias futuras:</td>
                            <td>
                                <select v-model="estadoVigFuturas">
                                    <option value="">Seleccionar vigencias futuras</option>
                                    <option value="1">N/A</option>
                                    <option value="2">No solicitadas</option>
                                    <option value="3">Si solicitadas</option>
                                </select>
                            </td>
                        </tr>

                        <tr>
                            <td class="textonew01" style="width:10%;">.: Contacto responsable:</td>
                            <td colspan="3">
                                <input type="text" v-model="contactoResposable" style="width: 95%;">
                            </td>

                            <td class="textonew01" style="width:10%;">.: Cargo responsable:</td>
                            <td colspan="3">
                                <input type="text" v-model="cargoResponsable" style="width: 95%;">
                            </td>
                        </tr>
                    </table>

                    <table class="inicio">
                        <tr>
                            <td class="titulos2" colspan="15">.: Agregar productos</td>
                        </tr>

                        <tr>
                            <td class="textonew01" style="width:10%;">.: Producto:</td>
                            <td style="width: 11%;">
                                <input type="text" v-model="product" @dblclick="despliegaModalProduct"
                                    v-on:keyup.enter="searchCodProduct" v-on:change="searchCodProduct"
                                    class="colordobleclik" autocomplete="off">
                            </td>
                            <td colspan="2">
                                <textarea v-model="productName" style="width: 99%;" readonly></textarea>
                                <!-- <input type="text" v-model="productName" style="width: 99%;" readonly> -->
                            </td>

                            <!-- Clasificador de bienes transportables -->
                            <div v-show="showBienes">
                                <td class="textonew01" v-show="showBienes" style="width:10%;">.: Clasificador bienes
                                    transportables:</td>
                                <td style="width: 11%;">
                                    <input type="text" v-model="cpcBien" v-show="showBienes"
                                        @dblclick="despliegaModalBienes" v-on:keyup.enter="searchCodBienes"
                                        v-on:change="searchCodBienes" class="colordobleclik" autocomplete="off">
                                </td>
                                <td colspan="2">
                                    <textarea v-model="cpcBienName" v-show="showBienes" style="width: 99%;"
                                        readonly></textarea>
                                </td>
                            </div>

                            <!-- Clasificador de servicios para entidad -->
                            <div v-show="showServicios">
                                <td class="textonew01" v-show="showServicios" style="width:10%;">.: Clasificador
                                    servicios:</td>
                                <td style="width: 11%;">
                                    <input type="text" v-model="cpcServicio" @dblclick="despliegaModalServicios"
                                        v-show="showServicios" v-on:keyup.enter="searchCodServicios"
                                        v-on:change="searchCodServicios" class="colordobleclik" autocomplete="off">
                                </td>
                                <td colspan="2">
                                    <textarea v-model="cpcServicioName" v-show="showServicios" style="width: 99%;"
                                        readonly></textarea>
                                </td>
                            </div>

                            <td>
                                <input type="button" class="btn btn-primary" @click="agregarProductos"
                                    value="Agregar producto">
                            </td>
                        </tr>
                    </table>

                    <div class='subpantalla' style='height:20vh; width:100%; margin-top:0px;  overflow-x:hidden'>
                        <table class='inicio'>
                            <tbody>
                                <tr>
                                    <th class="titulosnew00" style="width: 20%;">Código Producto</th>
                                    <th class="titulosnew00">Nombre</th>
                                    <th class="titulosnew00" style="width: 20%;">CPC</th>
                                    <th class="titulosnew00" style="width: 20%;">CPC Nombre</th>
                                    <th class="titulosnew00" style="width: 10%;">Eliminar</th>
                                </tr>

                                <tr v-for="(products,index) in groupProducts"
                                    v-bind:class="(index % 2 ? 'saludo1a' : 'saludo2')">
                                    <td style="text-align: center;">{{ products[0] }}</td>
                                    <td>{{ products[1] }}</td>
                                    <td style="text-align: center;">{{ products[2] }}</td>
                                    <td>{{ products[3] }}</td>
                                    <td style="text-align:center;"><img src="imagenes/eliminar.png" width="40px"
                                            height="40px" @click="eliminarProducto(products)"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <table class="inicio">
                        <tr>
                            <td class="titulos2" colspan="15">.: Agregar fuentes</td>
                        </tr>

                        <tr>
                            <td class="textonew01" style="width:10%;">.: Fuente:</td>
                            <td style="width: 11%;">
                                <input type="text" v-model="fuente" @dblclick="despliegaFuentes"
                                    v-on:keyup.enter="searchCodFuente" v-on:change="searchCodFuente"
                                    class="colordobleclik" autocomplete="off">
                            </td>
                            <td colspan="2">
                                <textarea v-model="fuenteName" style="width: 99%;" readonly></textarea>
                            </td>

                            <td>
                                <input type="button" class="btn btn-primary" @click="agregarFuente"
                                    value="Agregar fuente">
                            </td>
                        </tr>
                    </table>

                    <div class='subpantalla' style='height:15vh; width:100%; margin-top:0px; overflow-x:hidden'>
                        <table class=''>
                            <thead>
                                <tr>
                                    <th class="titulosnew00" style="width: 20%;">Código fuente</th>
                                    <th class="titulosnew00">Nombre</th>
                                    <th class="titulosnew00" style="width: 10%;">Eliminar</th>
                                </tr>

                                <tr v-for="(fuente,index) in groupFuentes"
                                    v-bind:class="(index % 2 ? 'saludo1a' : 'saludo2')">
                                    <td style="text-align: center;">{{ fuente[0] }}</td>
                                    <td>{{ fuente[1] }}</td>
                                    <td style="text-align:center;"><img src="imagenes/eliminar.png" width="40px"
                                            height="40px" @click="eliminarFuente(fuente)"></td>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>

                <div v-show="showProductos">
                    <transition name="modal">
                        <div class="modal-mask">
                            <div class="modal-wrapper">
                                <div class="modal-container">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos" colspan="2">Listado de productos UNSPSC</td>
                                            <td class="cerrar" style="width:7%" @click="showProductos = false">Cerrar
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <input type="text" v-model="searchProducto"
                                                    v-on:keyup.enter="filtroProduct"
                                                    placeholder="Buscar por código o nombre" style="width: 100%;">
                                            </td>
                                            <td>
                                                <input type="button" class="btn btn-primary" value="Buscar"
                                                    @click="filtroProduct">
                                            </td>
                                        </tr>
                                    </table>
                                    <table class='tablamv'>
                                        <thead>
                                            <tr style="text-align:center;">
                                                <th class="titulosnew00" style="width: 20%;">Código UNSPSC</th>
                                                <th class="titulosnew00">Nombre</th>
                                                <th style="width: 1%;"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-if="productos == 0">
                                                <td colspan="7">
                                                    <div style="text-align: center; color:#222; font-size:large"
                                                        class="h4 text-primary text-center">
                                                        Utilice el filtro para buscar productos.
                                                    </div>
                                                </td>
                                            </tr>
                                            <tr v-for="(product,index) in productos"
                                                v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'"
                                                v-on:click="selecProduct(product)">
                                                <td style="width:20%; text-align:center;"> {{ product[0] }} </td>
                                                <td style="text-align:left;"> {{ product[1] }} </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </transition>
                </div>

                <div v-show="showCpcBienes">
                    <transition name="modal">
                        <div class="modal-mask">
                            <div class="modal-wrapper">
                                <div class="modal-container">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos" colspan="2">Clasificadores presupuestas bienes
                                                transportables del 0 - 4</td>
                                            <td class="cerrar" style="width:7%" @click="showCpcBienes = false">Cerrar
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <input type="text" v-model="searchBienes" v-on:keyup="filtraBienesCpc"
                                                    placeholder="Buscar por código o nombre" style="width: 100%;">
                                            </td>
                                        </tr>
                                    </table>
                                    <table class='tablamv'>
                                        <thead>
                                            <tr style="text-align:center;">
                                                <th class="titulosnew00" style="width: 20%;">Código</th>
                                                <th class="titulosnew00">Nombre</th>
                                                <th style="width: 1%;"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(bienes,index) in clasificadoresBienes"
                                                v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'"
                                                v-on:click="selecCpcBien(bienes)">
                                                <td style="width:20%; text-align:center;"> {{ bienes[0] }} </td>
                                                <td style="text-align:left;"> {{ bienes[1] }} </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </transition>
                </div>

                <div v-show="showCpcServicios">
                    <transition name="modal">
                        <div class="modal-mask">
                            <div class="modal-wrapper">
                                <div class="modal-container">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos" colspan="2">Clasificadores presupuestas de servicios del
                                                5 - 9</td>
                                            <td class="cerrar" style="width:7%" @click="showCpcServicios = false">Cerrar
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <input type="text" v-model="searchServicios"
                                                    v-on:keyup="filtraServiciosCpc"
                                                    placeholder="Buscar por código o nombre" style="width: 100%;">
                                            </td>
                                        </tr>
                                    </table>
                                    <table class='tablamv'>
                                        <thead>
                                            <tr style="text-align:center;">
                                                <th class="titulosnew00" style="width: 20%;">Código</th>
                                                <th class="titulosnew00">Nombre</th>
                                                <th style="width: 1%;"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(servicios,index) in clasificadoresServicios"
                                                v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'"
                                                v-on:click="selecCpcServicio(servicios)">
                                                <td style="width:20%; text-align:center;"> {{ servicios[0] }} </td>
                                                <td style="text-align:left;"> {{ servicios[1] }} </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </transition>
                </div>

                <div v-show="showFuentes">
                    <transition name="modal">
                        <div class="modal-mask">
                            <div class="modal-wrapper">
                                <div class="modal-container">
                                    <table class="inicio ancho">
                                        <tr>
                                            <td class="titulos" colspan="2">Fuentes CCPET</td>
                                            <td class="cerrar" style="width:7%" @click="showFuentes = false">Cerrar</td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <input type="text" v-model="searchFuente" v-on:keyup="filtraFuentes"
                                                    placeholder="Buscar por código o nombre" style="width: 100%;">
                                            </td>
                                        </tr>
                                    </table>
                                    <table class='tablamv'>
                                        <thead>
                                            <tr style="text-align:center;">
                                                <th class="titulosnew00" style="width: 20%;">Código</th>
                                                <th class="titulosnew00">Nombre</th>
                                                <th style="width: 1%;"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(fuente,index) in fuentes"
                                                v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'"
                                                v-on:click="selecFuente(fuente)">
                                                <td style="width:20%; text-align:center;"> {{ fuente[0] }} </td>
                                                <td style="text-align:left;"> {{ fuente[1] }} </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </transition>
                </div>

                <div id="cargando" v-if="loading" class="loading">
                    <span>Cargando...</span>
                </div>
            </article>
        </section>
    </form>

    <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
    <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
    <script src="Librerias/vue/vue.min.js"></script>
    <script src="Librerias/vue/axios.min.js"></script>
    <script type="module" src="planeacion/planCompras/crear/plan-planAnualCompras.js"></script>

</body>

</html>
