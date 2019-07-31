<?php //V 1000 12/12/16 ?> 
<?php 
require "comun.inc";
require"funciones.inc";
//require "encrip.inc";
?>
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<?php require "head.php"; ?>
	</head>
	<body style="overflow:hidden"></br></br>
		<table id='ventanamensaje1' class='inicio'>
		<tr>
			<td class='saludo1' style="text-align:center;width:100%"><img src='imagenes\intera.jpg' height="16px;"> <?php echo $_GET[titulos];?> <img src='imagenes\interc.jpg' height="16px;"></td>
		</tr>
		</table>
		<br>
		<table>
			<tr>
				<td style="text-align:center"><em class="botonflecha" name="aceptar" id="aceptar" onClick='parent.respuestaconsulta("<?php echo $_GET[idresp];?>");parent.despliegamodalm("hidden");'>Aceptar </em>
				&nbsp;<em class="botonflecha" name="cancelar" id="cancelar" onClick='parent.despliegamodalm("hidden");<?php echo $_GET[recarga];?>'>Cancelar</em></td>
			</tr>
		</table>
	</body>
</html>
