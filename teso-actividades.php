<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Tesorer&iacute;a</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("teso");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<a href="teso-actividades.php" class="mgbt"><img src="imagenes/add.png" title="Nuevo"/></a>
					<a class="mgbt"><img src="imagenes/guardad.png"/></a>
					<a href="teso-buscaactividades.php" class="mgbt"><img src="imagenes/busca.png" title="Buscar" /></a>
					<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
					<a onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana" ></a>
					<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
				</td>
			</tr>		  
		</table>
		<form name="form2" method="post" action="teso-actividades.php">
			<table class="inicio" align="center" >
				<tr>
					<td class="titulos" colspan="6">.: Agregar Actividad</td>
					<td class="cerrar" ><a href="teso-principal.php">Cerrar</a></td>
				</tr>
				<tr>
					<td class="saludo1">.: Codigo:</td>
					<td><input name="codigo" type="text" value="<?php echo $_POST['codigo']?>"  onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"></td>
					<td class="saludo1">.: Nombre Actividad:</td>
					<td><input name="nombre" type="text" value="<?php echo $_POST['nombre']?>"  onKeyUp="return tabular(event,this)"></td>
					<td class="saludo1">.: Porcentaje:</td>
					<td><input name="porcentaje" id="porcentaje" type="text" value="<?php echo $_POST['porcentaje']?>" ><input type="hidden" value="1" name="oculto"></td>
				</tr>  
				<tr><td></td></tr>                  
			</table>
			<?php
				$oculto=$_POST['oculto'];
				if($_POST['oculto']){
					if ($_POST['nombre']!=""){
						$nr="1";
						$sqlr="INSERT INTO codigosciiu (codigo,nombre,porcentaje)VALUES ('$_POST[codigo]','".$_POST['nombre']."', '$_POST[porcentaje]')";
						if (!mysqli_query($linkbd,$sqlr)){
							echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>
							Ocurrió el siguiente problema:<br>
							<pre>
							</pre></center></td></tr></table>";
						}else{
							echo "<table><tr><td class='saludo1'><center><h2>Se ha almacenado con Exito</h2></center></td></tr></table>";
						}
					}else{
						echo "<table><tr><td class='saludo1'><center>Falta informacion para Crear La Actividad</center></td></tr></table>";
					}
				}
			?>
		</form>
	</body>
</html>