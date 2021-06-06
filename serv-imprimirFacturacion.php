<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=iso-8859-1");
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd=conectar_v7();
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
	error_reporting(E_ALL);
	ini_set('display_errors', '1');
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: IDEAL 10 - Servicios P&uacute;blicos</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        <script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<style>
            .orderby 
            {
                text-align-last: center;
            }
            
            option
            {
                font-size:15px;
            }
            
		</style>
            
		<script>
			function despliegamodalm(_valor,_tip,mensa,pregunta)
			{
				document.getElementById("bgventanamodalm").style.visibility=_valor;
				if(_valor=="hidden"){document.getElementById('ventanam').src="";}
				else
				{
					switch(_tip)
					{
						case "1":	document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;break;
						case "2":	document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;break;
						case "3":	document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;break;
						case "4":	document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;break;	
					}
				}
			}
			
			function funcionmensaje()
			{
				document.location.href = "serv-imprimirFacturacion.php";
			}
            function generarfacturas()
 			{
				var minimo = parseInt(document.getElementById('validacionInicial').value,10);
				var maximo = parseInt(document.getElementById('validacionFinal').value,10);
				var facturaInicial = parseInt(document.getElementById('facturaInicial').value,10);
				var facturaFinal = parseInt(document.getElementById('facturaFinal').value,10);

				//Validación para que las facturas que se vayan a imprimir este entre la factura inicial y la final del corte

				if((facturaInicial >= minimo && facturaFinal <= maximo) && (facturaInicial <= 0 && facturaFinal <= 0))
				{
					document.form2.oculto.value='1';
					document.form2.submit();
				}
				else
				{
					despliegamodalm('visible','2','Las facturas a imprimir no pertenecen a este corte.');
				}
 			}		
			function actualizar()
			{
				document.form2.submit();
			}
		</script>
		<?php 
        titlepag();
        ?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("serv");?></tr>
			<tr>
				<td colspan="3" class="cinta">
                    <img src="imagenes/add.png" title="Nuevo" onClick="location.href='serv-imprimirFacturacion.php'" class="mgbt"/>
                    <img src="imagenes/guardad.png" title="Guardar" class="mgbt"/>
                    <img src="imagenes/buscad.png" title="Buscar" class="mgbt"/>
                    <img src="imagenes/nv.png" title="Nueva Ventana" onClick="<?php echo paginasnuevas("serv");?>" class="mgbt">
                    <img src='imagenes/iratras.png' title="Men&uacute; Nomina" onClick="location.href='serv-menuFacturacion01.php'" class='mgbt'>
                </td>
			</tr>
		</table>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
			</div>
		</div>
		<form name="form2" method="post" action="">
			<?php 
				if(@ $_POST['oculto']=="")
				{
					
				}
			?>

            <table class="inicio" align="center">
                <tr>
                    <td class="titulos" colspan="11">.: Facturaci&oacute;n Servicios</td>
                    <td  class="cerrar" style="width: 5%;"><a href="serv-principal.php">Cerrar</a></td>
                </tr>
            
                <tr>
                    <td class="tamano01">Generar Corte:</td>

                    <td>
                        <select name="idCorte" id="idCorte" class="orderby" style="width:80%;height:30px;align-content:center;" onchange="actualizar()">
                            <option value="-1">Seleccione Corte</option>
                            <?php
                                $sqlCorte= "SELECT numero_corte,fecha_inicial,fecha_final,fecha_limite_pago,fecha_impresion,servicio FROM srvcortes WHERE estado = 'S' ORDER BY numero_corte DESC";
                                $respCorte = mysqli_query($linkbd,$sqlCorte);
                                while ($rowCorte =mysqli_fetch_row($respCorte))
                                {
                                    $sqlServicio = "SELECT nombre FROM srvservicios WHERE id = '$rowCorte[5]' ";
                                    $respServicio = mysqli_query($linkbd,$sqlServicio);
                                    $rowServicio = mysqli_fetch_row($respServicio);

                                    $sqlCorteDetalles = "SELECT MIN(numero_facturacion),MAX(numero_facturacion) FROM srvcortes_detalle WHERE id_corte = '$rowCorte[0]' ";
                                    $respCorteDetalles = mysqli_query($linkbd,$sqlCorteDetalles);
                                    $rowCorteDetalles = mysqli_fetch_row($respCorteDetalles);
                                    
                                    if ($rowServicio[0] == 0) 
                                    {
                                        $rowServicio[0] = 'TODOS';
                                    }

                                    if($_POST['idCorte'] == $rowCorte[0])
                                    {
                                        echo "<option value='$rowCorte[0]' SELECTED>$rowCorte[0]</option>";

                                        $_POST['servicios'] 		= $rowServicio[0];
                                        $_POST['facturaInicial'] 	= $rowCorteDetalles[0];
                                        $_POST['facturaFinal'] 		= $rowCorteDetalles[1];
										$_POST['validacionInicial'] = $rowCorteDetalles[0];
										$_POST['validacionFinal'] 	= $rowCorteDetalles[1];
                                    }
                                    else {echo "<option value='$rowCorte[0]'>$rowCorte[0]</option>no";}
                                }
                            ?>
                        </select>
                    </td>

                    <td class="tamano01">Servicios a Imprimir:</td>

                    <td>
                        <input type="text" name="servicios" style="text-align:center;height:30px;" value="<?php echo @$_POST['servicios']; ?>" readonly/>
                    </td>

                    <td class="tamano01">Factura Inicial:</td>

                    <td>
                        <input type="number" name="facturaInicial" id="facturaInicial" style="text-align:center;height:30px;" value="<?php echo @$_POST['facturaInicial']; ?>" />
						<input type="hidden" name="validacionInicial" id="validacionInicial" value="<?php echo @$_POST['validacionInicial']; ?>" />
                    </td>

                    <td class="tamano01">Factura Final:</td>

                    <td>
                        <input type="number" name="facturaFinal" id="facturaFinal" style="text-align:center;height:30px;" value="<?php echo @$_POST['facturaFinal']; ?>"/>
						<input type="hidden" name="validacionFinal" id="validacionFinal" value="<?php echo @$_POST['validacionFinal']; ?>" />
                    </td>

                    <td>
                        <input type="button" name="generarLiquidacion" style="height:30px;" value="Generar" onclick="generarfacturas()"> 
                    </td>

                </tr>

			</table>
            

			<input type="hidden" name="oculto" id="oculto" value="1"/>

			<?php 
				if(@ $_POST['oculto']=="2")
				{
					
				}
			?>
		</form>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>
	</body>
</html>