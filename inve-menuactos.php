<?php //V 1000 12/12/16 ?> 
<?php
	require"comun.inc";
	require"funciones.inc";
	session_start();
	$linkbd=conectar_bd();	
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	header("Cache-control: private"); // Arregla IE 6
	header("Content-Type: text/html;charset=iso-8859-1");
	date_default_timezone_set("America/Bogota"); 
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Spid - Almacen</title>
        <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <script type="text/javascript" src="css/programas.js"></script>
		<?php titlepag();?>
    </head>
    <body>
        <IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
        <span id="todastablas2"></span>
        <table>
            <tr><script>barra_imagenes("inve");</script><?php cuadro_titulos();?></tr>	 
            <tr><?php menu_desplegable("inve");?></tr>
        	<tr>
          		<td colspan="3" class="cinta"><img src="imagenes/add2.png" class="mgbt1"/><img src="imagenes/guardad.png" style="width:24px;" class="mgbt1"/><img src="imagenes/buscad.png" class="mgbt1"/><img src="imagenes/nv.png" title="Nueva Ventana" onClick="<?php echo paginasnuevas("inve");?>" class="mgbt"></td>
        	</tr>
        </table>
 		<form name="form2" method="post" action="">
        	<?php
				$accion="INGRESO MENU DE ACTOS";
        		$origen=getUserIpAddr();
        		generaLogs($_SESSION["nickusu"],'INV','V',$accion,$origen);
			?>
    		<table class="inicio">
      			<tr>
        			<td class="titulos" colspan="2">.: Men&uacute; Actos de Inventario</td>
                    <td class="cerrar" style="width:7%"><a onClick="location.href='inve-principal.php'">Cerrar</a></td>
      			</tr>
				<tr>
                    <td class='saludo1' width='45%'>
             			<ol id="lista2">
                        	<li class='icoom' onClick="location.href='inve-donacionentrada.php'">Acto Administrativo Acuerdo Donaci&oacute;n de Entrada</li>
                            <li class='icoom' onClick="location.href='inve-donacionsalida.php'">Acto Administrativo Acuerdo Donaci&oacute;n de Salida</li>
                            <li class='icoom' onClick="location.href='inve-ajusteentrada.php'">Acto Administrativo Acuerdo Ajuste de Entrada</li>
							<li class='icoom' onClick="location.href='inve-ajustesalida.php'">Acto Administrativo Acuerdo Ajuste de Salida</li>
                        </ol>
                    </td>
				</tr>							
    		</table>
		</form>
	</body>
</html>