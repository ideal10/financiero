<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=iso-8859-1");
	require 'comun.inc';
	require 'funciones.inc';
	require 'validaciones.inc';
	require 'conversor.php';
	session_start();
	$linkbd=conectar_v7();
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>

<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>IDEAL 10 - Tesoreria </title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<script src="vue/vue.js"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"> </script>
		<style>
			.modal-mask
			{
				position: fixed;
				z-index: 9998;
				top: 0;
				left: 0;
				width: 100%;
				height: 100%;
				background-color: rgba(0, 0, 0, .5);
				display: table;
				transition: opacity .3s ease;
			}
			.modal-wrapper 
			{
				display: table-cell;
				vertical-align: middle;
			}
			.modal-container
			{
				width: 60%;
				margin: 0px auto;
				padding: 20px 30px;
				text-align: left;
				background:linear-gradient(#99bbcc, #B6CEDA);
				border-radius: 2px;
				box-shadow: 0 2px 8px rgba(0, 0, 0, .33);
				transition: all .3s ease;
			}
			.modal-container1
			{
				width: 50%;
				margin: 0px auto;
				padding: 20px 30px;
				text-align: left;
				background:linear-gradient(#99bbcc, #B6CEDA);
				border-radius: 10px;
				box-shadow: 0 2px 8px rgba(0, 0, 0, .33);
				transition: all .3s ease;
			}
			.modal-container2
			{
				width: 80%;
				margin: 0px auto;
				padding: 20px 30px;
				text-align: left;
				background:linear-gradient(#99bbcc, #B6CEDA);
				border-radius: 2px;
				box-shadow: 0 2px 8px rgba(0, 0, 0, .33);
				transition: all .3s ease;
			}
			.modal-container3
			{
				width: 90%;
				margin: 0px auto;
				padding: 20px 30px;
				text-align: left;
				background:linear-gradient(#99bbcc, #B6CEDA);
				border-radius: 2px;
				box-shadow: 0 2px 8px rgba(0, 0, 0, .33);
				transition: all .3s ease;
			}
			footer
			{
				text-align: right;
			}
		</style>
		<?php titlepag();?>
	</head>

    <body>
		<div id="myapp">
			<table>
				<tr><script>barra_imagenes("ccpet");</script><?php cuadro_titulos();?></tr>
				<tr><?php menu_desplegable("ccpet");?></tr>
                <tr>
					<td colspan="3" class="cinta">
                        <img src="imagenes/add.png" onClick="location.href='ccp-bancoproyctos.php'" class="mgbt" title="Nuevo" />
                        <img src="imagenes/guarda.png" title="Guardar" v-on:click="preguntaguardar('1')" class="mgbt"/>
                        <img src="imagenes/busca.png" onClick="location.href='ccp-buscabancoproyectos.php'" class="mgbt" title="Buscar"/>
                        <img src="imagenes/nv.png" onClick="mypop=window.open('ccp-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
                        <a href="menuAdicion.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
					</td>
				</tr>
            </table>

            <form name="form" method="post" action="">
                <table class="inicio">
                    <tr>
                        <td class="titulos" colspan="3">.: Presupuestos</td>
                        <td class="cerrar" style="width:7%"><a onClick="location.href='ccp-principal.php'">Cerrar</a></td>
                    </tr>
                    <tr>
                        <td class="tamano01" width ="10%"><center>Tipos de acuerdo:</center></td>
                        <td>
                            <select v-model="acuerdo" style="height: 30px;">
                                <option disabled value="">Seleccione tipo de acuerdo</option>
                                <option v-for="acuerdo in acuerdos" :value="acuerdo[0]">{{ acuerdo[0] }} - {{ acuerdo[1] }}</option>
                            </select> 
                        </td>
                        <td style="height:40px"><em class="botonflecha" v-on:click="mostrarIngresos()">Mostrar Ingresos</em></td>
                    </tr>
                </table> 

                <div class='subpantalla' style='height:80%; width:99.5%; margin-top:0px; overflow-x:hidden'>
                    <table class='inicio inicio--no-shadow'>
                        <tbody>
                            <tr class="titulos">
                                <td>Rubro</td>
                                <td>Fuente</td>
                                <td>Vigencia del Gasto</td>
                                <td>Cuin/Bienes/Servicios</td>
                                <td>Valor Ingresos</td>
                            </tr>
                            <tr v-for="(ingreso, index) in ingresos" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style='text-rendering: optimizeLegibility; cursor: pointer !important;'>
                                <td style="font: 120% sans-serif; padding-left:10px">{{ ingreso[0] }}</td>
                                <td style="font: 120% sans-serif; padding-left:10px">{{ ingreso[1] }}</td>
                                <td>{{ ingreso[2] }}</td>
                            </tr>						
                        </tbody>
                    </table>  
                </div>
		    </form>
        </div>
        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script src="vue/teso-superavit-ccpet.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
    </body>
</html>
