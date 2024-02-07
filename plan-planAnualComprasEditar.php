<?php
    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require 'comun.inc';
	require 'funciones.inc';

	session_start();
    date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
    <head>
        <meta http-equiv="Content-Type" content="text/html" charset="UTF-8"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
        <title>:: IDEAL 10 - Planeación</title>
        <link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        <script type="text/javascript" src="css/programas.js"></script>
        <script src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        <?php titlepag();?>
    </head>
    <body>
        <div id="myapp">
            <!--HEADER -->
            <header>
                <table>
                    <tr><script>barra_imagenes("plan");</script><?php cuadro_titulos();?></tr>
                </table>
                <nav>
                    <table>
                        <tr><?php menu_desplegable("plan");?></tr>
                        <tr>
                            <td colspan="3" class="cinta">
                                <img src="imagenes/add.png" onClick="location.href='plan-planAnualCompras'" class="mgbt" title="Nuevo">
                                <img src="imagenes/guardad.png" title="Guardar"  class="mgbt">
                                <img src="imagenes/busca.png" onClick="location.href='plan-plancomprasbuscar'" class="mgbt" title="Buscar">
                                <img src="imagenes/nv.png" onClick="mypop=window.open('plan-principal','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
                            </td>
                        </tr>
                    </table>
                </nav>
            </header>
            <!--MODALS-->
            <div v-show="isModalProductos">
                <transition name="modal">
                    <div class="modal-mask">
                        <div class="modal-wrapper">
                            <div class="modal-container">
                                <table class="inicio ancho">
                                    <tr>
                                        <td class="titulos" colspan="2" >Listado de productos UNSPSC</td>
                                        <td class="cerrar" style="width:7%" @click="isModalProductos = false;strBuscar=''">Cerrar</td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <input type="text" v-model="strBuscar" v-on:keyup.enter="search('producto')" placeholder="Buscar por código o nombre" style="width: 100%;">
                                        </td>
                                        <td>
                                            <input type="button" class="btn btn-primary" @click="search('producto')" value="Buscar" >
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
                                        <tr v-show="arrModalProductos == 0 ">
                                            <td colspan="7">
                                                <div style="text-align: center; color:#222; font-size:large" class="h4 text-primary text-center">
                                                    Utilice el filtro para buscar productos.
                                                </div>
                                            </td>
                                        </tr>
                                        <tr v-for="(producto,index) in arrModalProductos" v-bind:key="producto.codigo" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                            <td style="width:20%; text-align:center;">{{producto.codigo}}</td>
                                            <td style="text-align:left;"> {{producto.nombre}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </transition>
            </div> 
            <!--CONTENT -->
            <main>
                <div>
                    <!--GENERAL DETAILS -->
                    <table class="inicio">
                        <tr>
                            <td class="titulos" colspan="8">.: Editar plan de adquisición</td>
                        </tr>
                        <tr>
                            <td class="textonew01" style="width:10%;">.: Fecha registro:</td>
                            <td style="width: 11%;">
                                <input type="text" name="fechaReg"  v-model="dateFechaRegistro" onKeyUp="return tabular(event,this)" id="fechaReg" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaReg');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                            </td>
    
                            <td class="textonew01" style="width:10%;">.: Fecha estimada inicio:</td>
                            <td style="width: 11%;">
                                <input type="text" name="fechaIni"  v-model="dateFechaInicio" onKeyUp="return tabular(event,this)" id="fechaIni" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaIni');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                            </td>
    
                            <td class="textonew01" style="width:10%;">.: Duración contrato  (días / meses):</td>
                            <td style="width: 11%;">
                                <input type="number" v-model="intDias"  style="text-align:center; width: 45%;">
                                <input type="number" v-model="intMeses" style="text-align:center; width: 45%;">
                            </td>
    
                            <td class="textonew01" style="width:10%;">.: Modalidad selección:</td>
                            <td style="width: 11%;">
                                <select  style="width: 100%;" v-model="intModalidad">
                                    <option value="">Seleccionar modalidad</option>
                                    <option v-for="option in arrModalidades" v-bind:key="option.id" v-bind:value="option.id">
                                        {{option.modalidad}}
                                    </option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td class="textonew01" style="width:10%;">.: Descripción:</td>
                            <td colspan="7">
                                <textarea  style="width: 100%;resize:none" v-model="strDescripcion" rows=2></textarea>
                            </td>
                        </tr>
                        <tr>
                            <td class="textonew01" style="width:10%;">.: Valor estimado:</td>
                            <td style="width: 11%; text-align:center;">
                                <input type="number" v-model="intValorEstimado" style="width: 99%; text-align:center;">
                                {{ formatNumero(intValorEstimado) }}
                            </td>
    
                            <td class="textonew01" style="width:10%;">.: Valor estimado <br> vigencia actual:</td>
                            <td style="width: 11%; text-align:center;">
                                <input type="number"  v-model="intValorEstimadoActual" style="width: 99%; text-align:center;">
                                {{ formatNumero(intValorEstimadoActual) }}
                            </td>
    
                            <td class="textonew01" style="width:10%;">.: Requiere vigencias futuras:</td>
                            <td style="width: 11%;">
                                <select v-model="selectReqVigenciaFutura">
                                    <option value="">Seleccionar vigencia</option>
                                    <option value="S">Si</option>
                                    <option value="N">No</option>
                                </select>
                            </td>
    
                            <td class="textonew01" style="width:10%;">.: Estado vigencias futuras:</td>
                            <td>
                                <select v-model="selectEstadoVigenciaFutura">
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
                                <input type="text" v-model="strContacto" style="width: 95%;">
                            </td>
    
                            <td class="textonew01" style="width:10%;">.: Cargo responsable:</td>
                            <td colspan="3">
                                <input type="text"  v-model="strCargo" style="width: 95%;">
                            </td>
                        </tr>
                    </table>
                    <!--PRODUCTS -->
                    <table class="inicio">
                        <tr>
                            <td class="titulos2" colspan="15">.: Agregar productos</td>
                        </tr>
                        <tr>
                            <td class="textonew01" style="width:10%;">.: Producto:</td>
                            <td style="width: 11%;">
                                <input type="text"  @dblclick="isModalProductos=true" class="colordobleclik" autocomplete="off">
                            </td>
                            <td colspan="2">
                                <textarea  style="width: 99%;" readonly></textarea>
                                <!-- <input type="text" v-model="productName" style="width: 99%;" readonly> -->
                            </td>

                            <!-- Clasificador de bienes transportables -->
                            <div>
                                <td class="textonew01"  style="width:10%;">.: Clasificador bienes transportables:</td>
                                <td style="width: 11%;">
                                    <input type="text"   class="colordobleclik" autocomplete="off">
                                </td>
                                <td colspan="2">
                                    <textarea  style="width: 99%;" readonly></textarea>
                                </td>
                            </div>
                            <td>
                                <input type="button" class="btn btn-primary"  value="Agregar producto">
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

                                <tr v-for="(producto,index) in arrProductos" v-bind:key="producto.codigo" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                    <td style="text-align: center;">{{producto.codigo}}</td>
                                    <td>{{producto.nombre}}</td>
                                    <td style="text-align: center;">{{producto.cpc}}</td>
                                    <td>{{producto.cpc_titulo}}</td>
                                    <td style="text-align:center;"><img src="imagenes/eliminar.png" width="40px" height="40px"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!--FONTS -->
                    <table class="inicio">
                        <tr>
                            <td class="titulos2" colspan="15">.: Agregar fuentes</td>
                        </tr>
                        <tr>
                            <td class="textonew01" style="width:10%;">.: Fuente:</td>
                            <td style="width: 11%;">
                                <input type="text"  class="colordobleclik" autocomplete="off">
                            </td>
                            <td colspan="2">
                                <textarea  style="width: 99%;" readonly></textarea>
                            </td>

                            <td>
                                <input type="button" class="btn btn-primary"  value="Agregar fuente">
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

                                <tr v-for="(fuente,index) in arrFuentes" v-bind:key="fuente.codigo" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                    <td style="text-align: center;">{{fuente.codigo}}</td>
                                    <td>{{fuente.nombre}}</td>
                                    <td style="text-align:center;"><img src="imagenes/eliminar.png" width="40px" height="40px" ></td>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </main>
        </div>
        <footer>
            <script src="sweetalert2/dist/sweetalert2.min.js"></script>
            <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
            <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
            <script src="Librerias/vue/vue.min.js"></script>
            <script src="Librerias/vue/axios.min.js"></script>
            <script type="module" src="planeacion/planCompras/editar/plan-editarPlanAnualCompras.js?<?= date('d_m_Y_h_i_s');?>"></script>
        </footer>
    </body>
</html>