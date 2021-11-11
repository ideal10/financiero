<?php
	require 'comun.inc';
	require 'funciones.inc';
    require 'funcionesSP.inc.php'; 
    $linkbd = conectar_v7();
	session_start();
	cargarcodigopag(@$_GET['codpag'], @$_SESSION['nivel']);
	header('Cache-control: private'); 
	date_default_timezone_set('America/Bogota')
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: IDEAL 10 - Tesoreria</title>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
		<link href="css/css3.css" rel="stylesheet" type="text/css" />
        <script type="text/javascript" src="css/programas.js"></script>
		<script type="text/javascript" src="css/calendario.js"></script>
        <script>
        </script>
		<?php titlepag();?>
    </head>
    <body>
        <IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
        <span id="todastablas2"></span>
        <table>
            <tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>	 
            <tr><?php menu_desplegable("teso");?></tr>
       		<tr>
          		<td colspan="3" class="cinta">
                    <a class="mgbt"><img src="imagenes/add2.png"/></a>
                    <a class="mgbt"><img src="imagenes/guardad.png" title="Guardar" /></a>
                    <a class="mgbt"><img src="imagenes/buscad.png"/></a><a href="#" class="mgbt" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" title="Nueva Ventana"></a>              
                </td>
       	 	</tr>
        </table>
        <form name="form2" method="post" action="">
            <?php
                $sqlOpciones = "SELECT nom_opcion, ruta_opcion FROM opciones WHERE modulo = '4' AND niv_opcion = '1' AND vinculado_menu = '1'";
                $resp = view($sqlr);
                $filas = count($resp);
            ?>
			<table class="inicio">
      			<tr>
        			<td class="titulos" colspan="2">.: Men&uacute; Impuestos</td>
        			<td class="cerrar" style="width:7%;" ><a href="serv-principal.php">&nbsp;Cerrar</a></td>
      			</tr>
      			
				<tr>
                    <td>
                        <ol id="lista2">
                            <?php
                                $sqlOpciones = "SELECT nom_opcion, ruta_opcion FROM opciones WHERE modulo = '4' AND niv_opcion = '2' AND vinculado_menu = '1' ORDER BY orden_sub_menu ASC";
                                $resOpciones = mysqli_query($linkbd, $sqlOpciones);
                                while($rowOpciones = mysqli_fetch_row($resOpciones))
                                {   
                                    echo "<li onclick=\"location.href='$rowOpciones[1]'\" style='cursor:pointer'>".$rowOpciones[0]."</li>";
                                }
                            ?>
							
                        </ol>
                    </td>
				</tr>							
    		</table>
		</form>
    </body>
</html>