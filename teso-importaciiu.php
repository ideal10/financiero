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
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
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
			<?php
				if(!$_POST['oculto']){
					$_POST['lineaini'] = 0;
				}
			?>
			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="5">.: Importar Codigos CIIU</td>
					<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
				</tr>   
				<tr> 
				<td class="tamano01" style="width:2cm;">Version: </td>
					<td style="width:5%"><input type="text" name="versionini" id="versionini" style="width:100%" value="<?php echo $_POST['versionini'];?>" /></td>
					<td class="tamano01" style="width:2cm;">Linea Inicial: </td>
					<td style="width:5%"><input type="text" name="lineaini" id="lineaini" style="width:100%" value="<?php echo $_POST['lineaini'];?>" /></td>
					<td class="tamano01" style="width:3.5cm;">Seleccione Archivo: </td>
					<td style="width:35%"><input type="text" name="nomarch" id="nomarch" style="width:100%" value="<?php echo $_POST['nomarch'];?>" readonly/></td>
					<td>
						<div class='upload' style="height: 23px">
							<input type="file" name="archivotexto" id="archivotexto" onChange="document.form2.submit();" style='cursor:pointer;' title='Cargar Documento'>
							<img src='imagenes/upload01.png' style="width:22px">
						</div> 
					</td>
				</tr>
			</table>
			<input name="oculto" type="hidden" value="1">
			<div class="subpantalla">
				<?php
					$oculto = $_POST['oculto'];
					if($_POST['oculto']){
						if(is_uploaded_file($_FILES['archivotexto']['tmp_name'])){
							$archivo = $_FILES['archivotexto']['name'];
							$archivoF = "./archivos/$archivo";
							echo"<script>document.getElementById('nomarch').value='$archivo';</script>";
							if(move_uploaded_file($_FILES['archivotexto']['tmp_name'],$archivoF)){
								//echo "El archivo se subio correctamente";
							}
						}
						$fich = $archivoF;
						$contenido = fopen($fich,"r+"); 
						$lineas = 0;
						$exito = 0;
						$errores = 0;
						$iter='saludo1a';
						$iter2='saludo2';
						echo "
						<table class='inicio'>
							<tr>
								<td colspan='5' class='titulos'>.: Resultados Busqueda:</td>
							</tr>
							<tr>
								<td width='5%' class='titulos2'>Linea</td>
								<td width='5%' class='titulos2'>División</td>
								<td width='5%' class='titulos2'>Grupo</td>
								<td width='5%' class='titulos2'>Código</td>
								<td class='titulos2'>Nombre</td>
							</tr>";	
						while ($lineas < $_POST['lineaini'] && !feof($contenido)) {
							
							fgets($contenido);
							$lineas++;
						}
						while(!feof($contenido)){ 
							$buffer = fgets($contenido,4096);
							$datos = explode(";",$buffer);
								echo"
									<tr class='$iter'>
										<td>$lineas</td>
										<td>".trim($datos[0])."</td>
										<td>".trim($datos[1])."</td>
										<td>".trim($datos[2])."</td>
										<td>".trim($datos[3])."</td>
									</tr>
								";
							/*$consulta = "INSERT INTO codigosciiu (codigo,nombre,porcentaje) VALUES ('".trim($datos[0])."','".trim(ucfirst(strtolower(($datos[1]))))."','".trim(strtoupper($datos[2]))."')"; 
							//implode("','", $arrayDatos) ."')"; 
							if (!mysqli_query($linkbd,$consulta)){
								//echo "<tr><td class='saludo1'>".$consulta ."<center> Error en la Insercion <img src='imagenes/alert.png' ></center></td></tr>"; 
								$errores+=1;
							}else{
				 				//echo "<tr><td class='saludo1'><center>Se ha Insertado con Exito: $exito <img src='imagenes/confirm.png' ></center></td></tr>"; 
								$exito+=1;
							}*/
							//if(mysqli_error()) { 
							//echo mysqli_error() ."<br>\n"; 
							//}
							$aux=$iter;
							$iter=$iter2;
							$iter2=$aux;
							$lineas++;
						}
						echo "</table>"; 
					}
				?> 
			</div>
		</form>
	</body>
</html>