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
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function pdf(){
				document.form2.action="pdfbalance.php";
				document.form2.target="_BLANK";
				document.form2.submit(); 
				document.form2.action="";
				document.form2.target="";
			}
		</script>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("teso");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<a href="teso-importaciiu.php" class="mgbt"><img src="imagenes/add.png" title="Nuevo"/></a>
					<a class="mgbt"><img src="imagenes/guardad.png" title="Guardar"/> </a>
					<a class="mgbt"><img src="imagenes/buscad.png" title="Buscar"/></a> 
					<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda"/></a>
					<a onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
					<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
				</td>
			</tr>
		</table>
		<form action="teso-importaciiu.php" method="post" enctype="multipart/form-data" name="form2">
			<table class="inicio" >
				<tr >
					<td class="titulos" colspan="5">.: Importar Codigos CIIU</td>
					<td width="72" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
				</tr>   
				<tr> <td width="142"  class="saludo1">Seleccione Archivo: </td>
					<td width="273" ><input type="file" name="archivotexto" id="archivotexto"></td>
					<td width="555" ><input type="button" name="generar" value="Cargar" onClick="document.form2.submit()"><input name="oculto" type="hidden" value="1"></td>
				</tr>  
				<tr><td></td></tr>                  
			</table>
			<div class="subpantalla">
				<?php
					//**** para sacar la consulta del balance se necesitan estos datos ********
					//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final  
					$oculto=$_POST['oculto'];
					if($_POST['oculto']){
						if(is_uploaded_file($_FILES['archivotexto']['tmp_name'])){
							$archivo = $_FILES['archivotexto']['name'];
							$archivoF = "./archivos/$archivo";
							if(move_uploaded_file($_FILES['archivotexto']['tmp_name'],$archivoF)){
								echo "El archivo se subio correctamente";
							}
						}
						//Borrar el balance de prueba anterior
						$sqlr="Delete from codigosciiu";
						mysqli_query($linkbd,$sqlr);
						$fich=$archivoF;
						//echo "Archivo: $fich <br>";
						$contenido = fopen($fich,"r+"); 
						$exito=0;
						$errores=0;
						echo "<table class='inicio'>";
						while(!feof($contenido)){ 
							$buffer = fgets($contenido,4096);
							$datos = explode(";",$buffer);
							echo "<br>Linea ".trim($datos[0])." ".trim($datos[1])." ".trim($datos[2])." ".trim($datos[3])." " ;
							//$arrayDatos = explode(",", $linea); 
							//echo "<br>Linea ".implode(',', trim($datos)) ;
							$tama=count($datos);
							$consulta = "INSERT INTO codigosciiu (codigo,nombre,porcentaje) VALUES ('".trim($datos[0])."','".trim(ucfirst(strtolower(($datos[1]))))."','".trim(strtoupper($datos[2]))."')"; 
							//implode("','", $arrayDatos) ."')"; 
							if (!mysqli_query($linkbd,$consulta)){
								//echo "<tr><td class='saludo1'>".$consulta ."<center> Error en la Insercion <img src='imagenes/alert.png' ></center></td></tr>"; 
								$errores+=1;
							}else{
				 				//echo "<tr><td class='saludo1'><center>Se ha Insertado con Exito: $exito <img src='imagenes/confirm.png' ></center></td></tr>"; 
								$exito+=1;
							}
							//if(mysqli_error()) { 
							//echo mysqli_error() ."<br>\n"; 
							//} 
						}
						echo "<tr><td class='saludo1'><center>Se han Insertado con Exito: $exito <img src='imagenes/confirm.png' ></center></td></tr>"; 
						echo "<tr><td class='saludo1'><center>Errores: $errores <img src='imagenes/alert.png' ></center></td></tr>"; 
						echo "</table>"; 
					}
				?> 
			</div>
		</form>
	</body>
</html>