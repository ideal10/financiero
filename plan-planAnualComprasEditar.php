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
            <!--CONTENT -->
            <main>
                <div>
                    <table class="inicio">
                        <tr>
                            <td class="titulos" colspan="8">.: Editar de plan de adquisición</td>
                        </tr>
                        <tr>
                            <td class="textonew01" style="width:10%;">.: Fecha registro:</td>
                            <td style="width: 11%;">
                                <input type="text" name="fechaReg"  value="<?php echo $_POST['fechaReg']?>" onKeyUp="return tabular(event,this)" id="fechaReg" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaReg');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                            </td>
    
                            <td class="textonew01" style="width:10%;">.: Fecha estimida inicio:</td>
                            <td style="width: 11%;">
                                <input type="text" name="fechaIni"  value="<?php echo $_POST['fechaIni']?>" onKeyUp="return tabular(event,this)" id="fechaIni" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaIni');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                            </td>
    
                            <td class="textonew01" style="width:10%;">.: Duración contrato  (días / meses):</td>
                            <td style="width: 11%;">
                                <input type="number"  style="text-align:center; width: 45%;">
                                <input type="number"  style="text-align:center; width: 45%;">
                            </td>
    
                            <td class="textonew01" style="width:10%;">.: Modalidad selección:</td>
                            <td style="width: 11%;">
                                <select  style="width: 100%;">
                                    <option value="">Seleccionar modalidad</option>
                                    <option>
                                        
                                    </option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td class="textonew01" style="width:10%;">.: Descripción:</td>
                            <td colspan="7">
                                <textarea  style="width: 100%;resize:none" rows=2></textarea>
                            </td>
                        </tr>
                        <tr>
                            <td class="textonew01" style="width:10%;">.: Valor estimado:</td>
                            <td style="width: 11%; text-align:center;">
                                <input type="number"  style="width: 99%; text-align:center;">
                                {{ }}
                            </td>
    
                            <td class="textonew01" style="width:10%;">.: Valor estimado <br> vigencia actual:</td>
                            <td style="width: 11%; text-align:center;">
                                <input type="number"  style="width: 99%; text-align:center;">
                                {{  }}
                            </td>
    
                            <td class="textonew01" style="width:10%;">.: Requiere vigencias futuras:</td>
                            <td style="width: 11%;">
                                <select >
                                    <option value="">Seleccionar vigencia</option>
                                    <option value="S">Si</option>
                                    <option value="N">No</option>
                                </select>
                            </td>
    
                            <td class="textonew01" style="width:10%;">.: Estado vigencias futuras:</td>
                            <td>
                                <select >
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
                                <input type="text"  style="width: 95%;">
                            </td>
    
                            <td class="textonew01" style="width:10%;">.: Cargo responsable:</td>
                            <td colspan="3">
                                <input type="text"  style="width: 95%;">
                            </td>
                        </tr>
                    </table>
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