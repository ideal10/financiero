<?php
    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require 'comun.inc';
	require 'funciones.inc';

	session_start();
    date_default_timezone_set("America/Bogota");

    $vigencia = vigencia_usuarios($_SESSION['cedulausu']);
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
        <script type="text/javascript" src="css/programas.js"></script>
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
                                <a @click="printPDF" class="mgbt"><img src="imagenes/print.png" title="Imprimir" /></a>
                                <a @click="printExcel()" class="mgbt"><img src="imagenes/excel.png" title="Excel"></a>
                            </td>
                        </tr>
                    </table>
                </nav>
            </header>
            <!--CONTENT-->
            <main >
                <form ref="form2" method="post" action="">
                    <table  class="inicio" align="center" >
                        <tbody>
                            <tr>
                                <td class="titulos" colspan="4">:: Buscar Plan de Compras</td>
                                <td class="cerrar" style="width:7%;"><a onClick="location.href='contra-principal.php'">Cerrar</a></td>
                            </tr>
                            <tr>
                                <td class="saludo1" style="width:2.5cm">Descripción:</td>
                                <td>
                                    <input type="search" @keyup="search" placeholder="buscar" v-model="searchValue" style="width:55%">&nbsp;
                                    <input type="button" name="bboton"  value="Buscar" />
                                </td>
                            </tr>                       
                        </tbody>
                    </table>
                    <div class='subpantalla' style='height:68.5%; width:100%; margin-top:0px;  overflow-x:hidden'>
                        <table class='inicio' align='center'>
                            <tbody>
                                <tr>
                                    <td colspan='12' class='titulos'>.: Resultados Busqueda:</td>
                                </tr>
                                <tr>
                                    <td colspan='12'>Total Adquisiciones: {{ results }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table class='inicio' align='center'>
                            <thead>
                                <th class="titulosnew00" style='width:5%; text-wrap:nowrap;'>cod PAA</th>
                                <th class="titulosnew00" style='width:6%; text-wrap:nowrap;'>Codigo UNSPSC</th>
                                <th class="titulosnew00" style='width:6%; text-wrap:nowrap;'>Clasificadores</th> 
                                <th class="titulosnew00" >Descripción</th> 
                                <th class="titulosnew00" style='width:7%; text-wrap:nowrap;'>Fecha Estimada Inicial</th>
                                <th class="titulosnew00" style='width:5%; text-wrap:nowrap;'>Duracion Estimada</th>
                                <th class="titulosnew00" style='width:12%; text-wrap:nowrap;'>Modalidad Seleccion</th>  
                                <th class="titulosnew00" style='width:15%; text-wrap:nowrap;'>Fuente</th>
                                <th class="titulosnew00" style='width:10%; text-wrap:nowrap;'>Vlr Estimado</th>
                                <th class="titulosnew00" style='width:10%; text-wrap:nowrap;'>Vlr Estimado Vig Actual</th> 
                            </thead>
                            <tbody v-show="arrData != ''" ref="tableData">
                                <tr  @dblclick="edit(data[10],'<?= $vigencia ?>')" v-for="(data,index) in arrData" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'">
                                    <td>{{ data[0]}}</td>
                                    <td >{{ data[1]}}</td>
                                    <td >{{ data[2]}}</td>
                                    <td>{{ data[3]}}</td>
                                    <td >{{ data[4]}}</td>
                                    <td >{{ data[5]}}</td>
                                    <td >{{ data[6]}}</td>
                                    <td >{{ data[7]}}</td>
                                    <td >{{ formatoNumero(data[8])}}</td>
                                    <td >{{ formatoNumero(data[9])}}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </form>
            </main>
            <footer>
                
                <script src="sweetalert2/dist/sweetalert2.min.js"></script>
                <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
                <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
                <script src="Librerias/vue/vue.min.js"></script>
                <script src="Librerias/vue/axios.min.js"></script>
                <script type="module" src="planeacion/planCompras/buscar/plan-buscarPlanAnualCompras.js?<?= date('d_m_Y_h_i_s');?>"></script>
            </footer>
        </div>
    </body>
</html>
    