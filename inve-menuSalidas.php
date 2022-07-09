<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require"comun.inc";
	require"funciones.inc";
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<title>:: IDEAL 10 - Almacen</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("inve");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("inve");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<img src="imagenes/add2.png" class="mgbt1">
					<img src="imagenes/guardad.png" class="mgbt1"> 
					<img src="imagenes/buscad.png" class="mgbt1">
					<img src="imagenes/nv.png" title="Nueva Ventana" onClick="mypop=window.open('inve-principal.php','','');mypop.focus();" class="mgbt">
					<a href="inve-menuinventario.php" class="mgbt"><img src="imagenes/iratras.png" title="Atrás"></a>
				</td>
			</tr>
		</table>
		<form name="form2" method="post" action="">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="2">.: Gesti&oacute;n de salidas </td>
					<td class="cerrar" style="width:7%" onClick="location.href='inve-principal.php'">Cerrar</td>
				</tr>
					<td style="background-repeat:no-repeat; background-position:center;">
						<ol id="lista2">
							<li onClick="location.href='#'" class="mgbt3">Salida por reserva</li>
							<li onClick="location.href='#'" class="mgbt3">Salida por devoluciones</li>
                            <li onClick="location.href='#'" class="mgbt3">Salida por traslado</li>
                            <li onClick="location.href='#'" class="mgbt3">Salida por deterioro o baja</li>
                            <li onClick="location.href='#'" class="mgbt3">Salida por ajuste</li>
                            <li onClick="location.href='inve-salidaDirecta.php'" class="mgbt3">Salida directa</li>
						</ol>
				</td>                 
				</tr>							
			</table>
		</form>
	</body>
</html>